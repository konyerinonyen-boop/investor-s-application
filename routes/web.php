<?php

use App\Http\Controllers\Admin\PrintSignedAgreementController;
use App\Http\Controllers\Auth\GoogleAuthController;
use Illuminate\Support\Facades\Route;
use Illuminate\support\Facades\Request;

Route::get('/email/verify', function (Request $request) {
    if (! $request->user()) {
        return redirect('https://investors.fadawebs.com/login');
    }

    return redirect('https://investors.fadawebs.com/email/verify');
})->middleware('auth')->name('verification.notice');


Route::view('/kyc', 'kyc.index')->name('kyc.page');

// Browser-based OAuth initiation and callback.
// These routes use Laravel's web session for Socialite state validation.
Route::get('/auth/google/redirect/{transaction}', [
    GoogleAuthController::class,
    'redirectToGoogle',
])->middleware('throttle:10,1')->name('google.redirect');

Route::get('/auth/google/callback', [
    GoogleAuthController::class,
    'handleGoogleCallback',
])->middleware('throttle:20,1')->name('google.callback');


if (app()->environment('local')) {
    Route::get(
        '/investment-agreement-test/{roundId}',
        function (int $roundId) {
            return view(
                'investment-agreements.test',
                ['roundId' => $roundId]
            );
        }
    )->name('investment-agreement.test');
}

Route::get(
    '/admin/signed-agreements/{signature}/print',
    PrintSignedAgreementController::class
)
    ->middleware('auth')
    ->name('admin.signed-agreements.print');
