<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    /**
     * Account types are labels only. They never change how a balance behaves.
     */
    public const TYPES = ['Bank', 'E-wallet', 'Cash', 'Savings', 'Other'];

    public function index(Request $request): Response
    {
        return Inertia::render('settings/Accounts', [
            'accounts' => $request->user()->accounts()->orderBy('name')->get()
                ->map(fn ($account) => [
                    'id' => $account->id,
                    'name' => $account->name,
                    'type' => $account->type,
                    'balance' => (float) $account->current_balance,
                ]),
            'types' => self::TYPES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->user()->accounts()->create($this->validated($request));

        return back();
    }

    public function update(Request $request, int $account): RedirectResponse
    {
        $request->user()->accounts()->findOrFail($account)->update($this->validated($request));

        return back();
    }

    public function destroy(Request $request, int $account): RedirectResponse
    {
        $request->user()->accounts()->findOrFail($account)->delete();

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
            'balance' => ['required', 'numeric', 'min:-9999999999.99', 'max:9999999999.99'],
        ]);

        return [
            'name' => $validated['name'],
            'type' => $validated['type'],
            'current_balance' => $validated['balance'],
        ];
    }
}
