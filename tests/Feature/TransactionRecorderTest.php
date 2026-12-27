<?php

use App\Models\User;
use App\Services\TransactionRecorder;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * These call the service directly, with no HTTP request and no validation in
 * front of it. That is the point of the seam: the rules the recorder enforces
 * on its own can be proven, separately from the rules the form enforces.
 */
beforeEach(function () {
    $this->user = User::factory()->create();
    $this->account = $this->user->accounts()->create([
        'type' => 'Bank',
        'name' => 'Checking',
        'current_balance' => 10000,
    ]);

    $this->recorder = app(TransactionRecorder::class);

    $this->entry = fn (array $overrides) => array_merge([
        'amount' => '250',
        'date' => '2026-09-06',
        'description' => 'Direct call',
    ], $overrides);
});

test('the recorder is resolvable from the container without a binding', function () {
    expect(app(TransactionRecorder::class))->toBeInstanceOf(TransactionRecorder::class);
});

test('the recorder returns the transaction it created', function () {
    $transaction = $this->recorder->record($this->user, ($this->entry)([
        'type' => 'expense',
        'account_id' => $this->account->id,
    ]));

    expect($transaction->exists)->toBeTrue()
        ->and($transaction->user_id)->toBe($this->user->id)
        ->and((float) $this->account->fresh()->current_balance)->toBe(9750.0);
});

test('an account belonging to someone else is unreachable even without validation', function () {
    $stranger = User::factory()->create();
    $theirAccount = $stranger->accounts()->create([
        'type' => 'Bank',
        'name' => 'Their bank',
        'current_balance' => 5000,
    ]);

    // Validation is bypassed entirely here, so this is the recorder's own
    // scoping doing the work.
    expect(fn () => $this->recorder->record($this->user, ($this->entry)([
        'type' => 'expense',
        'account_id' => $theirAccount->id,
    ])))->toThrow(ModelNotFoundException::class);

    expect((float) $theirAccount->fresh()->current_balance)->toBe(5000.0);
});

test('a goal belonging to someone else is unreachable even without validation', function () {
    $stranger = User::factory()->create();
    $theirGoal = $stranger->savingsGoals()->create(['name' => 'Their goal', 'target_amount' => 1000]);

    expect(fn () => $this->recorder->record($this->user, ($this->entry)([
        'type' => 'savings',
        'account_id' => $this->account->id,
        'goal_id' => $theirGoal->id,
    ])))->toThrow(ModelNotFoundException::class);
});

test('a failed record leaves no partial changes behind', function () {
    $stranger = User::factory()->create();
    $theirAccount = $stranger->accounts()->create([
        'type' => 'Bank',
        'name' => 'Their bank',
        'current_balance' => 5000,
    ]);

    // The source account resolves, the destination does not. The surrounding
    // DB::transaction has to roll the whole thing back.
    try {
        $this->recorder->record($this->user, ($this->entry)([
            'type' => 'transfer',
            'from_account_id' => $this->account->id,
            'to_account_id' => $theirAccount->id,
        ]));
    } catch (ModelNotFoundException) {
        // expected
    }

    expect((float) $this->account->fresh()->current_balance)->toBe(10000.0)
        ->and($this->user->transactions()->count())->toBe(0);
});

test('reversal is exact for a repeated record and remove cycle', function () {
    $goal = $this->user->savingsGoals()->create([
        'name' => 'Emergency fund',
        'target_amount' => 20000,
        'current_amount' => 500,
    ]);

    foreach (range(1, 5) as $i) {
        $transaction = $this->recorder->record($this->user, ($this->entry)([
            'type' => 'savings',
            'account_id' => $this->account->id,
            'goal_id' => $goal->id,
            'amount' => (string) (100 * $i),
        ]));

        $this->recorder->remove($transaction);
    }

    // Any sign error in effects() would have drifted these by now.
    expect((float) $this->account->fresh()->current_balance)->toBe(10000.0)
        ->and((float) $goal->fresh()->current_amount)->toBe(500.0)
        ->and($this->user->transactions()->count())->toBe(0);
});

test('removing an entry whose goal was deleted still restores the account', function () {
    $goal = $this->user->savingsGoals()->create(['name' => 'Gone soon', 'target_amount' => 1000]);

    $transaction = $this->recorder->record($this->user, ($this->entry)([
        'type' => 'savings',
        'account_id' => $this->account->id,
        'goal_id' => $goal->id,
    ]));

    $goal->delete();

    $this->recorder->remove($transaction);

    expect((float) $this->account->fresh()->current_balance)->toBe(10000.0);
});
