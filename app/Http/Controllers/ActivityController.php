<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Support\Forecast;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ActivityController extends Controller
{
    public function index(Request $request): Response
    {
        $forecast = Forecast::for($request->user());

        $transactions = $request->user()->transactions()
            ->with('account:id,name')
            ->orderByDesc('occurred_on')
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString()
            ->through(fn (Transaction $transaction) => [
                'id' => $transaction->id,
                'type' => $transaction->type,
                'description' => $transaction->description,
                'amount' => (float) $transaction->amount,
                'category' => $transaction->category,
                'account' => $transaction->account?->name,
                'occurred_on' => $transaction->occurred_on->toDateString(),
                'day_label' => $transaction->occurred_on->format('D, M j'),
                'metadata' => $transaction->metadata,
            ]);

        return Inertia::render('Activity', [
            'transactions' => $transactions,
            'accounts' => $forecast->accounts(),
            'goals' => $forecast->goals(),
            'bills' => $forecast->payableBills(),
            'budgets' => $forecast->budgetNames(),
        ]);
    }
}
