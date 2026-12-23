<?php

use App\Http\Controllers\Admin\BarbershopSettingController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\HistoryController;
use App\Http\Controllers\Admin\PasswordController;
use App\Http\Controllers\Admin\QueueManagementController;
use App\Http\Controllers\Admin\QueueMonitorController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Customer\QueueRegistrationController;
use App\Http\Controllers\Customer\QueueTrackingController;
use App\Models\BarbershopSetting;
use App\Services\QueueService;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function (QueueService $queueService) {
    $setting = BarbershopSetting::current();
    $stats = $queueService->getDailyStatistics();

    return Inertia::render('Home', [
        'barbershop' => $setting ? [
            'shop_name' => $setting->shop_name,
            'address' => $setting->address,
            'opening_time' => substr((string) $setting->opening_time, 0, 5),
            'closing_time' => substr((string) $setting->closing_time, 0, 5),
            'is_open' => $setting->isAcceptingQueues(),
        ] : null,
        'statistics' => [
            'waiting' => $stats['waiting'],
            'currently_serving_number' => $stats['current_serving']?->queue_number,
        ],
    ]);
})->name('home');

/*
|--------------------------------------------------------------------------
| Admin Authentication Routes
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Customer Queue Routes (No Account Required, Protected by QR / UUID Tokens)
|--------------------------------------------------------------------------
*/
Route::get('/register/{qrToken}', [QueueRegistrationController::class, 'create'])
    ->name('customer.register');

Route::post('/register/{qrToken}', [QueueRegistrationController::class, 'store'])
    ->middleware('throttle:queue-registration')
    ->name('customer.register.store');

Route::prefix('queue/{accessToken}')
    ->whereUuid('accessToken')
    ->name('customer.queue.')
    ->group(function (): void {
        Route::get('/', [QueueTrackingController::class, 'show'])->name('show');
        Route::get('/success', [QueueTrackingController::class, 'success'])->name('success');
        Route::get('/status', [QueueTrackingController::class, 'status'])
            ->middleware('throttle:queue-polling')
            ->name('status');
        Route::get('/history', [QueueTrackingController::class, 'history'])->name('history');
    });

/*
|--------------------------------------------------------------------------
| Admin Dashboard & Management Routes
|--------------------------------------------------------------------------
*/
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'admin'])
    ->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/monitor', [QueueMonitorController::class, 'index'])->name('monitor');
        Route::get('/monitor/data', [QueueMonitorController::class, 'data'])->name('monitor.data');

        Route::get('/queues', [QueueManagementController::class, 'index'])->name('queues.index');
        Route::post('/queues/call-next', [QueueManagementController::class, 'callNext'])->name('queues.call-next');
        Route::patch('/queues/{queue}/status', [QueueManagementController::class, 'updateStatus'])->name('queues.update-status');
        Route::post('/queues/{queue}/call', [QueueManagementController::class, 'call'])->name('queues.call');
        Route::post('/queues/{queue}/recall', [QueueManagementController::class, 'recall'])->name('queues.recall');
        Route::post('/queues/{queue}/serve', [QueueManagementController::class, 'serve'])->name('queues.serve');
        Route::post('/queues/{queue}/complete', [QueueManagementController::class, 'complete'])->name('queues.complete');
        Route::post('/queues/{queue}/skip', [QueueManagementController::class, 'skip'])->name('queues.skip');
        Route::post('/queues/{queue}/cancel', [QueueManagementController::class, 'cancel'])->name('queues.cancel');

        Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');

        Route::get('/history', [HistoryController::class, 'index'])->name('history.index');

        Route::get('/settings', [BarbershopSettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [BarbershopSettingController::class, 'update'])->name('settings.update');
        Route::put('/password', [PasswordController::class, 'update'])->name('password.update');

        Route::get('/qrcode', [BarbershopSettingController::class, 'qrCode'])->name('qrcode.show');
        Route::get('/qrcode/download', [BarbershopSettingController::class, 'downloadQr'])->name('qrcode.download');
        Route::post('/qrcode/regenerate', [BarbershopSettingController::class, 'regenerateQr'])->name('qrcode.regenerate');
    });
