<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use App\Models\User;
use App\Notifications\PasswordResetOtpNotification;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class ForgotPasswordController extends Controller
{
    public function sendResetOtp(Request $request)
    {
        // Rate limiting to prevent abuse
        $throttleKey = 'password-reset:' . $request->ip();
        
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            
            return response()->json([
                'message' => 'Too many attempts. Please try again in ' . $seconds . ' seconds.'
            ], 429);
        }
        
        RateLimiter::hit($throttleKey, 300); // 5 minutes cooldown

        // Validate request
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Invalid email address',
                'errors' => $validator->errors()
            ], 422);
        }

        // Check if user exists (but don't reveal if they don't for security)
        $user = User::where('email', $request->email)->first();
        
        if (!$user) {
            // For security, don't reveal if email exists or not
            Log::info('Password reset attempt for non-existent email', [
                'email' => $request->email,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent()
            ]);
            
            // Return generic success message for security
            return response()->json([
                'message' => 'If this email exists in our system, an OTP has been sent.'
            ], 200);
        }

        // Allow password reset only for customers
        if ($user->role !== 'customer') {
            Log::warning('Password reset attempt for non-customer account', [
                'email' => $request->email,
                'role' => $user->role,
                'ip' => $request->ip()
            ]);
            
            return response()->json([
                'message' => 'Password reset is not allowed for this account. Please contact the administrator.'
            ], 403);
        }

        try {
            // Generate a 6-digit OTP - more reliable method
            $otp = mt_rand(100000, 999999); // This will always be 6 digits
            $otpExpiresAt = now()->addMinutes(10); // OTP valid for 10 minutes
            
            // Store OTP in database (hashed for security)
            DB::table('password_reset_otps')->updateOrInsert(
                ['email' => $request->email],
                [
                    'email' => $request->email,
                    'otp' => Hash::make($otp),
                    'created_at' => now(),
                    'expires_at' => $otpExpiresAt
                ]
            );

            // Send OTP via email
            $user->notify(new PasswordResetOtpNotification($otp));

            Log::info('Password reset OTP sent successfully', [
                'email' => $request->email,
                'user_id' => $user->id,
                'ip' => $request->ip(),
                'otp_generated' => $otp // Log the actual OTP for debugging
            ]);

            return response()->json([
                'message' => 'If this email exists in our system, an OTP has been sent.'
            ], 200);

        } catch (\Exception $e) {
            Log::error('Failed to send password reset OTP', [
                'email' => $request->email,
                'error' => $e->getMessage(),
                'ip' => $request->ip()
            ]);

            return response()->json([
                'message' => 'Failed to send OTP. Please try again later.'
            ], 500);
        }
    }

    public function verifyOtp(Request $request)
    {
        Log::info('OTP verification attempt', [
            'email' => $request->email,
            'otp_received' => $request->otp,
            'ip' => $request->ip()
        ]);

        $validator = Validator::make($request->all(), [
            'email' => 'required|email|max:255',
            'otp' => 'required|string|size:6', // Changed from digits:6 to string|size:6
        ]);

        if ($validator->fails()) {
            Log::error('OTP validation failed', [
                'errors' => $validator->errors()->toArray(),
                'input' => $request->all()
            ]);
            
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // Get the OTP record
        $otpRecord = DB::table('password_reset_otps')
            ->where('email', $request->email)
            ->first();

        Log::info('OTP record found', [
            'record_exists' => !!$otpRecord,
            'expires_at' => $otpRecord ? $otpRecord->expires_at : null,
            'is_expired' => $otpRecord ? now()->gt($otpRecord->expires_at) : null
        ]);

        if (!$otpRecord || now()->gt($otpRecord->expires_at)) {
            Log::warning('OTP expired or not found');
            return response()->json([
                'message' => 'OTP has expired or does not exist'
            ], 400);
        }

        // Case-insensitive OTP verification
        $inputOtp = strtoupper($request->otp); // Convert to uppercase for consistency
        $isValid = Hash::check($inputOtp, $otpRecord->otp) || 
                   Hash::check(strtolower($request->otp), $otpRecord->otp);
        
        Log::info('OTP verification result', [
            'input_otp' => $request->otp,
            'input_otp_upper' => $inputOtp,
            'stored_hash' => $otpRecord->otp,
            'is_valid' => $isValid
        ]);

        if (!$isValid) {
            Log::warning('Invalid OTP provided');
            return response()->json([
                'message' => 'Invalid OTP'
            ], 400);
        }

        // OTP is valid, generate a reset token for the actual password reset
        $resetToken = Str::random(60);
        
        // Store the reset token (you can use Laravel's built-in password reset tokens)
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $request->email],
            [
                'email' => $request->email,
                'token' => Hash::make($resetToken),
                'created_at' => now()
            ]
        );

        // Delete the OTP after successful verification
        DB::table('password_reset_otps')
            ->where('email', $request->email)
            ->delete();

        Log::info('OTP verified successfully', [
            'email' => $request->email,
            'reset_token_generated' => true
        ]);

        return response()->json([
            'message' => 'OTP verified successfully',
            'reset_token' => $resetToken
        ], 200);
    }
}