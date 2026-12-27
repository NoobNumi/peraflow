<?php

use App\Models\User;
use App\Services\TransactionRecorder;
use App\Support\Forecast;
use Illuminate\Support\Carbon;

/**
 * The forecast must always be derived from the user's current setup. These
 * cover the rule that editing Settings moves the dashboard, with nothing
 * cached or stored as a dashboard figure.
 */
beforeEach(function () {
    $this->today = Carbon::parse('2026-09-06');

    $this->user = User::factory()->create();
    $this->user->accounts()->create([
        'type' => 'Bank',
        'name' => 'Checking',
        'current_balance' => 40000,
    ]);
    $this->user->incomeSources()->create([
        'type' => 'Salary',
        'name' => 'Salary',
        'amount' => 27500,
        'frequency' => 'Monthly',
        'expected_timing' => 'Every month on day 30',
    ]);

    $this->summary = fn () => (new Forecast($this->user->fresh(), $this->today))->summary();
});

test('the total balance is the sum of every account', function () {
    $this->user->accounts()->create(['type' => 'E-wallet', 'name' => 'GCash', 'current_balance' => 2500]);

    expect(($this->summary)()['total_balance'])->toBe(42500.0);
});

test('a bill due before the next income is reserved', function () {
    $this->user->recurringExpenses()->create([
        'category' => 'Internet',
        'name' => 'Internet',

        
        'amount' => 1299,
        'due_rule' => 'Every month on the 12th',
    ]);

    $summary = ($this->summary)();

    expect($summary['reserved'])->toBe(1299.0)
        ->and($summary['available_after_reserved'])->toBe(38701.0);
});

test('a bill due after the next income is not reserved yet', function () {
    // Due on the 2nd, so the next occurrence falls after the 30th payday.
    $this->user->recurringExpenses()->create([
        'category' => 'Rent',
        'name' => 'Rent',
        'amount' => 14332.60,
        'due_rule' => 'Every month on the 2nd',
    ]);

    expect(($this->summary)()['reserved'])->toBe(0.0);
});

test('changing a bill amount changes the reserved total', function () {
    $bill = $this->user->recurringExpenses()->create([
        'category' => 'Internet',
        'name' => 'Internet',
        'amount' => 1299,
        'due_rule' => 'Every month on the 12th',
    ]);

    expect(($this->summary)()['reserved'])->toBe(1299.0);

    $bill->update(['amount' => 1499]);

    expect(($this->summary)()['reserved'])->toBe(1499.0);
});

test('disabling a bill removes it from the forecast without deleting it', function () {
    $bill = $this->user->recurringExpenses()->create([
        'category' => 'Internet',
        'name' => 'Internet',
        'amount' => 1299,
        'due_rule' => 'Every month on the 12th',
    ]);

    $bill->update(['is_active' => false]);

    expect(($this->summary)()['reserved'])->toBe(0.0)
        ->and($this->user->recurringExpenses()->count())->toBe(1);
});

test('deleting a bill stops it being reserved', function () {
    $bill = $this->user->recurringExpenses()->create([
        'category' => 'Internet',
        'name' => 'Internet',
        'amount' => 1299,
        'due_rule' => 'Every month on the 12th',
    ]);

    $bill->delete();

    expect(($this->summary)()['reserved'])->toBe(0.0);
});

test('a savings contribution is reserved like a bill', function () {
    $goal = $this->user->savingsGoals()->create([
        'name' => 'Emergency fund',
        'target_amount' => 20000,
        'monthly_contribution' => 5000,
    ]);

    expect(($this->summary)()['reserved'])->toBe(5000.0);

    $goal->update(['is_active' => false]);

    expect(($this->summary)()['reserved'])->toBe(0.0);
});

test('spending budgets are planned rather than reserved', function () {
    $this->user->spendingPlans()->create([
        'name' => 'Groceries',
        'amount' => 3200,
        'frequency' => 'Weekly',
    ]);

    $summary = ($this->summary)();

    // Sep 6 is a Sunday: this week's budget, then the weeks starting Sep 7,
    // 14, 21 and 28, before the Sep 30 payday.
    expect($summary['planned_spending'])->toBe(16000.0)
        ->and($summary['reserved'])->toBe(0.0);
});

test('any spending budget counts, not only groceries', function () {
    $this->user->spendingPlans()->create(['name' => 'Transport', 'amount' => 2000, 'frequency' => 'Monthly']);

    expect(($this->summary)()['planned_spending'])->toBe(2000.0);
});

test('adding an income source adds it to the timeline', function () {
    $before = count((new Forecast($this->user->fresh(), $this->today))->timeline(60));

    $this->user->incomeSources()->create([
        'type' => 'Freelance',
        'name' => 'Freelance',
        'amount' => 8000,
        'frequency' => 'Monthly',
        'expected_timing' => 'Every month on day 14',
        'is_variable' => true,
    ]);

    $timeline = (new Forecast($this->user->fresh(), $this->today))->timeline(60);

    expect(count($timeline))->toBeGreaterThan($before)
        ->and(collect($timeline)->pluck('name'))->toContain('Freelance');
});

test('income arriving today does not collapse the spending window', function () {
    $this->user->incomeSources()->delete();
    $this->user->incomeSources()->create([
        'type' => 'Salary',
        'name' => 'Salary',
        'amount' => 13750,
        'frequency' => 'Twice a month',
        'expected_timing' => 'Every month on day 6 and day 20',
    ]);

    $summary = ($this->summary)();

    // Today is the 6th. The window must run to the 20th, not end today.
    expect($summary['next_income_date'])->toBe('2026-09-20')
        ->and($summary['days_to_cover'])->toBe(14);
});

test('the timeline running balance follows the events', function () {
    $this->user->recurringExpenses()->create([
        'category' => 'Internet',
        'name' => 'Internet',
        'amount' => 1000,
        'due_rule' => 'Every month on the 12th',
    ]);

    $timeline = (new Forecast($this->user->fresh(), $this->today))->timeline(30);

    expect($timeline[0]['name'])->toBe('Internet')
        ->and($timeline[0]['running_balance'])->toBe(39000.0)
        ->and($timeline[1]['name'])->toBe('Salary')
        ->and($timeline[1]['running_balance'])->toBe(66500.0);
});

test('a user with no setup still gets a usable forecast', function () {
    $user = User::factory()->create();
    $forecast = new Forecast($user, $this->today);

    expect($forecast->hasSetup())->toBeFalse()
        ->and($forecast->summary()['available_to_spend'])->toBe(0.0)
        ->and($forecast->timeline())->toBe([]);
});

/**
 * Recording something due today moves the balance, so it must also leave the
 * schedule or the same money is counted twice.
 */
describe('events already recorded today', function () {
    beforeEach(function () {
        $this->record = fn (array $data) => (new TransactionRecorder)->record($this->user->fresh(), [
            'date' => $this->today->toDateString(),
            'account_id' => $this->user->accounts()->first()->id,
            ...$data,
        ]);
        $this->todayNames = fn () => array_column((new Forecast($this->user->fresh(), $this->today))->today()['events'], 'name');
        $this->bill = fn (string $name, float $amount) => $this->user->recurringExpenses()->create([
            'category' => $name, 'name' => $name, 'amount' => $amount, 'due_rule' => 'Every month on the 6th',
        ]);
    });

    test('paying a bill does not change what is left after reservations', function (array $entry) {
        ($this->bill)('Internet', 1299);
        $before = ($this->summary)();

        ($this->record)(['type' => 'expense', ...$entry]);
        $after = ($this->summary)();

        expect($before['available_after_reserved'])->toBe(38701.0)
            ->and($after['available_after_reserved'])->toBe(38701.0)
            ->and($after['reserved'])->toBe(0.0)
            ->and(($this->todayNames)())->toBe([]);
    })->with([
        'matched by amount' => [['amount' => 1299]],
        'matched by name' => [['amount' => 1299, 'description' => ' internet ']],
    ]);

    test('recorded income is not added to the timeline again', function (array $entry) {
        $this->user->incomeSources()->create([
            'type' => 'Freelance', 'name' => 'Side gig', 'amount' => 5000,
            'frequency' => 'Monthly', 'expected_timing' => 'Every month on day 6',
        ]);

        ($this->record)(['type' => 'income', ...$entry]);

        $first = (new Forecast($this->user->fresh(), $this->today))->timeline()[0];
        expect($first['name'])->toBe('Salary')
            ->and($first['running_balance'])->toBe(40000.0 + $entry['amount'] + 27500.0);
    })->with([
        'matched by amount' => [['amount' => 5000]],
        'matched by category when the amount differs' => [['amount' => 4321.5, 'category' => 'freelance']],
    ]);

    test('one entry settles only one of two identical bills', function () {
        ($this->bill)('Internet', 1000);
        ($this->bill)('Water', 1000);

        ($this->record)(['type' => 'expense', 'amount' => 1000, 'description' => 'Water']);

        expect(($this->todayNames)())->toBe(['Internet']);
    });

    test('unrelated spending and other days leave the bill scheduled', function () {
        ($this->bill)('Internet', 1299);

        ($this->record)(['type' => 'expense', 'amount' => 250, 'description' => 'Lunch']);
        ($this->record)(['type' => 'income', 'amount' => 1299]);
        ($this->record)(['type' => 'expense', 'amount' => 1299, 'date' => '2026-09-05']);

        expect(($this->todayNames)())->toBe(['Internet']);
    });

    test('paying today keeps next month\'s bill', function () {
        ($this->bill)('Internet', 1299);
        ($this->record)(['type' => 'expense', 'amount' => 1299]);

        $dates = collect((new Forecast($this->user->fresh(), $this->today))->timeline())
            ->where('name', 'Internet')->pluck('date')->all();

        expect($dates)->toBe(['2026-10-06', '2026-11-06']);
    });

    test('a savings contribution covers only what was actually set aside', function () {
        $goal = $this->user->savingsGoals()->create(['name' => 'Fund', 'target_amount' => 9000, 'monthly_contribution' => 2000]);

        ($this->record)(['type' => 'savings', 'amount' => 500, 'goal_id' => $goal->id]);
        expect(($this->summary)()['reserved'])->toBe(1500.0);

        ($this->record)(['type' => 'savings', 'amount' => 1500, 'goal_id' => $goal->id]);
        expect(($this->summary)()['reserved'])->toBe(0.0);
    });
});

/**
 * Quick Add asks which bill an expense is for. That answer settles one specific
 * payment, whatever day the money actually moved.
 */
describe('expenses linked to a bill', function () {
    beforeEach(function () {
        $this->bill = $this->user->recurringExpenses()->create([
            'category' => 'Internet', 'name' => 'Internet', 'amount' => 1299, 'due_rule' => 'Every month on the 12th',
        ]);
        $this->pay = fn (array $data = []) => (new TransactionRecorder)->record($this->user->fresh(), [
            'type' => 'expense', 'amount' => 1299, 'date' => '2026-09-06',
            'account_id' => $this->user->accounts()->first()->id, ...$data,
        ]);
        $this->forecast = fn (string $on = '2026-09-06') => new Forecast($this->user->fresh(), Carbon::parse($on));
        $this->dates = fn (string $on = '2026-09-06') => collect(($this->forecast)($on)->timeline())->where('name', 'Internet')->pluck('date')->all();
        $this->offered = fn (string $on = '2026-09-06') => array_column(($this->forecast)($on)->payableBills(), 'due_on');
    });

    test('paying early settles that payment, even for a different amount', function () {
        ($this->pay)(['amount' => 1350, 'bill_id' => $this->bill->id, 'bill_due_on' => '2026-09-12']);

        expect(($this->dates)())->toBe(['2026-10-12', '2026-11-12'])
            ->and(($this->summary)()['reserved'])->toBe(0.0)
            // Still settled on later days, up to and including the due date.
            ->and(($this->dates)('2026-09-12')[0])->toBe('2026-10-12');
    });

    test('paying late leaves the next payment scheduled', function () {
        ($this->pay)(['date' => '2026-10-12', 'bill_id' => $this->bill->id, 'bill_due_on' => '2026-09-12']);

        // Same amount on the next due date, but it was for last month.
        expect(($this->dates)('2026-10-12')[0])->toBe('2026-10-12');
    });

    test('an expense marked as not a bill never settles one', function () {
        ($this->pay)(['date' => '2026-09-12', 'not_a_bill' => true]);

        expect(($this->dates)('2026-09-12')[0])->toBe('2026-09-12');
    });

    test('deleting the payment schedules the bill again', function () {
        $entry = ($this->pay)(['bill_id' => $this->bill->id, 'bill_due_on' => '2026-09-12']);
        (new TransactionRecorder)->remove($entry->fresh());

        expect(($this->dates)()[0])->toBe('2026-09-12');
    });

    test('Quick Add offers the next unpaid payment and recently missed ones', function () {
        expect(($this->offered)())->toBe(['2026-09-12'])
            ->and(($this->offered)('2026-09-20'))->toBe(['2026-09-12', '2026-10-12'])
            ->and(($this->offered)('2026-09-30'))->toBe(['2026-10-12']);

        ($this->pay)(['bill_id' => $this->bill->id, 'bill_due_on' => '2026-09-12']);

        expect(($this->offered)())->toBe(['2026-10-12'])
            ->and(($this->offered)('2026-09-20'))->toBe(['2026-10-12']);
    });
});

/**
 * Budgets and contributions belong to a calendar week or month. They must not
 * restart just because the forecast is viewed on a different day.
 */
describe('budgets and savings over time', function () {
    beforeEach(function () {
        $this->record = fn (array $data) => (new TransactionRecorder)->record($this->user->fresh(), [
            'type' => 'expense', 'date' => '2026-09-08',
            'account_id' => $this->user->accounts()->first()->id, ...$data,
        ]);
        $this->on = fn (string $date) => new Forecast($this->user->fresh(), Carbon::parse($date));
        $this->events = fn (string $date, string $name) => collect(($this->on)($date)->timeline())
            ->where('name', $name)->map(fn ($event) => [$event['date'], $event['amount'], $event['period_label']])->values()->all();
        $this->budget = fn (string $frequency, float $amount = 2000) => $this->user->spendingPlans()->create([
            'name' => 'Eating out', 'amount' => $amount, 'frequency' => $frequency,
        ]);
    });

    test('a weekly budget starts on Mondays whatever day it is viewed', function () {
        ($this->budget)('Weekly');

        expect(array_slice(($this->events)('2026-09-07', 'Eating out'), 0, 2))
            ->toBe([['2026-09-07', 2000.0, null], ['2026-09-14', 2000.0, null]])
            ->and(array_slice(($this->events)('2026-09-10', 'Eating out'), 0, 2))
            ->toBe([['2026-09-10', 2000.0, 'Left this week'], ['2026-09-14', 2000.0, null]]);
    });

    test('spending comes out of its budget, not out of what is free to spend', function (array $entry) {
        ($this->budget)('Weekly');
        $free = fn () => ($s = ($this->on)('2026-09-09')->summary())['available_after_reserved'] - $s['planned_spending'];
        $before = $free();

        ($this->record)(['amount' => 1200, ...$entry]);

        expect(($this->events)('2026-09-09', 'Eating out')[0])->toBe(['2026-09-09', 800.0, 'Left this week'])
            ->and($free())->toBe($before)
            // The next week gets a full budget again.
            ->and(($this->events)('2026-09-14', 'Eating out')[0])->toBe(['2026-09-14', 2000.0, null]);
    })->with([
        'by category' => [['category' => 'eating out']],
        'by description' => [['description' => 'Eating out']],
    ]);

    test('overspending uses up the week and nothing more', function () {
        ($this->budget)('Weekly');
        ($this->record)(['amount' => 2600, 'category' => 'Eating out']);

        expect(($this->events)('2026-09-09', 'Eating out')[0])->toBe(['2026-09-14', 2000.0, null]);
    });

    test('unrelated spending and bills leave the budget alone', function () {
        ($this->budget)('Weekly');
        $bill = $this->user->recurringExpenses()->create([
            'category' => 'Other', 'name' => 'Club', 'amount' => 500, 'due_rule' => 'Every month on the 12th',
        ]);

        ($this->record)(['amount' => 300, 'category' => 'travel']);
        ($this->record)(['amount' => 500, 'category' => 'Eating out', 'bill_id' => $bill->id, 'bill_due_on' => '2026-09-12']);

        expect(($this->events)('2026-09-09', 'Eating out')[0][1])->toBe(2000.0);
    });

    test('a fortnightly budget keeps the same weeks', function () {
        $budget = ($this->budget)('Every 2 weeks');
        $budget->forceFill(['created_at' => '2026-09-02'])->save();

        $starts = fn (string $date) => array_column(array_filter(($this->events)($date, 'Eating out'), fn ($e) => $e[2] === null), 0);

        expect(array_slice($starts('2026-09-06'), 0, 2))->toBe(['2026-09-14', '2026-09-28'])
            ->and(array_slice($starts('2026-09-13'), 0, 2))->toBe(['2026-09-14', '2026-09-28']);
    });

    test('a contribution is not asked for again until next month', function () {
        $goal = $this->user->savingsGoals()->create(['name' => 'Fund', 'target_amount' => 90000, 'monthly_contribution' => 2000]);
        expect(($this->events)('2026-09-08', 'Fund')[0])->toBe(['2026-09-08', 2000.0, 'Left this month']);

        ($this->record)(['type' => 'savings', 'amount' => 500, 'goal_id' => $goal->id]);
        expect(($this->events)('2026-09-09', 'Fund')[0])->toBe(['2026-09-09', 1500.0, 'Left this month']);

        ($this->record)(['type' => 'savings', 'amount' => 1500, 'goal_id' => $goal->id]);
        expect(($this->events)('2026-09-09', 'Fund')[0])->toBe(['2026-10-01', 2000.0, null])
            ->and(($this->events)('2026-09-30', 'Fund')[0])->toBe(['2026-10-01', 2000.0, null]);
    });

    test('only what starts today is listed as happening today', function () {
        ($this->budget)('Weekly');

        expect(array_column(($this->on)('2026-09-07')->today()['events'], 'name'))->toBe(['Eating out'])
            ->and(($this->on)('2026-09-08')->today()['events'])->toBe([]);
    });
});
