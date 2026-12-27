<?php

namespace App\Http\Controllers;

use App\Support\Forecast;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $forecast = Forecast::for($request->user());

        return Inertia::render('Today', [
            'hasSetup' => $forecast->hasSetup(),
            'summary' => $forecast->summary(),
            'today' => $forecast->today(),
            'accounts' => $forecast->accounts(),
            'goals' => $forecast->goals(),
            'bills' => $forecast->payableBills(),
            'budgets' => $forecast->budgetNames(),
            // Just enough of the timeline to show what is coming next.
            'upcoming' => array_slice($forecast->timeline(60), 0, 6),
        ]);
    }
}
