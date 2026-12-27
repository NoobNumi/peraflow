<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class IncomeSourceController extends Controller
{
    /** Selectable labels, not assumptions about how the user earns. */
    public const TYPES = ['Salary', 'Freelance', 'Business', 'Allowance', 'Pension', 'Side income', 'Other'];

    public const FREQUENCIES = ['Weekly', 'Every 2 weeks', 'Twice a month', 'Monthly', 'Irregular'];

    public function index(Request $request): Response
    {
        return Inertia::render('settings/Income', [
            'incomeSources' => $request->user()->incomeSources()->orderBy('name')->get()
                ->map(fn ($income) => [
                    'id' => $income->id,
                    'name' => $income->name,
                    'type' => $income->type,
                    'amount' => $income->amount === null ? null : (float) $income->amount,
                    'frequency' => $income->frequency,
                    'expected_timing' => $income->expected_timing,
                    'is_variable' => (bool) $income->is_variable,
                    'is_active' => (bool) $income->is_active,
                ]),
            'types' => self::TYPES,
            'frequencies' => self::FREQUENCIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->user()->incomeSources()->create($this->validated($request));

        return back();
    }

    public function update(Request $request, int $incomeSource): RedirectResponse
    {
        $request->user()->incomeSources()->findOrFail($incomeSource)->update($this->validated($request));

        return back();
    }

    public function destroy(Request $request, int $incomeSource): RedirectResponse
    {
        $request->user()->incomeSources()->findOrFail($incomeSource)->delete();

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(self::TYPES)],
            'amount' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'frequency' => ['required', Rule::in(self::FREQUENCIES)],
            'expected_timing' => ['nullable', 'string', 'max:255'],
            'is_variable' => ['boolean'],
            'is_active' => ['boolean'],
        ]);

        return [
            'name' => $validated['name'],
            'type' => $validated['type'],
            'amount' => $validated['amount'] ?? null,
            'frequency' => $validated['frequency'],
            'expected_timing' => $validated['expected_timing'] ?? null,
            'is_variable' => $validated['is_variable'] ?? false,
            'is_active' => $validated['is_active'] ?? true,
        ];
    }
}
