<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ForgotPasswordController;
use App\Http\Controllers\Api\ResetPasswordController;

// Password reset web routes
//Route::get('/forgot-password', [ForgotPasswordController::class, 'showForgotPasswordForm'])
//    ->name('password.request');
    
//Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLinkWeb'])
//    ->name('password.email');
    
//Route::get('/reset-password/{token}', [ResetPasswordController::class, 'showResetForm'])
// ->name('password.reset');
    
//Route::post('/reset-password', [ResetPasswordController::class, 'resetWeb'])
//    ->name('password.update');