<?php

use App\Http\Controllers\CharityAdminController;
use App\Http\Controllers\CharityEventController;
use App\Http\Controllers\CharityEventCostController;
use App\Http\Controllers\CharityExportController;
use App\Http\Controllers\CharityMagicLoginController;
use App\Http\Controllers\CharityMemberController;
use App\Http\Controllers\CharityRequestController;
use App\Http\Controllers\CharitySettingsController;
use Illuminate\Support\Facades\Route;

Route::prefix('lief-en-leed')->name('charity.')->controller(CharityMagicLoginController::class)->group(function () {
    Route::get('login', 'show')->name('login');
    Route::post('login', 'sendLink')->middleware('throttle:4,1,charity-send:')->name('magic.send');
    Route::get('magic-login', 'confirm')->middleware(['throttle:10,1,charity-preview:', 'signed'])->name('magic.verify');
    Route::post('magic-login', 'verify')->middleware(['throttle:10,1,charity-verify:', 'signed']);
    Route::post('logout', 'logout')->name('logout');

    Route::middleware('charity.admin')->group(function () {
        Route::view('uitleg', 'charity.guide')->name('guide');
        Route::get('instellingen', [CharitySettingsController::class, 'edit'])->name('settings');
        Route::put('instellingen/deelnemerslink', [CharitySettingsController::class, 'update'])
            ->name('settings.participant-link.update');
    });

    Route::get('gelegenheden/bedragen', [CharityEventCostController::class, 'index'])
        ->middleware('charity.super')
        ->name('event-costs.index');

    Route::post('gelegenheden/bedragen', [CharityEventCostController::class, 'store'])
        ->middleware('charity.super')
        ->name('event-costs.store');

    Route::middleware('charity.super')->group(function () {
        Route::post('gelegenheden', [CharityEventController::class, 'store'])->name('events.store');
        Route::patch('gelegenheden/{charityEvent}', [CharityEventController::class, 'update'])->name('events.update');
        Route::patch('gelegenheden/bedragen/{charityEventCost}/afsluiten', [CharityEventCostController::class, 'close'])->name('event-costs.close');

        Route::get('leden', [CharityMemberController::class, 'index'])->name('members.index');
        Route::post('leden', [CharityMemberController::class, 'store'])->name('members.store');
        Route::post('leden/importeren', [CharityMemberController::class, 'import'])->name('members.import');
        Route::get('leden/exporteren', [CharityExportController::class, 'members'])->name('members.export');
        Route::get('leden/{charityMember}/bewerken', [CharityMemberController::class, 'edit'])->withTrashed()->name('members.edit');
        Route::patch('leden/{charityMember}', [CharityMemberController::class, 'update'])->withTrashed()->name('members.update');
        Route::delete('leden/{charityMember}', [CharityMemberController::class, 'archive'])->name('members.archive');
        Route::patch('leden/{charityMember}/herstellen', [CharityMemberController::class, 'restore'])->withTrashed()->name('members.restore');

        Route::get('beheerders', [CharityAdminController::class, 'index'])->name('admins.index');
        Route::post('beheerders', [CharityAdminController::class, 'store'])->name('admins.store');
        Route::delete('beheerders/{charityAdmin}', [CharityAdminController::class, 'destroy'])->name('admins.destroy');
        Route::get('aanvragen/betaaloverzicht/rapport', [CharityExportController::class, 'payments'])->name('requests.payment-report');
    });

    Route::get('aanvragen', [CharityRequestController::class, 'create'])
        ->middleware('charity.session')
        ->name('requests.create');

    Route::post('aanvragen', [CharityRequestController::class, 'store'])
        ->middleware('charity.session')
        ->name('requests.store');

    Route::middleware('charity.admin')->group(function () {
        Route::get('aanvragen/beheer', [CharityRequestController::class, 'index'])
            ->name('requests.review');

        Route::patch('aanvragen/{charityRequest}/beoordeling', [CharityRequestController::class, 'update'])
            ->name('requests.review.update');
    });

    Route::get('aanvragen/betaaloverzicht', [CharityRequestController::class, 'paymentOverview'])
        ->middleware('charity.super')
        ->name('requests.payment-overview');

    Route::post('aanvragen/betaaloverzicht/gegevens', [CharityRequestController::class, 'storePaymentDebtorDetails'])
        ->middleware('charity.super')
        ->name('requests.payment-details');

    Route::post('aanvragen/betaaloverzicht/export', [CharityRequestController::class, 'exportPaymentBatch'])
        ->middleware('charity.super')
        ->name('requests.payment-export');

    Route::get('aanvragen/betaaloverzicht/batches/{charityPaymentBatch}/download', [CharityRequestController::class, 'downloadPaymentBatch'])
        ->middleware('charity.super')
        ->name('requests.payment-batches.download');

    Route::post('aanvragen/betaaloverzicht/batches/{charityPaymentBatch}/betaald', [CharityRequestController::class, 'confirmPaymentBatch'])
        ->middleware('charity.super')
        ->name('requests.payment-batches.confirm');
});
