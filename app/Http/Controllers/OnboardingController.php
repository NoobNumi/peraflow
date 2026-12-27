<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Settings\AccountController;
use App\Http\Controllers\Settings\BudgetController;
use App\Http\Controllers\Settings\IncomeSourceController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class OnboardingController extends Controller
{
    /**
     * Quick setup. Only the first step is required; everything else can be
     * skipped here and added later from Settings.
     */
    public function show(Request $request): Response
    {
        // Re-running setup would wipe records the user has since edited, so
        // once they are set up we send them to Settings instead.
        if ($request->user()->onboarding_completed_at !== null) {
            return Inertia::render('Onboarding', ['alreadySetUp' => true]);
        }

        return Inertia::render('Onboarding', [
            'alreadySetUp' => false,
            'accountTypes' => AccountController::TYPES,
            'incomeTypes' => IncomeSourceController::TYPES,
            'incomeFrequencies' => IncomeSourceController::FREQUENCIES,
            'budgetFrequencies' => BudgetController::FREQUENCIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->onboarding_completed_at !== null) {
            return to_route('accounts.index');
        }

        $validated = $request->validate([
            'accounts' => ['required', 'array', 'min:1'],
            'accounts.*.type' => ['required', 'string', 'max:255'],
            'accounts.*.name' => ['required', 'string', 'max:255'],
            'accounts.*.balance' => ['nullable', 'numeric', 'min:-9999999999.99', 'max:9999999999.99'],

            'income_sources' => ['nullable', 'array'],
            'income_sources.*.type' => ['required', 'string', 'max:255'],
            'income_sources.*.name' => ['required', 'string', 'max:255'],
            'income_sources.*.amount' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'income_sources.*.frequency' => ['nullable', 'string', 'max:255'],
            'income_sources.*.timing' => ['nullable', 'string', 'max:255'],
            'income_sources.*.variable' => ['boolean'],

            'recurring_expenses' => ['nullable', 'array'],
            'recurring_expenses.*.category' => ['required', 'string', 'max:255'],
            'recurring_expenses.*.name' => ['required', 'string', 'max:255'],
            'recurring_expenses.*.amount' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'recurring_expenses.*.due' => ['nullable', 'string', 'max:255'],
            'recurring_expenses.*.variable' => ['boolean'],

            'spending_plans' => ['nullable', 'array'],
            'spending_plans.*.name' => ['required', 'string', 'max:255'],
            'spending_plans.*.amount' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'spending_plans.*.frequency' => ['nullable', 'string', 'max:255'],

            'savings_goals' => ['nullable', 'array'],
            'savings_goals.*.name' => ['required', 'string', 'max:255'],
            'savings_goals.*.target' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'savings_goals.*.monthly' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
        ]);

        DB::transaction(function () use ($user, $validated) {
            foreach ($validated['accounts'] as $account) {
                $user->accounts()->create([
                    'type' => $account['type'],
                    'name' => $account['name'],
                    'current_balance' => $account['balance'] ?? 0,
                    'currency' => $user->currency ?? 'PHP',
                ]);
            }

            foreach ($validated['income_sources'] ?? [] as $incomeSource) {
                $user->incomeSources()->create([
                    'type' => $incomeSource['type'],
                    'name' => $incomeSource['name'],
                    'amount' => $incomeSource['amount'] ?? null,
                    'frequency' => $incomeSource['frequency'] ?? null,
                    'expected_timing' => $incomeSource['timing'] ?? null,
                    'is_variable' => $incomeSource['variable'] ?? false,
                    'is_active' => true,
                ]);
            }

            foreach ($validated['recurring_expenses'] ?? [] as $expense) {
                $user->recurringExpenses()->create([
                    'category' => $expense['category'],
                    'name' => $expense['name'],
                    'amount' => $expense['amount'] ?? null,
                    'due_rule' => $expense['due'] ?? null,
                    'is_variable' => $expense['variable'] ?? false,
                    'is_active' => true,
                ]);
            }

            foreach ($validated['spending_plans'] ?? [] as $spendingPlan) {
                $user->spendingPlans()->create([
                    'name' => $spendingPlan['name'],
                    'amount' => $spendingPlan['amount'] ?? null,
                    'frequency' => $spendingPlan['frequency'] ?? null,
                    'is_active' => true,
                ]);
            }

            foreach ($validated['savings_goals'] ?? [] as $goal) {
                $user->savingsGoals()->create([
                    'name' => $goal['name'],
                    'target_amount' => $goal['target'] ?? null,
                    'monthly_contribution' => $goal['monthly'] ?? null,
                    'is_active' => true,
                ]);
            }

            $user->forceFill(['onboarding_completed_at' => now()])->save();
        });

        return to_route('dashboard');
    }
}
