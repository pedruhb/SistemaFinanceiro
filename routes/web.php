<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProfileSelectionController;
use App\Http\Controllers\FamilyController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\PlanningController;
use App\Http\Controllers\ReportController;
use App\Models\Family;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', [TransactionController::class, 'dashboard'])->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profiles', [ProfileSelectionController::class, 'index'])->name('profiles.index');
    Route::post('/profiles/select', [ProfileSelectionController::class, 'select'])->name('profiles.select');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/family/settings', [FamilyController::class, 'settings'])->name('family.settings');
    Route::post('/family', [FamilyController::class, 'store'])->name('family.store')->middleware('throttle:10,1');
    Route::put('/family/{family}', [FamilyController::class, 'update'])->name('family.update');
    Route::post('/family/join', [FamilyController::class, 'join'])->name('family.join')->middleware('throttle:15,1');
    Route::post('/family/invite', [FamilyController::class, 'generateInvite'])->name('family.invite')->middleware('throttle:5,1');
    Route::delete('/family/member/{user}', [FamilyController::class, 'removeMember'])->name('family.removeMember');
    Route::delete('/family/{family}', [FamilyController::class, 'destroy'])->name('family.destroy');

    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/export', [TransactionController::class, 'export'])->name('transactions.export')->middleware('throttle:10,1');
    Route::post('/transactions/import', [TransactionController::class, 'import'])->name('transactions.import')->middleware('throttle:5,1');
    Route::post('/transactions', [TransactionController::class, 'store'])->name('transactions.store');
    Route::put('/transactions/{transaction}', [TransactionController::class, 'update'])->name('transactions.update');
    Route::delete('/transactions/{transaction}', [TransactionController::class, 'destroy'])->name('transactions.destroy');

    // Credit Cards
    Route::get('/credit-cards', [\App\Http\Controllers\CreditCardController::class, 'index'])->name('credit_cards.index');
    Route::get('/credit-cards/{creditCard}/fatura', [\App\Http\Controllers\CreditCardController::class, 'invoice'])->name('credit_cards.invoice');
    Route::post('/credit-cards', [\App\Http\Controllers\CreditCardController::class, 'store'])->name('credit_cards.store');
    Route::put('/credit-cards/{creditCard}', [\App\Http\Controllers\CreditCardController::class, 'update'])->name('credit_cards.update');
    Route::delete('/credit-cards/{creditCard}', [\App\Http\Controllers\CreditCardController::class, 'destroy'])->name('credit_cards.destroy');

    // Planning (Budgets & Goals)
    Route::get('/planning', [PlanningController::class, 'index'])->name('planning.index');
    Route::post('/planning/budgets', [PlanningController::class, 'storeBudget'])->name('planning.budgets.store');
    Route::delete('/planning/budgets/{budget}', [PlanningController::class, 'destroyBudget'])->name('planning.budgets.destroy');
    Route::post('/planning/goals', [PlanningController::class, 'storeGoal'])->name('planning.goals.store');
    Route::put('/planning/goals/{goal}', [PlanningController::class, 'updateGoal'])->name('planning.goals.update');
    Route::delete('/planning/goals/{goal}', [PlanningController::class, 'destroyGoal'])->name('planning.goals.destroy');
    Route::post('/planning/goals/{goal}/funds', [PlanningController::class, 'addFundsGoal'])->name('planning.goals.funds');

    // Reports
    Route::get('/reports/annual', [ReportController::class, 'annual'])->name('reports.annual');

    // Notifications
    Route::post('/notifications/mark-as-read', function () {
        auth()->user()->unreadNotifications->markAsRead();
        return back();
    })->name('notifications.read');
});

require __DIR__.'/auth.php';
