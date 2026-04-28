<?php

use App\Http\Controllers\Api\Auth\EmailVerificationController;
use App\Http\Controllers\Api\Auth\LoginController;
use App\Http\Controllers\Api\Auth\PasswordResetController;
use App\Http\Controllers\Api\Auth\ProfileController;
use App\Http\Controllers\Api\Auth\RegisterController;
use App\Http\Controllers\Api\Admin\MetricsController as AdminMetricsController;
use App\Http\Controllers\Api\Admin\RefundController as AdminRefundController;
use App\Http\Controllers\Api\Admin\UserController as AdminUserController;
use App\Http\Controllers\Api\CouponController;
use App\Http\Controllers\Api\CourseController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\PaymentMethodController;
use App\Http\Controllers\Api\PlanController;
use App\Http\Controllers\Api\StripeWebhookController;
use App\Http\Controllers\Api\SubscriptionController;
use App\Http\Controllers\Api\UsageController;
use Illuminate\Support\Facades\Route;

Route::post('stripe/webhook', [StripeWebhookController::class, 'handleWebhook'])->name('stripe.webhook');

Route::get('plans', [PlanController::class, 'index'])->name('plans.index');
Route::get('plans/{plan:slug}', [PlanController::class, 'show'])->name('plans.show');

Route::prefix('auth')->group(function () {
    Route::post('register', [RegisterController::class, 'store'])->name('auth.register');
    Route::post('login', [LoginController::class, 'store'])->name('auth.login');
    Route::post('password/forgot', [PasswordResetController::class, 'sendLink'])->name('auth.password.forgot');
    Route::post('password/reset', [PasswordResetController::class, 'reset'])->name('auth.password.reset');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [LoginController::class, 'destroy'])->name('auth.logout');
        Route::post('refresh', [LoginController::class, 'refresh'])->name('auth.refresh');
        Route::post('email/resend', [EmailVerificationController::class, 'resend'])->name('auth.email.resend');
    });

    Route::get('email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['auth:sanctum', 'signed', 'throttle:6,1'])
        ->name('verification.verify');
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('me', [ProfileController::class, 'show'])->name('me.show');
    Route::patch('me', [ProfileController::class, 'update'])->name('me.update');
    Route::delete('me', [ProfileController::class, 'destroy'])->name('me.destroy');

    Route::get('subscription', [SubscriptionController::class, 'show'])->name('subscription.show');
    Route::post('subscription', [SubscriptionController::class, 'store'])->name('subscription.store');
    Route::patch('subscription', [SubscriptionController::class, 'update'])->name('subscription.update');
    Route::delete('subscription', [SubscriptionController::class, 'cancel'])->name('subscription.cancel');
    Route::post('subscription/resume', [SubscriptionController::class, 'resume'])->name('subscription.resume');
    Route::post('subscription/coupon', [CouponController::class, 'apply'])->name('subscription.coupon.apply');

    Route::get('payment-methods', [PaymentMethodController::class, 'index'])->name('payment-methods.index');
    Route::post('payment-methods/setup-intent', [PaymentMethodController::class, 'setupIntent'])->name('payment-methods.setup-intent');
    Route::post('payment-methods', [PaymentMethodController::class, 'store'])->name('payment-methods.store');
    Route::delete('payment-methods/{id}', [PaymentMethodController::class, 'destroy'])->name('payment-methods.destroy');

    Route::get('usage', [UsageController::class, 'index'])->name('usage.index');

    Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::get('invoices/{invoice}/download', [InvoiceController::class, 'download'])->name('invoices.download');

    // Metered surface — these endpoints count against the user's plan and apply per-plan rate limits.
    Route::middleware(['plan.rate', 'plan.limit:api_call', 'usage.track'])->group(function () {
        Route::get('courses', [CourseController::class, 'index'])->name('courses.index');
        Route::post('courses/{id}/summarize', [CourseController::class, 'summarize'])->name('courses.summarize');
    });

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('users', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('users/{user}', [AdminUserController::class, 'show'])->name('users.show');
        Route::get('metrics', [AdminMetricsController::class, 'show'])->name('metrics.show');
        Route::post('refunds', [AdminRefundController::class, 'store'])->name('refunds.store');
    });
});
