<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BillController extends Controller
{
    /**
     * Suggestions offered when adding a bill. The user is free to ignore them
     * and type anything, so nothing here is assumed to apply.
     */
    public const SUGGESTED_CATEGORIES = [
        'Rent', 'Electricity', 'Water', 'Internet', 'Phone',
        'Insurance', 'Loan', 'Subscription', 'Tuition', 'Other',
    ];

    public function index(Request $request): Response
    {
        return Inertia::render('settings/Bills', [
            'bills' => $request->user()->recurringExpenses()->orderBy('name')->get()
                ->map(fn ($bill) => [
                    'id' => $bill->id,
                    'name' => $bill->name,
                    'category' => $bill->category,
                    'description' => $bill->description,
                    'amount' => $bill->amount === null ? null : (float) $bill->amount,
                    'due_rule' => $bill->due_rule,
                    'is_variable' => (bool) $bill->is_variable,
                    'is_active' => (bool) $bill->is_active,
                ]),
            'categories' => self::SUGGESTED_CATEGORIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->user()->recurringExpenses()->create($this->validated($request));

        return back();
    }

    public function update(Request $request, int $bill): RedirectResponse
    {
        $request->user()->recurringExpenses()->findOrFail($bill)->update($this->validated($request));

        return back();
    }

    public function destroy(Request $request, int $bill): RedirectResponse
    {
        $request->user()->recurringExpenses()->findOrFail($bill)->delete();

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
            'amount' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'due_rule' => ['nullable', 'string', 'max:255'],
            'is_variable' => ['boolean'],
            'is_active' => ['boolean'],
        ]);

        return [
            'name' => $validated['name'],
            'category' => $validated['category'],
            'description' => $validated['description'] ?? null,
            'amount' => $validated['amount'] ?? null,
            'due_rule' => $validated['due_rule'] ?? null,
            'is_variable' => $validated['is_variable'] ?? false,
            'is_active' => $validated['is_active'] ?? true,
        ];
    }
}
