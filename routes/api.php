<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\ForgotPasswordController;
use App\Http\Controllers\API\ResetPasswordController;
use App\Http\Controllers\API\SuperAdminController;
use App\Http\Controllers\TodoController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\API\ProjectController;
use App\Http\Controllers\API\QuotationController;

// ================= PUBLIC ROUTES =================

// Registration & Login
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Google Auth
Route::get('/auth/google', [AuthController::class, 'redirectToGoogle']);
Route::match(['get', 'post'], '/auth/google/callback', [AuthController::class, 'handleGoogleCallback']);

// Password reset routes (API)
Route::post('/password/otp-request', [ForgotPasswordController::class, 'sendResetOtp']);
Route::post('/password/verify-otp', [ForgotPasswordController::class, 'verifyOtp']);
Route::post('/password/reset', [ResetPasswordController::class, 'reset']);
Route::post('/validate-reset-token', [ResetPasswordController::class, 'validateResetToken']);


// ================= SUPER ADMIN ROUTES =================
Route::prefix('super')->middleware(['auth:sanctum', 'role:super_admin'])->group(function () {
    Route::get('/staff-users', [SuperAdminController::class, 'getStaffUsers']);
    Route::post('/register', [SuperAdminController::class, 'registerUser']);
    Route::post('/reset-password/{id}', [SuperAdminController::class, 'resetPassword']);
    Route::delete('/delete-user/{id}', [SuperAdminController::class, 'deleteUser']);
});


// ================= PROTECTED ROUTES =================
Route::middleware('auth:sanctum')->group(function () {

    // Auth
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // To-do
    Route::get('/todos', [TodoController::class, 'index']);
    Route::post('/todos', [TodoController::class, 'store']);

    // Attendance (Employee/Admin)
    Route::middleware(['role:employee,admin'])->group(function () {
        Route::post('/attendance', [AttendanceController::class, 'store']);
        Route::get('/attendance/my-attendance', [AttendanceController::class, 'myAttendance']);
    });

    // Admin-only Attendance
    Route::prefix('admin')->middleware(['role:admin'])->group(function () {
        // Specific
        Route::get('/attendance-summary', [AttendanceController::class, 'employeeSummary']);
        Route::get('/attendance-stats', [AttendanceController::class, 'stats']);
        
        // General
        Route::get('/attendance', [AttendanceController::class, 'index']);
        Route::get('/attendance/{id}', [AttendanceController::class, 'show']);
        Route::put('/attendance/{id}/approve', [AttendanceController::class, 'updateStatus']);
        Route::put('/attendance/{id}/reject', [AttendanceController::class, 'updateStatus']);

        // 🔹 Admin Project Routes - MOVED ALL ADMIN PROJECT ROUTES HERE
        Route::get('/assignment-resources', [ProjectController::class, 'getAssignmentResources']);
        Route::get('/customer-employee-assignments', [ProjectController::class, 'getCustomerEmployeeAssignments']);
        Route::post('/projects', [ProjectController::class, 'store']);
        Route::post('/projects/assign', [ProjectController::class, 'assignProject']);
        Route::get('/projects/all', [ProjectController::class, 'adminIndex']);
        Route::get('/projects/reports', [ProjectController::class, 'getProjectReports']);
    });

    // Projects
    Route::prefix('projects')->group(function () {
        // Employee
        Route::middleware(['role:employee'])->group(function () {
            Route::get('/my-projects', [ProjectController::class, 'myProjects']);
            Route::put('/{project}/stages/{stage}', [ProjectController::class, 'updateStage']);
        });

        // Customer
        Route::middleware(['role:customer'])->group(function () {
            Route::get('/', [ProjectController::class, 'index']);
            Route::get('/{project}', [ProjectController::class, 'show']);
            Route::get('/{project}/updates', [ProjectController::class, 'getProjectUpdates']);
        });

        // Common
        Route::get('/{project}', [ProjectController::class, 'show']);
    });

    // Quotations
    Route::prefix('quotations')->group(function () {
        // Admin + Employee
        Route::middleware(['role:admin,employee'])->group(function () {
            Route::post('/generate', [QuotationController::class, 'generate']);
        });

        // Admin
        Route::middleware(['role:admin'])->group(function () {
            Route::get('/', [QuotationController::class, 'index']);
            Route::get('/{id}', [QuotationController::class, 'show']);
            Route::delete('/{id}', [QuotationController::class, 'destroy']);
        });

        // Employee
        Route::middleware(['role:employee'])->group(function () {
            Route::get('/my-quotations', [QuotationController::class, 'myQuotations']);
        });
    });
});