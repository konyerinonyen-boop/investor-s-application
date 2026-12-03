<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DocumentController;
use App\Http\Controllers\Api\V1\EquityMarketplaceController;
use App\Http\Controllers\Api\V1\InvestmentAgreementController;
use App\Http\Controllers\Api\V1\InvestmentController;
use App\Http\Controllers\Api\V1\InvestorSettingsController;
use App\Http\Controllers\Api\V1\KycController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\OpportunityController;
use App\Http\Controllers\Api\V1\PortfolioController;
use App\Http\Controllers\Api\V1\RepaymentScheduleController;
use App\Http\Controllers\Api\V1\SumsubWebhookController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\ResendVerificationEmailController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\PaymentController;
use App\Http\Middleware\LogApiActivity;
use Illuminate\Support\Facades\Route;




Route::prefix('v1')
    ->middleware([LogApiActivity::class, 'api.key'])
    ->group(function () {
        Route::post('/register', [AuthController::class, 'register'])
            ->middleware('throttle:10,1');

        Route::post('/auth/google/exchange', [GoogleAuthController::class, 'exchange'])
            ->middleware('throttle:10,1')
            ->withoutMiddleware('api.key');

        Route::post('/auth/google/prepare', [GoogleAuthController::class, 'prepareGoogleRegistration'])
            ->middleware('throttle:10,1');

        Route::get('/email/verify/{id}/{hash}', VerifyEmailController::class)
            ->middleware(['signed', 'throttle:6,1'])
            ->withoutMiddleware('api.key')
            ->name('verification.verify');

        Route::post('/email/verification-notification', ResendVerificationEmailController::class)
            ->middleware(['auth:sanctum', 'throttle:6,1'])
            ->name('verification.send');

        Route::post('/login', [AuthController::class, 'login'])->name('login');

        Route::post('/password/forgot', [AuthController::class, 'forgotPassword'])
            ->middleware('throttle:5,1');
        Route::post('/password/verify-otp', [AuthController::class, 'verifyPasswordResetOtp'])
            ->middleware('throttle:10,1');
        Route::post('/password/reset', [AuthController::class, 'resetPassword'])
            ->middleware('throttle:5,1');

        Route::post('/logout', [AuthController::class, 'logout'])
            ->middleware('auth:sanctum');

        Route::middleware(['auth:sanctum', 'verified'])->group(function () {
            Route::get('/me', [AuthController::class, 'me']);
            Route::get('/opportunities', [OpportunityController::class, 'index']);
            Route::get('/opportunities/{id}', [OpportunityController::class, 'show']);

            Route::get('/kyc', [KycController::class, 'status']);
            Route::post('/kyc/sumsub/token', [KycController::class, 'startSumsub'])
                ->middleware('throttle:10,1');
            Route::get('/kyc/banks', [KycController::class, 'banks'])
                ->middleware('throttle:30,1');
            Route::post('/kyc/bank-account', [KycController::class, 'submitBankAccount'])
                ->middleware('throttle:10,1', 'kyc_verified');

            Route::post('/investments/equity', [InvestmentController::class, 'equity']);
            Route::post('/investments/{equity}/payment', [PaymentController::class, 'initializeInvestmentPayment']);
            Route::post('/payments/{payment}/verify', [PaymentController::class, 'verifyPayment']);
            Route::post('/loans/apply', [InvestmentController::class, 'loan']);
            Route::post('/loans/{loan}/payment', [PaymentController::class, 'fundLoan']);
            Route::get('/portfolio', [PortfolioController::class, 'summary']);

            // Investor notification centre.
            Route::get('/notifications', [NotificationController::class, 'index']);
            Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
            Route::patch('/notifications/{notificationId}/read', [NotificationController::class, 'markAsRead']);
            Route::delete('/notifications/{notificationId}', [NotificationController::class, 'destroy']);

            Route::post('/wallet/deposit', [PaymentController::class, 'depositToWallet'])
                ->middleware('throttle:5,1');

            Route::get('/marketplace/listings', [EquityMarketplaceController::class, 'index']);
            Route::post('/marketplace/listings', [EquityMarketplaceController::class, 'store']);
            Route::delete('/marketplace/listings', [EquityMarketplaceController::class, 'destroy']);
            Route::post('/marketplace/listings/purchase', [EquityMarketplaceController::class, 'purchase']);

            Route::middleware(['auth:sanctum', 'verified', 'throttle:10,1'])
                ->withoutMiddleware('api.key')
                ->group(function () {
                    Route::get(
                        '/investment-agreements/equity-round/{roundId}',
                        [InvestmentAgreementController::class, 'showEquityRound']
                    );
                    Route::post(
                        '/investment-agreements/sign',
                        [InvestmentAgreementController::class, 'sign']
                    );
                });

                                // Investor documents
                Route::get('/documents', [DocumentController::class, 'index']);
                Route::post('/documents', [DocumentController::class, 'store']);
                Route::get('/documents/{documentId}', [DocumentController::class, 'show']);
                Route::get('/documents/{documentId}/download', [DocumentController::class, 'download']);

                // Loan repayment schedules
                Route::get('/repayment-schedules', [RepaymentScheduleController::class, 'index']);
                Route::get('/repayment-schedules/{scheduleId}', [RepaymentScheduleController::class, 'show']);
                Route::get('/loans/{loanId}/repayment-schedules', [RepaymentScheduleController::class, 'loanSchedules']);

                // Investor settings
                Route::get('/settings', [InvestorSettingsController::class, 'show']);
                Route::patch('/profile', [InvestorSettingsController::class, 'updateProfile']);
                Route::post('/profile/avatar', [InvestorSettingsController::class, 'uploadAvatar']);
                Route::delete('/profile/avatar', [InvestorSettingsController::class, 'deleteAvatar']);
                Route::patch('/password/change', [InvestorSettingsController::class, 'changePassword']);
        });

        Route::post('webhook/{provider}', [PaymentController::class, 'webhook'])
            ->withoutMiddleware('api.key');

        Route::post('/webhooks/sumsub', SumsubWebhookController::class)
            ->middleware('throttle:120,1')
            ->withoutMiddleware('api.key');
    });
