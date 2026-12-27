<?php

use App\Http\Controllers\Settings\AccountController;
use App\Http\Controllers\Settings\BillController;
use App\Http\Controllers\Settings\BudgetController;
use App\Http\Controllers\Settings\GoalController;
use App\Http\Controllers\Settings\IncomeSourceController;
use App\Http\Controllers\Settings\PasswordController;
use App\Http\Controllers\Settings\PreferenceController;
use App\Http\Controllers\Settings\ProfileController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware('auth')->group(function () {
    Route::redirect('settings', 'settings/accounts');

    /*
     * Financial setup. These edit the same records onboarding creates and the
     * forecast reads, so a change here immediately moves the dashboard.
     */
    Route::get('settings/accounts', [AccountController::class, 'index'])->name('accounts.index');
    Route::post('settings/accounts', [AccountController::class, 'store'])->name('accounts.store');
    Route::patch('settings/accounts/{account}', [AccountController::class, 'update'])->name('accounts.update');
    Route::delete('settings/accounts/{account}', [AccountController::class, 'destroy'])->name('accounts.destroy');

    Route::get('settings/income', [IncomeSourceController::class, 'index'])->name('income.index');
    Route::post('settings/income', [IncomeSourceController::class, 'store'])->name('income.store');
    Route::patch('settings/income/{incomeSource}', [IncomeSourceController::class, 'update'])->name('income.update');
    Route::delete('settings/income/{incomeSource}', [IncomeSourceController::class, 'destroy'])->name('income.destroy');

    Route::get('settings/bills', [BillController::class, 'index'])->name('bills.index');
    Route::post('settings/bills', [BillController::class, 'store'])->name('bills.store');
    Route::patch('settings/bills/{bill}', [BillController::class, 'update'])->name('bills.update');
    Route::delete('settings/bills/{bill}', [BillController::class, 'destroy'])->name('bills.destroy');

    Route::get('settings/budgets', [BudgetController::class, 'index'])->name('budgets.index');
    Route::post('settings/budgets', [BudgetController::class, 'store'])->name('budgets.store');
    Route::patch('settings/budgets/{budget}', [BudgetController::class, 'update'])->name('budgets.update');
    Route::delete('settings/budgets/{budget}', [BudgetController::class, 'destroy'])->name('budgets.destroy');

    Route::get('settings/goals', [GoalController::class, 'index'])->name('goals.index');
    Route::post('settings/goals', [GoalController::class, 'store'])->name('goals.store');
    Route::patch('settings/goals/{goal}', [GoalController::class, 'update'])->name('goals.update');
    Route::delete('settings/goals/{goal}', [GoalController::class, 'destroy'])->name('goals.destroy');

    /*
     * Preferences and account.
     */
    Route::get('settings/preferences', [PreferenceController::class, 'edit'])->name('preferences.edit');
    Route::patch('settings/preferences', [PreferenceController::class, 'update'])->name('preferences.update');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('settings/password', [PasswordController::class, 'update'])->name('password.update');

    Route::get('settings/appearance', function () {
        return Inertia::render('settings/Appearance');
    })->name('appearance');
});
