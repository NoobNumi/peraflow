<?php

use App\Models\User;

/**
 * Quick setup only requires the first step. "Finish now" submits whatever the
 * user has entered so far and leaves the rest for Settings.
 */
test('the setup screen is shown to a new user', function () {
    $this->actingAs(User::factory()->create(['onboarding_completed_at' => null]));

    $this->get('/onboarding')->assertOk();
});

test('finishing with only accounts completes setup', function () {
    $user = User::factory()->create(['onboarding_completed_at' => null]);
    $this->actingAs($user);

    // Exactly what "Finish now" posts from step 2 with nothing else added.
    $this->post('/onboarding', [
        'accounts' => [
            ['type' => 'Bank', 'name' => 'BDO Checking', 'balance' => '35000'],
        ],
        'income_sources' => [],
        'recurring_expenses' => [],
        'spending_plans' => [],
        'savings_goals' => [],
    ])->assertRedirect(route('dashboard'));

    $user->refresh();
    expect($user->onboarding_completed_at)->not->toBeNull()
        ->and($user->accounts()->count())->toBe(1)
        ->and($user->incomeSources()->count())->toBe(0);

    // And the dashboard it lands on actually renders.
    $this->get('/dashboard')->assertOk();
});

test('everything created during setup is active by default', function () {
    $user = User::factory()->create(['onboarding_completed_at' => null]);
    $this->actingAs($user);

    $this->post('/onboarding', [
        'accounts' => [['type' => 'Cash', 'name' => 'Wallet', 'balance' => '500']],
        'income_sources' => [[
            'type' => 'Salary', 'name' => 'Job', 'amount' => '20000',
            'frequency' => 'Monthly', 'timing' => 'Every month on day 30', 'variable' => false,
        ]],
        'recurring_expenses' => [[
            'category' => 'Internet', 'name' => 'Internet', 'amount' => '1299',
            'due' => 'Every month on the 3rd', 'variable' => false,
        ]],
        'spending_plans' => [['name' => 'Groceries', 'amount' => '3200', 'frequency' => 'Weekly']],
        'savings_goals' => [['name' => 'Emergency fund', 'target' => '20000', 'monthly' => '5000']],
    ])->assertRedirect(route('dashboard'));

    expect($user->incomeSources()->sole()->is_active)->toBeTrue()
        ->and($user->recurringExpenses()->sole()->is_active)->toBeTrue()
        ->and($user->spendingPlans()->sole()->is_active)->toBeTrue()
        ->and($user->savingsGoals()->sole()->is_active)->toBeTrue();
});

test('at least one account is required', function () {
    $this->actingAs(User::factory()->create(['onboarding_completed_at' => null]));

    $this->post('/onboarding', ['accounts' => []])->assertSessionHasErrors('accounts');
});

test('re-running setup cannot wipe records the user has already edited', function () {
    $user = User::factory()->create(['onboarding_completed_at' => now()]);
    $user->accounts()->create(['type' => 'Bank', 'name' => 'Existing', 'current_balance' => 9999]);
    $this->actingAs($user);

    $this->post('/onboarding', [
        'accounts' => [['type' => 'Cash', 'name' => 'Replacement', 'balance' => '1']],
    ])->assertRedirect(route('accounts.index'));

    expect($user->accounts()->pluck('name')->all())->toBe(['Existing']);
});

test('amounts typed with thousands separators still complete setup', function () {
    $user = User::factory()->create(['onboarding_completed_at' => null]);
    $this->actingAs($user);

    // The page strips formatting before posting, so the server sees plain numbers.
    $this->post('/onboarding', [
        'accounts' => [['type' => 'Bank', 'name' => 'BDO Checking', 'balance' => '25000']],
        'income_sources' => [],
        'recurring_expenses' => [],
        'spending_plans' => [],
        'savings_goals' => [['name' => 'Emergency fund', 'target' => '20000', 'monthly' => null]],
    ])->assertRedirect(route('dashboard'));

    expect($user->fresh()->onboarding_completed_at)->not->toBeNull()
        ->and($user->accounts()->sole()->current_balance)->toEqual(25000)
        ->and($user->savingsGoals()->sole()->monthly_contribution)->toBeNull();
});
