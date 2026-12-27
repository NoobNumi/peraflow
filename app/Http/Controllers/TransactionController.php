<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTransactionRequest;
use App\Services\TransactionRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function store(StoreTransactionRequest $request, TransactionRecorder $recorder): RedirectResponse
    {
        $recorder->record($request->user(), $request->validated());

        return back();
    }

    public function destroy(Request $request, int $transaction, TransactionRecorder $recorder): RedirectResponse
    {
        // Resolved through the user so another person's entry is a 404, never
        // something the recorder has to defend against.
        $recorder->remove($request->user()->transactions()->findOrFail($transaction));

        return back();
    }
}
