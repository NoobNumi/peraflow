<?php

use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('every financial setup page is reachable', function (string $uri) {
    $this->get($uri)->assertOk();
})->with([
    '/settings/accounts',
    '/settings/income',
    '/settings/bills',
    '/settings/budgets',
    '/settings/goals',
    '/settings/preferences',
]);

test('settings redirects to accounts', function () {
    $this->get('/settings')->assertRedirect('/settings/accounts');
});

test('guests cannot reach financial setup', function () {
    auth()->logout();

    $this->get('/settings/accounts')->assertRedirect('/login');
});

test('an account can be added, edited and removed', function () {
    $this->post('/settings/accounts', [
        'name' => 'BDO Checking',
        'type' => 'Bank',
        'balance' => '35000',
    ])->assertRedirect();

    $account = $this->user->accounts()->sole();
    expect($account->name)->toBe('BDO Checking')
        ->and((float) $account->current_balance)->toBe(35000.0);

    $this->patch("/settings/accounts/{$account->id}", [
        'name' => 'BDO Savings',
        'type' => 'Savings',
        'balance' => '36000',
    ])->assertRedirect();

    $account->refresh();
    expect($account->name)->toBe('BDO Savings')
        ->and((float) $account->current_balance)->toBe(36000.0);

    $this->delete("/settings/accounts/{$account->id}")->assertRedirect();
    expect($this->user->accounts()->count())->toBe(0);
});

test('accounts are not limited to a fixed set of providers', function () {
    foreach (['Maya', 'Under the mattress', 'Coop share capital'] as $name) {
        $this->post('/settings/accounts', ['name' => $name, 'type' => 'Other', 'balance' => '100'])
            ->assertRedirect();
    }

    expect($this->user->accounts()->pluck('name')->all())
        ->toEqualCanonicalizing(['Maya', 'Under the mattress', 'Coop share capital']);
});

test('an income source can be added and disabled', function () {
    $this->post('/settings/income', [
        'name' => 'Freelance',
        'type' => 'Freelance',
        'amount' => '8000',
        'frequency' => 'Monthly',
        'expected_timing' => 'Every month on day 14',
        'is_variable' => true,
    ])->assertRedirect();

    $income = $this->user->incomeSources()->sole();
    expect($income->is_active)->toBeTrue()
        ->and($income->is_variable)->toBeTrue();

    $this->patch("/settings/income/{$income->id}", [
        'name' => 'Freelance',
        'type' => 'Freelance',
        'amount' => '8000',
        'frequency' => 'Monthly',
        'is_active' => false,
    ])->assertRedirect();

    expect($income->refresh()->is_active)->toBeFalse();
});

test('a bill keeps its optional note', function () {
    $this->post('/settings/bills', [
        'name' => 'Internet',
        'category' => 'Internet',
        'amount' => '1299',
        'due_rule' => 'Every month on the 3rd',
        'description' => 'Fibre plan, auto-debited',
    ])->assertRedirect();

    expect($this->user->recurringExpenses()->sole()->description)->toBe('Fibre plan, auto-debited');
});

test('a spending budget can be named anything', function () {
    $this->post('/settings/budgets', [
        'name' => 'Dog food',
        'amount' => '1500',
        'frequency' => 'Monthly',
    ])->assertRedirect();

    expect($this->user->spendingPlans()->sole()->name)->toBe('Dog food');
});

test('a spending budget rejects a frequency the forecast cannot read', function () {
    $this->post('/settings/budgets', [
        'name' => 'Snacks',
        'amount' => '500',
        'frequency' => 'When I run out',
    ])->assertSessionHasErrors('frequency');

    expect($this->user->spendingPlans()->count())->toBe(0);
});

test('a savings goal can be added and removed', function () {
    $this->post('/settings/goals', [
        'name' => 'Emergency fund',
        'target_amount' => '20000',
        'monthly_contribution' => '5000',
    ])->assertRedirect();

    $goal = $this->user->savingsGoals()->sole();
    expect((float) $goal->target_amount)->toBe(20000.0);

    $this->delete("/settings/goals/{$goal->id}")->assertRedirect();
    expect($this->user->savingsGoals()->count())->toBe(0);
});

test('a user cannot touch another user records', function () {
    $stranger = User::factory()->create();
    $bill = $stranger->recurringExpenses()->create([
        'category' => 'Rent',
        'name' => 'Their rent',
        'amount' => 10000,
        'due_rule' => 'Every month on the 1st',
    ]);

    $this->patch("/settings/bills/{$bill->id}", [
        'name' => 'Hijacked',
        'category' => 'Rent',
        'amount' => '1',
    ])->assertNotFound();

    $this->delete("/settings/bills/{$bill->id}")->assertNotFound();

    expect($bill->refresh()->name)->toBe('Their rent');
});

test('preferences can be changed', function () {
    $this->patch('/settings/preferences', [
        'currency' => 'USD',
        'reminders_enabled' => false,
    ])->assertRedirect();

    $this->user->refresh();
    expect($this->user->currency)->toBe('USD')
        ->and($this->user->reminders_enabled)->toBeFalse();
});

test('an unsupported currency is rejected', function () {
    $this->patch('/settings/preferences', ['currency' => 'XYZ'])
        ->assertSessionHasErrors('currency');
});
