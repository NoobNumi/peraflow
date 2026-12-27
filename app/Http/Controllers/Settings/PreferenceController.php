<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PreferenceController extends Controller
{
    public const CURRENCIES = [
        ['code' => 'PHP', 'label' => 'Philippine peso (₱)'],
        ['code' => 'USD', 'label' => 'US dollar ($)'],
        ['code' => 'EUR', 'label' => 'Euro (€)'],
        ['code' => 'GBP', 'label' => 'British pound (£)'],
        ['code' => 'SGD', 'label' => 'Singapore dollar (S$)'],
        ['code' => 'AUD', 'label' => 'Australian dollar (A$)'],
        ['code' => 'JPY', 'label' => 'Japanese yen (¥)'],
    ];

    public function edit(Request $request): Response
    {
        return Inertia::render('settings/Preferences', [
            'currencies' => self::CURRENCIES,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'currency' => ['required', Rule::in(array_column(self::CURRENCIES, 'code'))],
            'reminders_enabled' => ['boolean'],
        ]);

        $request->user()->update([
            'currency' => $validated['currency'],
            'reminders_enabled' => $validated['reminders_enabled'] ?? false,
        ]);

        return back();
    }
}
