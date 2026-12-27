<?php

namespace App\Http\Controllers;

use App\Support\Forecast;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TimelineController extends Controller
{
    public function index(Request $request): Response
    {
        $forecast = Forecast::for($request->user());

        return Inertia::render('Timeline', [
            'hasSetup' => $forecast->hasSetup(),
            'openingBalance' => $forecast->totalBalance(),
            'summary' => $forecast->summary(),
            'events' => $forecast->timeline(),
        ]);
    }
}
