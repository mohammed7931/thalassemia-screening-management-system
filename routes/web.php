<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\StaffController;
use App\Http\Controllers\Api\ScreeningRequestController;
use App\Http\Controllers\Api\RegistrationController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\LaboratoryController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Middleware\WebWorkflowResponse;

Route::redirect('/', '/dashboard');
Route::get('/session/status', [AuthController::class, 'status'])->name('session.status');
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');
});
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::middleware('role:registration,finance,laboratory,management')->group(function () {
        Route::get('/dashboard', [StaffController::class, 'dashboard'])->name('dashboard');
        Route::get('/staff/requests/{id}', [StaffController::class, 'show'])->whereNumber('id')->name('staff.requests.show');
    });
    Route::middleware('role:registration')->group(function () {
        Route::view('/registration/patients', 'registration.patients')->name('registration.patients');
        Route::get('/registration/requests', [StaffController::class, 'queue'])->name('registration.requests');
        Route::get('/registration/paid', [StaffController::class, 'queue'])->name('registration.paid');
        Route::get('/registration/requests/{id}/print', [StaffController::class, 'printRequest'])->whereNumber('id')->name('registration.print');
        Route::middleware(WebWorkflowResponse::class)->group(function () {
            Route::post('/staff/requests', [ScreeningRequestController::class, 'store'])->name('staff.request.create');
            Route::post('/staff/requests/{id}/approve', [RegistrationController::class, 'approve'])->whereNumber('id')->name('staff.request.approve');
            Route::post('/staff/requests/{id}/hold', [RegistrationController::class, 'hold'])->whereNumber('id')->name('staff.request.hold');
            Route::post('/staff/requests/{id}/resume', [RegistrationController::class, 'resume'])->whereNumber('id')->name('staff.request.resume');
        });
    });
    Route::middleware('role:finance')->group(function () {
        Route::get('/finance/pending', [StaffController::class, 'queue'])->name('finance.pending');
        Route::get('/finance/history', [StaffController::class, 'queue'])->name('finance.history');
        Route::post('/staff/requests/{id}/confirm-payment', [PaymentController::class, 'confirmPayment'])->middleware(WebWorkflowResponse::class)->whereNumber('id')->name('staff.payment.confirm');
        Route::post('/staff/requests/{id}/exempt-fee', [PaymentController::class, 'exemptFee'])->middleware(WebWorkflowResponse::class)->whereNumber('id')->name('staff.payment.exempt');
    });
    Route::middleware('role:laboratory')->group(function () {
        Route::get('/laboratory/incoming', [StaffController::class, 'queue'])->name('laboratory.incoming');
        Route::get('/laboratory/work', [StaffController::class, 'queue'])->name('laboratory.work');
        Route::get('/laboratory/ready', [StaffController::class, 'queue'])->name('laboratory.ready');
        Route::get('/laboratory/completed', [StaffController::class, 'queue'])->name('laboratory.completed');
        Route::get('/laboratory/requests/{id}/report', [StaffController::class, 'printReport'])->whereNumber('id')->name('laboratory.print');
        Route::middleware(WebWorkflowResponse::class)->group(function () {
            Route::post('/staff/requests/{id}/accept', [LaboratoryController::class, 'accept'])->whereNumber('id')->name('staff.lab.accept');
            Route::post('/staff/requests/{id}/sample', [LaboratoryController::class, 'collectSample'])->whereNumber('id')->name('staff.lab.sample');
            Route::post('/staff/requests/{id}/results', [LaboratoryController::class, 'saveResults'])->whereNumber('id')->name('staff.lab.results');
            Route::post('/staff/requests/{id}/finalize', [LaboratoryController::class, 'finalizeResults'])->whereNumber('id')->name('staff.lab.finalize');
            Route::post('/staff/requests/{id}/issue', [ReportController::class, 'issueReport'])->whereNumber('id')->name('staff.lab.issue');
        });
    });
    Route::middleware('role:management')->group(function () {
        Route::get('/management/overview', [StaffController::class, 'overview'])->name('management.overview');
        Route::get('/management/requests', [StaffController::class, 'queue'])->name('management.requests');
        Route::get('/management/audit', [StaffController::class, 'audit'])->name('management.audit');
    });
});
