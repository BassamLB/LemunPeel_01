<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\Portal;
use App\Http\Controllers\PublicSiteController;
use App\Http\Controllers\Work;
use Illuminate\Support\Facades\Route;

// Public marketing site
Route::get('/', [PublicSiteController::class, 'home'])->name('home');
Route::post('/inquiries', [PublicSiteController::class, 'inquire'])->middleware('throttle:5,1')->name('inquiries.store');
Route::get('/offline', fn () => view('offline'))->name('offline');

Route::middleware(['auth'])->group(function () {
    // Single entry point: send each role to its own dashboard.
    Route::get('dashboard', fn () => redirect()->route(auth()->user()->homeRoute()))->name('dashboard');

    Route::post('feedback', [FeedbackController::class, 'store'])->name('feedback.store');

    // Founder dashboard
    Route::prefix('admin')->name('admin.')->middleware('role:founder')->group(function () {
        Route::get('/', [Admin\OverviewController::class, 'index'])->name('overview');
        Route::get('clients', [Admin\ClientController::class, 'index'])->name('clients.index');
        Route::post('clients', [Admin\ClientController::class, 'store'])->name('clients.store');
        Route::get('clients/{client}', [Admin\ClientController::class, 'show'])->name('clients.show');
        Route::put('clients/{client}', [Admin\ClientController::class, 'update'])->name('clients.update');
        Route::post('clients/{client}/agreements', [Admin\ClientController::class, 'saveAgreement'])->name('clients.agreements.store');
        Route::post('clients/{client}/accounts', [Admin\ClientController::class, 'addAccount'])->name('clients.accounts.store');
        Route::delete('clients/{client}/accounts/{account}', [Admin\ClientController::class, 'removeAccount'])->name('clients.accounts.destroy');
        Route::put('clients/{client}/team', [Admin\ClientController::class, 'syncTeam'])->name('clients.team');
        Route::post('clients/{client}/periods', [Admin\ClientController::class, 'openPeriod'])->name('clients.periods.store');
        Route::put('targets/{target}', [Admin\ClientController::class, 'adjustTarget'])->name('targets.update');
        Route::get('team', [Admin\TeamController::class, 'index'])->name('team.index');
        Route::post('team', [Admin\TeamController::class, 'store'])->name('team.store');
        Route::put('team/{user}', [Admin\TeamController::class, 'update'])->name('team.update');
        Route::get('reviews', [Admin\ReviewController::class, 'index'])->name('reviews.index');
        Route::post('shoots/{shoot}/approve', [Admin\ReviewController::class, 'approveShoot'])->name('shoots.approve');
        Route::post('assets/{asset}/review', [Admin\ReviewController::class, 'reviewAsset'])->name('assets.review');
        Route::get('requests', [Admin\RequestController::class, 'index'])->name('requests.index');
        Route::put('requests/{clientRequest}', [Admin\RequestController::class, 'update'])->name('requests.update');
        Route::get('leads', [Admin\InquiryController::class, 'index'])->name('leads.index');
        Route::put('leads/{inquiry}', [Admin\InquiryController::class, 'update'])->name('leads.update');
        Route::get('activity', [Admin\OverviewController::class, 'activity'])->name('activity');
    });

    // Employee workspace (founder can use it too)
    Route::prefix('work')->name('work.')->middleware('role:founder,employee')->group(function () {
        Route::get('/', [Work\TodayController::class, 'index'])->name('today');
        Route::get('tasks', [Work\TaskController::class, 'index'])->name('tasks.index');
        Route::post('tasks', [Work\TaskController::class, 'store'])->name('tasks.store');
        Route::put('tasks/{task}', [Work\TaskController::class, 'update'])->name('tasks.update');
        Route::get('shoots', [Work\ShootController::class, 'index'])->name('shoots.index');
        Route::post('shoots', [Work\ShootController::class, 'store'])->name('shoots.store');
        Route::get('shoots/{shoot}', [Work\ShootController::class, 'show'])->name('shoots.show');
        Route::put('shoots/{shoot}', [Work\ShootController::class, 'update'])->name('shoots.update');
        Route::get('content', [Work\ContentController::class, 'index'])->name('content.index');
        Route::post('assets', [Work\ContentController::class, 'storeAsset'])->name('assets.store');
        Route::put('assets/{asset}', [Work\ContentController::class, 'updateAsset'])->name('assets.update');
        Route::post('publications', [Work\ContentController::class, 'storePublication'])->name('publications.store');
        Route::put('publications/{publication}', [Work\ContentController::class, 'updatePublication'])->name('publications.update');
    });

    // Client portal
    Route::prefix('portal')->name('portal.')->middleware('role:client')->group(function () {
        Route::get('/', [Portal\OverviewController::class, 'index'])->name('overview');
        Route::get('shoots/{shoot:reference}', [Portal\OverviewController::class, 'shoot'])->name('shoots.show');
        Route::get('approvals', [Portal\ApprovalController::class, 'index'])->name('approvals.index');
        Route::post('approvals/{asset}', [Portal\ApprovalController::class, 'decide'])->name('approvals.decide');
        Route::get('requests', [Portal\RequestController::class, 'index'])->name('requests.index');
        Route::post('requests', [Portal\RequestController::class, 'store'])->name('requests.store');
        Route::get('reports/{period}', [Portal\OverviewController::class, 'report'])->name('reports.show');
    });
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
