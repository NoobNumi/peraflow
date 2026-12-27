<?php

use App\Models\User;

/**
 * Characterization tests: these pin down what Quick Add does today, so the
 * planned TransactionRecorder refactor can be proven behaviour-preserving.
 * If one of these has to change during that refactor, the behaviour changed.
 */
beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);

    $this->checking = $this->user->accounts()->create([
        'type' => 'Bank',
        'name' => 'Checking',
        'current_balance' => 10000,
    ]);

    $this->wallet = $this->user->accounts()->create([
        'type' => 'E-wallet',
        'name' => 'GCash',
        'current_balance' => 2000,
    ]);

    $this->goal = $this->user->savingsGoals()->create([
        'name' => 'Emergency fund',
        'target_amount' => 20000,
        'current_amount' => 500,
    ]);

    $this->balanceOf = fn ($account) => (float) $account->fresh()->current_balance;
    $this->savedInGoal = fn () => (float) $this->goal->fresh()->current_amount;
});

/**
 * @return array<string, mixed>
 */
function payload(array $overrides = []): array
{
    return array_merge([
        'amount' => '250',
        'date' => '2026-09-06',
        'description' => 'Test entry',
    ], $overrides);
}

test('guests cannot record a transaction', function () {
    auth()->logout();

    $this->post('/transactions', payload(['type' => 'expense']))->assertRedirect('/login');
});

/*
|--------------------------------------------------------------------------
| Recording
|--------------------------------------------------------------------------
*/

test('recording income increases the account balance', function () {
    $this->post('/transactions', payload([
        'type' => 'income',
        'account_id' => $this->checking->id,
        'category' => 'salary',
    ]))->assertRedirect();

    expect(($this->balanceOf)($this->checking))->toBe(10250.0);

    $entry = $this->user->transactions()->sole();
    expect($entry->type)->toBe('income')
        ->and($entry->account_id)->toBe($this->checking->id)
        ->and($entry->category)->toBe('salary')
        ->and($entry->occurred_on->toDateString())->toBe('2026-09-06');
});

test('recording an expense decreases the account balance', function () {
    $this->post('/transactions', payload([
        'type' => 'expense',
        'account_id' => $this->checking->id,
        'category' => 'groceries',
    ]))->assertRedirect();

    expect(($this->balanceOf)($this->checking))->toBe(9750.0);
    expect($this->user->transactions()->sole()->category)->toBe('groceries');
});

test('recording savings moves money from the account into the goal', function () {
    $this->post('/transactions', payload([
        'type' => 'savings',
        'account_id' => $this->checking->id,
        'goal_id' => $this->goal->id,
    ]))->assertRedirect();

    expect(($this->balanceOf)($this->checking))->toBe(9750.0)
        ->and(($this->savedInGoal)())->toBe(750.0);

    // The goal is recorded in metadata rather than a column.
    $entry = $this->user->transactions()->sole();
    expect($entry->metadata['goal_id'])->toBe($this->goal->id)
        ->and($entry->metadata['goal_name'])->toBe('Emergency fund');
});

test('a transfer moves money between two accounts', function () {
    $this->post('/transactions', payload([
        'type' => 'transfer',
        'from_account_id' => $this->checking->id,
        'to_account_id' => $this->wallet->id,
    ]))->assertRedirect();

    expect(($this->balanceOf)($this->checking))->toBe(9750.0)
        ->and(($this->balanceOf)($this->wallet))->toBe(2250.0);

    // The transaction is filed against the source account.
    $entry = $this->user->transactions()->sole();
    expect($entry->account_id)->toBe($this->checking->id)
        ->and($entry->metadata['to_account_id'])->toBe($this->wallet->id)
        ->and($entry->metadata['to_account_name'])->toBe('GCash')
        ->and($entry->metadata['from_account_name'])->toBe('Checking');
});

test('an empty description falls back to the transaction type', function () {
    $this->post('/transactions', payload([
        'type' => 'expense',
        'account_id' => $this->checking->id,
        'description' => '',
    ]))->assertRedirect();

    expect($this->user->transactions()->sole()->description)->toBe('Expense');
});

/*
|--------------------------------------------------------------------------
| Reversing
|--------------------------------------------------------------------------
*/

test('deleting income takes the money back out', function () {
    $this->post('/transactions', payload(['type' => 'income', 'account_id' => $this->checking->id]));
    $entry = $this->user->transactions()->sole();

    $this->delete("/transactions/{$entry->id}")->assertRedirect();

    expect(($this->balanceOf)($this->checking))->toBe(10000.0)
        ->and($this->user->transactions()->count())->toBe(0);
});

test('deleting an expense restores the balance', function () {
    $this->post('/transactions', payload(['type' => 'expense', 'account_id' => $this->checking->id]));
    $entry = $this->user->transactions()->sole();

    $this->delete("/transactions/{$entry->id}")->assertRedirect();

    expect(($this->balanceOf)($this->checking))->toBe(10000.0);
});

test('deleting a savings entry pulls the money back out of the goal', function () {
    $this->post('/transactions', payload([
        'type' => 'savings',
        'account_id' => $this->checking->id,
        'goal_id' => $this->goal->id,
    ]));
    $entry = $this->user->transactions()->sole();

    $this->delete("/transactions/{$entry->id}")->assertRedirect();

    expect(($this->balanceOf)($this->checking))->toBe(10000.0)
        ->and(($this->savedInGoal)())->toBe(500.0);
});

test('deleting a transfer moves the money back', function () {
    $this->post('/transactions', payload([
        'type' => 'transfer',
        'from_account_id' => $this->checking->id,
        'to_account_id' => $this->wallet->id,
    ]));
    $entry = $this->user->transactions()->sole();

    $this->delete("/transactions/{$entry->id}")->assertRedirect();

    expect(($this->balanceOf)($this->checking))->toBe(10000.0)
        ->and(($this->balanceOf)($this->wallet))->toBe(2000.0);
});

test('recording then deleting leaves every balance exactly as it started', function (string $type) {
    // Datasets are resolved before beforeEach runs, so the ids are filled in here.
    $extra = match ($type) {
        'income', 'expense' => ['account_id' => $this->checking->id],
        'savings' => ['account_id' => $this->checking->id, 'goal_id' => $this->goal->id],
        'transfer' => ['from_account_id' => $this->checking->id, 'to_account_id' => $this->wallet->id],
    };

    $this->post('/transactions', payload([...$extra, 'type' => $type]))->assertRedirect();
    $this->delete('/transactions/'.$this->user->transactions()->sole()->id)->assertRedirect();

    expect(($this->balanceOf)($this->checking))->toBe(10000.0)
        ->and(($this->balanceOf)($this->wallet))->toBe(2000.0)
        ->and(($this->savedInGoal)())->toBe(500.0);
})->with(['income', 'expense', 'savings', 'transfer']);

/*
|--------------------------------------------------------------------------
| Validation and scoping
|--------------------------------------------------------------------------
*/

test('a transfer to the same account is rejected', function () {
    $this->post('/transactions', payload([
        'type' => 'transfer',
        'from_account_id' => $this->checking->id,
        'to_account_id' => $this->checking->id,
    ]))->assertSessionHasErrors('to_account_id');

    expect(($this->balanceOf)($this->checking))->toBe(10000.0)
        ->and($this->user->transactions()->count())->toBe(0);
});

test('an unknown transaction type is rejected', function () {
    $this->post('/transactions', payload(['type' => 'refund', 'account_id' => $this->checking->id]))
        ->assertSessionHasErrors('type');
});

test('an amount of zero is rejected', function () {
    $this->post('/transactions', payload(['type' => 'expense', 'account_id' => $this->checking->id, 'amount' => '0']))
        ->assertSessionHasErrors('amount');
});

test('an account is required for income, expense and savings', function (string $type) {
    $this->post('/transactions', payload(['type' => $type, 'goal_id' => $this->goal->id]))
        ->assertSessionHasErrors('account_id');
})->with(['income', 'expense', 'savings']);

test('a savings entry requires a goal', function () {
    $this->post('/transactions', payload(['type' => 'savings', 'account_id' => $this->checking->id]))
        ->assertSessionHasErrors('goal_id');
});

test('another user account cannot be used', function () {
    $stranger = User::factory()->create();
    $theirAccount = $stranger->accounts()->create([
        'type' => 'Bank',
        'name' => 'Their bank',
        'current_balance' => 5000,
    ]);

    $this->post('/transactions', payload(['type' => 'expense', 'account_id' => $theirAccount->id]))
        ->assertSessionHasErrors('account_id');

    expect((float) $theirAccount->fresh()->current_balance)->toBe(5000.0);
});

test('another user goal cannot be used', function () {
    $stranger = User::factory()->create();
    $theirGoal = $stranger->savingsGoals()->create(['name' => 'Their goal', 'target_amount' => 1000]);

    $this->post('/transactions', payload([
        'type' => 'savings',
        'account_id' => $this->checking->id,
        'goal_id' => $theirGoal->id,
    ]))->assertSessionHasErrors('goal_id');
});

test('another user transaction cannot be deleted', function () {
    $stranger = User::factory()->create();
    $theirAccount = $stranger->accounts()->create([
        'type' => 'Bank',
        'name' => 'Their bank',
        'current_balance' => 5000,
    ]);
    $theirEntry = $stranger->transactions()->create([
        'account_id' => $theirAccount->id,
        'type' => 'expense',
        'description' => 'Theirs',
        'amount' => 100,
        'occurred_on' => '2026-09-06',
    ]);

    $this->delete("/transactions/{$theirEntry->id}")->assertNotFound();

    expect($stranger->transactions()->count())->toBe(1)
        ->and((float) $theirAccount->fresh()->current_balance)->toBe(5000.0);
});

/*
|--------------------------------------------------------------------------
| Linking an expense to a bill
|--------------------------------------------------------------------------
*/

describe('bill payments', function () {
    beforeEach(function () {
        $bill = ['category' => 'Internet', 'name' => 'Internet', 'amount' => 1299, 'due_rule' => 'Every month on the 12th'];
        $this->bill = $this->user->recurringExpenses()->create($bill);
        $this->otherBill = User::factory()->create()->recurringExpenses()->create($bill);
        $this->send = fn (array $data) => $this->post('/transactions', payload([
            'type' => 'expense', 'account_id' => $this->checking->id, ...$data,
        ]));
    });

    test('an expense can be recorded against a bill', function () {
        ($this->send)(['bill_id' => $this->bill->id, 'bill_due_on' => '2026-09-12', 'description' => ''])->assertSessionHasNoErrors();

        $entry = $this->user->transactions()->sole();
        expect($entry->description)->toBe('Internet')
            ->and($entry->metadata)->toEqual(['bill_id' => $this->bill->id, 'bill_name' => 'Internet', 'bill_due_on' => '2026-09-12'])
            ->and(($this->balanceOf)($this->checking))->toBe(9750.0);
    });

    test('a bill needs one of its own due dates', function () {
        ($this->send)(['bill_id' => $this->bill->id])->assertSessionHasErrors('bill_due_on');
        ($this->send)(['bill_id' => $this->bill->id, 'bill_due_on' => '2026-09-13'])->assertSessionHasErrors('bill_due_on');

        expect($this->user->transactions()->count())->toBe(0);
    });

    test('another user bill cannot be used', function () {
        ($this->send)(['bill_id' => $this->otherBill->id, 'bill_due_on' => '2026-09-12'])->assertSessionHasErrors('bill_id');
    });
});
