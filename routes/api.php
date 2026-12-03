<?php

use Illuminate\Http\Request;
use App\Support\StaffRole;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PatientController;
use App\Http\Controllers\Api\ScreeningRequestController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\RegistrationController;
use App\Http\Controllers\Api\LaboratoryController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\ManagementController;
use App\Http\Controllers\Api\AuditLogController;

// ==========================================
// Public Routes
// ==========================================

Route::get('/test', function () {
    return response()->json([
        'status' => 'success',
        'message' => 'Thalassemia API is working'
    ]);
});

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1');

// ==========================================
// Protected Routes
// ==========================================

Route::middleware('auth:sanctum')->group(function () {

    // Authentication Routes

    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::post('/logout', [AuthController::class, 'logout']);

    // ======================================
    // Registration Routes
    // ======================================

    Route::middleware('role:'.StaffRole::REGISTRATION)->group(function () {

        Route::post('/patients', [PatientController::class, 'store']);

        Route::get('/patients/{national_id}',
            [PatientController::class, 'search'])
            ->where('national_id', '[0-9]{9}');

        Route::post('/requests', [ScreeningRequestController::class, 'store']);

        Route::get('/patients/{patient_id}/requests', [ScreeningRequestController::class, 'patientRequests'])->whereNumber('patient_id');

        Route::get('/registration/paid-requests', [RegistrationController::class, 'paidRequests']);

        Route::post('/requests/{id}/approve', [RegistrationController::class, 'approve'])->whereNumber('id');

        Route::post('/requests/{id}/hold', [RegistrationController::class, 'hold'])->whereNumber('id');

        Route::post('/requests/{id}/resume', [RegistrationController::class, 'resume'])->whereNumber('id');
    });

    // ======================================
    // Finance Routes
    // ======================================

    Route::middleware('role:'.StaffRole::FINANCE)->group(function () {

        Route::post('/requests/{id}/confirm-payment', [PaymentController::class, 'confirmPayment'])->whereNumber('id');

        Route::get('/finance/pending-payments', [PaymentController::class, 'pendingPayments']);
    });

    // ======================================
    // Laboratory Routes
    // ======================================

    Route::middleware('role:'.StaffRole::LABORATORY)->group(function () {

        Route::get('/laboratory/incoming-requests', [LaboratoryController::class, 'incomingRequests']);

        Route::post('/requests/{id}/accept', [LaboratoryController::class, 'accept'])->whereNumber('id');

        Route::get('/laboratory/accepted-requests', [LaboratoryController::class, 'acceptedRequests']);

        Route::post('/requests/{id}/collect-sample', [LaboratoryController::class, 'collectSample'])->whereNumber('id');

        Route::post('/requests/{id}/results', [LaboratoryController::class, 'saveResults'])->whereNumber('id');

        Route::post('/requests/{id}/finalize-results', [LaboratoryController::class, 'finalizeResults'])->whereNumber('id');

        // Report Routes

        Route::get('/laboratory/ready-reports', [ReportController::class, 'readyReports']);

        Route::post('/requests/{id}/issue-report', [ReportController::class, 'issueReport'])->whereNumber('id');

        Route::get('/requests/{id}/report', [ReportController::class, 'showReport'])->whereNumber('id');
    });

    // ======================================
    // Management Routes
    // ======================================

    Route::middleware('role:'.StaffRole::MANAGEMENT)->group(function () {

        Route::get('/management/dashboard', [ManagementController::class, 'dashboard']);

        Route::get('/management/requests', [ManagementController::class, 'allRequests']);

        Route::get('/management/audit-logs', [AuditLogController::class, 'index']);
    });

    // ======================================
    // Shared Routes
    // ======================================

    Route::middleware(
        'role:'.implode(',', StaffRole::ALL)
    )->group(function () {

        Route::get('/requests/{id}', [ScreeningRequestController::class, 'show'])->whereNumber('id');
    });

});
