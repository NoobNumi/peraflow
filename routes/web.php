<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\TimelineController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    // The three things PeraFlow is about: what I have now, what is coming,
    // and what already happened.
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('timeline', [TimelineController::class, 'index'])->name('timeline');
    Route::get('activity', [ActivityController::class, 'index'])->name('activity');

    // Quick Add records something that actually happened.
    Route::post('transactions', [TransactionController::class, 'store'])->name('transactions.store');
    Route::delete('transactions/{transaction}', [TransactionController::class, 'destroy'])->name('transactions.destroy');

    Route::get('onboarding', [OnboardingController::class, 'show'])->name('onboarding');
    Route::post('onboarding', [OnboardingController::class, 'store'])->name('onboarding.store');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
