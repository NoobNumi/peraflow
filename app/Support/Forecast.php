<?php

namespace App\Support;

use App\Models\IncomeSource;
use App\Models\RecurringExpense;
use App\Models\SavingsGoal;
use App\Models\SpendingPlan;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The single source of truth for every number PeraFlow shows.
 *
 * Nothing here is stored. The forecast is derived on each request from the
 * user's accounts, income sources, bills, spending budgets and savings goals,
 * so editing any of those in Settings immediately changes the dashboard.
 * Anything the user has disabled is excluded, and so is anything due today that
 * has already been recorded, because the account balance reflects it by then.
 */
class Forecast
{
    /** How far ahead the timeline projects. */
    private const HORIZON_DAYS = 90;

    /** The window used for "before next income" when no income is set up. */
    private const FALLBACK_CYCLE_DAYS = 30;

    /** How the unused part of a period already under way is described. */
    private const PERIOD_LABELS = [
        'Weekly' => 'Left this week',
        'Every 2 weeks' => 'Left these 2 weeks',
        'Monthly' => 'Left this month',
    ];

    /** How long an unpaid bill stays on offer in Quick Add after its due date. */
    private const LATE_BILL_DAYS = 14;

    private Carbon $today;

    private Collection $accounts;

    private Collection $incomeSources;

    private Collection $bills;

    private Collection $budgets;

    private Collection $goals;

    /** Everything recorded since the oldest period that can still be open. */
    private Collection $recentEntries;

    /** Bill payments the user has linked, as "bill id|due date" keys. */
    private Collection $paidBills;

    private ?Collection $events = null;

    public function __construct(private User $user, ?Carbon $today = null)
    {
        $this->today = ($today ?? Carbon::today())->startOfDay();

        $this->accounts = $user->accounts()->orderBy('name')->get();
        $this->incomeSources = $user->incomeSources()->active()->get();
        $this->bills = $user->recurringExpenses()->active()->get();
        $this->budgets = $user->spendingPlans()->active()->get();
        $this->goals = $user->savingsGoals()->active()->get();
        $this->recentEntries = $user->transactions()
            ->whereDate('occurred_on', '>=', $this->today->copy()->subDays(31))
            ->orderBy('id')
            ->get();
        $this->paidBills = $user->transactions()
            ->whereNotNull('metadata->bill_id')
            ->get()
            ->mapWithKeys(fn (Transaction $entry) => [
                $entry->metadata['bill_id'].'|'.$entry->metadata['bill_due_on'] => true,
            ]);
    }

    public static function for(User $user): self
    {
        return new self($user);
    }

    /**
     * Money the user currently has, across every account.
     */
    public function totalBalance(): float
    {
        return (float) $this->accounts->sum(fn ($account) => (float) $account->current_balance);
    }

    /**
     * The next date money is expected to arrive, if any income is set up.
     *
     * Income landing today does not extend how long the current balance has to
     * last, so the window runs to the income *after* today. Future income is
     * never treated as spendable either: until the user records it in Activity
     * it is not in any account.
     */
    public function nextIncomeDate(): ?Carbon
    {
        return $this->allEvents()
            ->first(fn (array $event) => $event['type'] === 'income' && $event['date']->gt($this->today))['date'] ?? null;
    }

    /**
     * The end of the window the "available to spend" figure has to last through.
     */
    public function cycleEnd(): Carbon
    {
        return $this->nextIncomeDate() ?? $this->today->copy()->addDays(self::FALLBACK_CYCLE_DAYS);
    }

    /**
     * The one number the dashboard leads with, plus the figures that explain it.
     */
    public function summary(): array
    {
        $cycleEnd = $this->cycleEnd();
        $nextIncome = $this->nextIncomeDate();
        $balance = $this->totalBalance();

        $inWindow = $this->allEvents()->filter(
            fn (array $event) => $event['date']->betweenIncluded($this->today, $cycleEnd)
        );

        // Money that must leave: bills and savings contributions. Budgets are
        // planned but discretionary, so they are tracked separately.
        $reserved = (float) $inWindow
            ->whereIn('type', ['bill', 'savings'])
            ->sum('amount');

        $plannedSpending = (float) $inWindow->where('type', 'budget')->sum('amount');
        $expectedIncome = (float) $inWindow->where('type', 'income')->sum('amount');

        $availableAfterReserved = $balance - $reserved;
        $spendable = $availableAfterReserved - $plannedSpending;

        // Spread what is left over the days the user still has to cover.
        $daysToCover = max(1, (int) $this->today->diffInDays($cycleEnd));

        return [
            'available_to_spend' => round(max(0, $spendable) / $daysToCover, 2),
            'total_balance' => round($balance, 2),
            'available_after_reserved' => round($availableAfterReserved, 2),
            'reserved' => round($reserved, 2),
            'planned_spending' => round($plannedSpending, 2),
            'expected_income' => round($expectedIncome, 2),
            'days_to_cover' => $daysToCover,
            'next_income_date' => $nextIncome?->toDateString(),
            'next_income_label' => self::relativeLabel($nextIncome, $this->today),
            'cycle_end_label' => $cycleEnd->format('M j'),
            'on_track' => $spendable >= 0,
        ];
    }

    /**
     * Every upcoming money movement, with the balance it leaves behind.
     *
     * This is what makes the "available to spend" number explainable: the user
     * can see exactly which events consume the difference.
     */
    public function timeline(int $days = self::HORIZON_DAYS): array
    {
        $until = $this->today->copy()->addDays($days);
        $running = $this->totalBalance();
        $nextIncome = $this->nextIncomeDate();

        return $this->allEvents()
            ->filter(fn (array $event) => $event['date']->lte($until))
            ->map(function (array $event) use (&$running, $nextIncome) {
                $running += $event['direction'] === 'in' ? $event['amount'] : -$event['amount'];

                return [
                    'type' => $event['type'],
                    'direction' => $event['direction'],
                    'name' => $event['name'],
                    'amount' => round($event['amount'], 2),
                    'is_estimated' => $event['is_estimated'],
                    'date' => $event['date']->toDateString(),
                    'date_label' => self::relativeLabel($event['date'], $this->today),
                    'period_label' => $event['period_label'] ?? null,
                    'day_label' => $event['date']->format('D, M j'),
                    'running_balance' => round($running, 2),
                    'before_next_income' => $nextIncome === null || $event['date']->lte($nextIncome),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * What is happening today specifically. What remains of a budget or
     * contribution that started earlier is not news, so it is left out.
     */
    public function today(): array
    {
        $todaysEvents = $this->allEvents()
            ->filter(fn (array $event) => $event['date']->isSameDay($this->today) && ($event['period_label'] ?? null) === null);

        return [
            'date' => $this->today->toDateString(),
            'date_label' => $this->today->format('D, M j'),
            'events' => $todaysEvents->map(fn (array $event) => [
                'type' => $event['type'],
                'direction' => $event['direction'],
                'name' => $event['name'],
                'amount' => round($event['amount'], 2),
                'is_estimated' => $event['is_estimated'],
            ])->values()->all(),
        ];
    }

    /**
     * Account balances, used by the dashboard and by Quick Add.
     */
    public function accounts(): array
    {
        return $this->accounts->map(fn ($account) => [
            'id' => $account->id,
            'name' => $account->name,
            'type' => $account->type,
            'balance' => round((float) $account->current_balance, 2),
        ])->values()->all();
    }

    public function goals(): array
    {
        return $this->goals->map(fn (SavingsGoal $goal) => [
            'id' => $goal->id,
            'name' => $goal->name,
            'target' => round((float) $goal->target_amount, 2),
            'current' => round((float) $goal->current_amount, 2),
            'percent' => (float) $goal->target_amount > 0
                ? (int) min(100, round((float) $goal->current_amount / (float) $goal->target_amount * 100))
                : 0,
        ])->values()->all();
    }

    /**
     * Names of the budgets an expense can be spent from, for Quick Add.
     */
    public function budgetNames(): array
    {
        return $this->budgets->pluck('name')->unique()->values()->all();
    }

    /**
     * The bill payments Quick Add can offer: for each bill, anything recently
     * missed plus the next one still unpaid.
     */
    public function payableBills(): array
    {
        return $this->bills->flatMap(function (RecurringExpense $bill) {
            [$late, $upcoming] = Recurrence::between(
                $bill->due_rule,
                null,
                $this->today->copy()->subDays(self::LATE_BILL_DAYS),
                $this->today->copy()->addDays(self::HORIZON_DAYS),
            )
                ->reject(fn (Carbon $due) => $this->isPaid($bill, $due))
                ->partition(fn (Carbon $due) => $due->lt($this->today));

            return $late->concat($upcoming->take(1))->map(fn (Carbon $due) => [
                'id' => $bill->id,
                'name' => $bill->name,
                'amount' => round((float) $bill->amount, 2),
                'due_on' => $due->toDateString(),
                'due_label' => ($due->lt($this->today) ? 'was due ' : 'due ').$due->format('M j'),
            ]);
        })->sortBy('due_on')->values()->all();
    }

    private function isPaid(RecurringExpense $bill, Carbon $due): bool
    {
        return $this->paidBills->has($bill->id.'|'.$due->toDateString());
    }

    public function hasSetup(): bool
    {
        return $this->accounts->isNotEmpty();
    }

    /**
     * Every scheduled event from every source, sorted by date.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function allEvents(): Collection
    {
        if ($this->events !== null) {
            return $this->events;
        }

        $until = $this->today->copy()->addDays(self::HORIZON_DAYS);
        $events = collect();

        foreach ($this->incomeSources as $income) {
            /** @var IncomeSource $income */
            foreach (Recurrence::between($income->expected_timing, $income->frequency, $this->today, $until) as $date) {
                $events->push([
                    'type' => 'income',
                    'direction' => 'in',
                    'name' => $income->name,
                    'amount' => (float) $income->amount,
                    'is_estimated' => (bool) $income->is_variable,
                    'date' => $date,
                    'category' => $income->type,
                ]);
            }
        }

        foreach ($this->bills as $bill) {
            /** @var RecurringExpense $bill */
            foreach (Recurrence::between($bill->due_rule, null, $this->today, $until) as $date) {
                // Paid ahead of time, so the balance already reflects it.
                if ($this->isPaid($bill, $date)) {
                    continue;
                }

                $events->push([
                    'type' => 'bill',
                    'direction' => 'out',
                    'name' => $bill->name,
                    'amount' => (float) $bill->amount,
                    'is_estimated' => (bool) $bill->is_variable,
                    'date' => $date,
                ]);
            }
        }

        foreach ($this->budgets as $budget) {
            /** @var SpendingPlan $budget */
            $spent = $this->recentEntries->filter(fn (Transaction $entry) => $this->budgetFor($entry)?->is($budget));

            $events->push(...$this->allowanceEvents(
                ['type' => 'budget', 'name' => $budget->name, 'is_estimated' => true],
                (float) $budget->amount,
                $budget->frequency,
                $budget->created_at ?? $this->today,
                $until,
                $spent,
            ));
        }

        foreach ($this->goals as $goal) {
            /** @var SavingsGoal $goal */
            $saved = $this->recentEntries->filter(fn (Transaction $entry) => $entry->type === 'savings'
                && (int) ($entry->metadata['goal_id'] ?? 0) === $goal->id);

            $events->push(...$this->allowanceEvents(
                ['type' => 'savings', 'name' => $goal->name, 'is_estimated' => false],
                (float) $goal->monthly_contribution,
                'Monthly',
                $this->today,
                $until,
                $saved,
            ));
        }

        return $this->events = $this->withoutRecorded($events)
            // Income first on a shared date, so the running balance is not
            // dragged down by money that is covered the same day it arrives.
            ->sortBy(fn (array $event) => [$event['date']->timestamp, $event['direction'] === 'in' ? 0 : 1])
            ->values();
    }

    /**
     * Drop today's events that the user has already recorded.
     *
     * Recording one moves the account balance, so leaving it scheduled as well
     * would count the same money twice. Entries where the user answered the
     * bill question in Quick Add need no guessing and are skipped here. The rest
     * are matched on the strongest evidence first, and each one settles at most
     * one event. Budgets and savings are handled by allowanceEvents() instead.
     *
     * @param  Collection<int, array<string, mixed>>  $events
     * @return Collection<int, array<string, mixed>>
     */
    private function withoutRecorded(Collection $events): Collection
    {
        $rules = [
            fn (array $event, Transaction $entry) => self::sameText($event['name'], $entry->description),
            fn (array $event, Transaction $entry) => round($event['amount'], 2) === round((float) $entry->amount, 2),
            // Pay often differs from the estimate, so "Salary" is enough.
            fn (array $event, Transaction $entry) => $event['type'] === 'income' && self::sameText($event['category'], $entry->category),
        ];

        $entries = $this->recentEntries
            ->filter(fn (Transaction $entry) => $entry->occurred_on->isSameDay($this->today))
            ->whereIn('type', ['income', 'expense'])
            ->reject(fn (Transaction $entry) => $this->budgetFor($entry) !== null)
            ->reject(fn (Transaction $entry) => isset($entry->metadata['bill_id']) || ($entry->metadata['not_a_bill'] ?? false))
            ->keyBy('id');

        foreach ($rules as $matches) {
            foreach ($entries as $id => $entry) {
                $type = $entry->type === 'income' ? 'income' : 'bill';

                $settled = $events->search(fn (array $event) => $event['type'] === $type
                    && $event['date']->isSameDay($this->today)
                    && $matches($event, $entry));

                if ($settled !== false) {
                    $events->forget($settled);
                    $entries->forget($id);
                }
            }
        }

        return $events;
    }

    /**
     * Money allotted per period, less whatever has been recorded against it.
     *
     * The period already under way is still owed today, but only what is left
     * of it. Later ones fall on the day they start.
     *
     * @param  array<string, mixed>  $event
     * @param  Collection<int, Transaction>  $used
     * @return array<int, array<string, mixed>>
     */
    private function allowanceEvents(array $event, float $amount, ?string $frequency, Carbon $anchor, Carbon $until, Collection $used): array
    {
        return Recurrence::periods($frequency, $anchor, $this->today, $until)
            ->map(function (array $period) use ($event, $amount, $frequency, $used) {
                [$start, $next] = $period;

                $recorded = (float) $used
                    ->filter(fn (Transaction $entry) => $entry->occurred_on->gte($start) && $entry->occurred_on->lt($next))
                    ->sum('amount');

                $underWay = $start->lt($this->today);

                return [
                    ...$event,
                    'direction' => 'out',
                    'amount' => round($amount - $recorded, 2),
                    'date' => $underWay ? $this->today->copy() : $start,
                    'period_label' => $underWay ? self::PERIOD_LABELS[$frequency] : null,
                ];
            })
            ->filter(fn (array $event) => $event['amount'] > 0)
            ->values()
            ->all();
    }

    /**
     * The budget an expense was spent from: the one chosen as its category, or
     * failing that, one it is named after. Bills are never budget spending.
     */
    private function budgetFor(Transaction $entry): ?SpendingPlan
    {
        if ($entry->type !== 'expense' || isset($entry->metadata['bill_id'])) {
            return null;
        }

        return $this->budgets->first(fn (SpendingPlan $budget) => self::sameText($budget->name, $entry->category))
            ?? $this->budgets->first(fn (SpendingPlan $budget) => self::sameText($budget->name, $entry->description));
    }

    private static function sameText(?string $a, ?string $b): bool
    {
        return $a !== null && $b !== null && mb_strtolower(trim($a)) === mb_strtolower(trim($b));
    }

    private static function relativeLabel(?Carbon $date, Carbon $today): ?string
    {
        if ($date === null) {
            return null;
        }

        if ($date->isSameDay($today)) {
            return 'Today';
        }

        if ($date->isSameDay($today->copy()->addDay())) {
            return 'Tomorrow';
        }

        $days = (int) $today->diffInDays($date);

        return $days <= 30 ? "In {$days} days" : $date->format('M j');
    }
}
