<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BudgetController extends Controller
{
    public const FREQUENCIES = ['Weekly', 'Every 2 weeks', 'Monthly'];

    /**
     * Suggestions only. Spending budgets are entirely optional, and groceries
     * is just one option among many rather than a required category.
     */
    public const SUGGESTED_NAMES = ['Groceries', 'Food', 'Transport', 'Subscriptions', 'Family support', 'Pets', 'Other'];

    public function index(Request $request): Response
    {
        return Inertia::render('settings/Budgets', [
            'budgets' => $request->user()->spendingPlans()->orderBy('name')->get()
                ->map(fn ($budget) => [
                    'id' => $budget->id,
                    'name' => $budget->name,
                    'amount' => $budget->amount === null ? null : (float) $budget->amount,
                    'frequency' => $budget->frequency,
                    'is_active' => (bool) $budget->is_active,
                ]),
            'frequencies' => self::FREQUENCIES,
            'suggestions' => self::SUGGESTED_NAMES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->user()->spendingPlans()->create($this->validated($request));

        return back();
    }

    public function update(Request $request, int $budget): RedirectResponse
    {
        $request->user()->spendingPlans()->findOrFail($budget)->update($this->validated($request));

        return back();
    }

    public function destroy(Request $request, int $budget): RedirectResponse
    {
        $request->user()->spendingPlans()->findOrFail($budget)->delete();

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'frequency' => ['required', Rule::in(self::FREQUENCIES)],
            'is_active' => ['boolean'],
        ]);

        return [
            'name' => $validated['name'],
            'amount' => $validated['amount'],
            'frequency' => $validated['frequency'],
            'is_active' => $validated['is_active'] ?? true,
        ];
    }
}
