<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DeviceController;
use App\Http\Controllers\Api\FingerprintTemplateController;
use App\Http\Controllers\Api\RawLogController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\CourseSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Api\ReportController;

Route::get('/test-route-working', function() {
    return response()->json([
        'message' => 'API routes are working!',
        'timestamp' => now()
    ]);
});
/*
|---------------------------------------------------------------------------
| Public Routes
|---------------------------------------------------------------------------
*/
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::get('/attendance/status/{matric_number}', [AttendanceController::class, 'publicLookup']);
Route::get('/dashboard/stats', [DashboardController::class, 'stats']);

/*
|---------------------------------------------------------------------------
| Protected Routes (JWT - Use 'auth:api' with JWT guard)
|---------------------------------------------------------------------------
*/
Route::middleware('auth:api')->group(function () {

    // Auth
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/refresh', [AuthController::class, 'refresh']);

    // Dashboard
    Route::get('/dashboard/stats', [DashboardController::class, 'stats']);

    // API Resources
    Route::apiResource('devices', DeviceController::class);
    Route::apiResource('settings', SettingController::class);
    Route::apiResource('sessions', CourseSessionController::class);

    // Attendance endpoints
    Route::get('/attendance', [AttendanceController::class, 'index']);
    Route::get('/attendance/statistics', [AttendanceController::class, 'statistics']);
    Route::post('/attendance/bulk', [AttendanceController::class, 'bulkUpdate']);
    Route::post('/attendance', [AttendanceController::class, 'store']);
    Route::get('/attendance/{attendance}', [AttendanceController::class, 'show']);
    Route::put('/attendance/{attendance}', [AttendanceController::class, 'update']);
    Route::delete('/attendance/{attendance}', [AttendanceController::class, 'destroy']);

    // ATTENDANCE PROCESSING ROUTES - FIXED
    Route::post('/attendance/process-logs', [RawLogController::class, 'processLogs']);
    Route::get('/attendance/debug-status', [RawLogController::class, 'debugAttendanceStatus']);
    Route::post('/sessions/create-flexible', [RawLogController::class, 'createFlexibleSession']);
    
    // ADD THE MISSING ROUTES HERE:
    Route::post('/attendance/process-from-logs', [RawLogController::class, 'processAttendanceFromLogs']);
    Route::get('/attendance/processing-stats', [RawLogController::class, 'getProcessingStats']);

    // Enrollments
    Route::prefix('enrollments')->group(function () {
        Route::get('/by-device/{device_serial}', [FingerprintTemplateController::class, 'getByDeviceSerial']);
        Route::post('/store', [FingerprintTemplateController::class, 'store']);
        Route::get('/', [FingerprintTemplateController::class, 'index']);
        Route::get('/{id}', [FingerprintTemplateController::class, 'show']);
        Route::get('/{id}/template-data', [FingerprintTemplateController::class, 'getTemplateData']);
        Route::put('/{id}', [FingerprintTemplateController::class, 'update']);
        Route::delete('/{id}', [FingerprintTemplateController::class, 'destroy']);
    });

    // Reports routes
    Route::prefix('reports')->group(function () {
        Route::post('/qualification', [ReportController::class, 'generateQualificationReport']);
        Route::get('/qualification-status', [ReportController::class, 'getQualificationStatus']);
        Route::post('/bulk-qualification', [ReportController::class, 'bulkGenerateReports']);
        Route::post('/class', [ReportController::class, 'generateClassReport']);
        Route::get('/class-summary', [ReportController::class, 'getClassSummary']);
    });

    // Raw logs - KEEP ONLY ONE SET OF THESE ROUTES
    Route::get('/logs/raw', [RawLogController::class, 'getAllLogs']);
    Route::post('/logs/raw', [RawLogController::class, 'store']);
    Route::post('/logs/bulk', [RawLogController::class, 'bulkStore']);
    Route::post('/logs/upload', [RawLogController::class, 'upload']);
    Route::delete('/logs/raw/{logId}', [RawLogController::class, 'destroy']);
    Route::post('/logs/process-attendance', [RawLogController::class, 'processAttendanceFromLogs']);

    // Additional logs route (alias)
    Route::get('/logs/all', [RawLogController::class, 'getAllLogs']);

    // Courses endpoint for dropdown
    Route::get('/sessions/courses', [CourseSessionController::class, 'getCourses']);
});