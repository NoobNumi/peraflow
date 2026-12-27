<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GoalController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('settings/Goals', [
            'goals' => $request->user()->savingsGoals()->orderBy('name')->get()
                ->map(fn ($goal) => [
                    'id' => $goal->id,
                    'name' => $goal->name,
                    'target_amount' => $goal->target_amount === null ? null : (float) $goal->target_amount,
                    'current_amount' => (float) $goal->current_amount,
                    'monthly_contribution' => $goal->monthly_contribution === null ? null : (float) $goal->monthly_contribution,
                    'is_active' => (bool) $goal->is_active,
                ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->user()->savingsGoals()->create($this->validated($request));

        return back();
    }

    public function update(Request $request, int $goal): RedirectResponse
    {
        $request->user()->savingsGoals()->findOrFail($goal)->update($this->validated($request));

        return back();
    }

    public function destroy(Request $request, int $goal): RedirectResponse
    {
        $request->user()->savingsGoals()->findOrFail($goal)->delete();

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'target_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'monthly_contribution' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'is_active' => ['boolean'],
        ]);

        return [
            'name' => $validated['name'],
            'target_amount' => $validated['target_amount'] ?? null,
            'monthly_contribution' => $validated['monthly_contribution'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
        ];
    }
}
