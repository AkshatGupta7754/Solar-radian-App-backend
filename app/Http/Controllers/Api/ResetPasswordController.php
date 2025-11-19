<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Auth\Events\PasswordReset;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ResetPasswordController extends Controller
{
    public function reset(Request $request)
    {
        // Rate limiting for password reset attempts
        $resetKey = 'password-reset-attempt:' . $request->ip();
        
        if (RateLimiter::tooManyAttempts($resetKey, 5)) {
            $seconds = RateLimiter::availableIn($resetKey);
            
            return response()->json([
                'message' => 'Too many reset attempts. Please try again in ' . $seconds . ' seconds.'
            ], 429);
        }
        
        RateLimiter::hit($resetKey, 300); // 5 minutes cooldown

        // Validate request
        $validator = Validator::make($request->all(), [
            'reset_token' => 'required',
            'email' => 'required|email|max:255',
            'password' => 'required|confirmed|min:8|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // Check if user exists
        $user = User::where('email', $request->email)->first();
        
        if (!$user) {
            return response()->json([
                'message' => 'No user found with this email address.'
            ], 404);
        }

        // Allow password reset only for customers
        if ($user->role !== 'customer') {
            return response()->json([
                'message' => 'Password reset is not allowed for this account. Please contact the administrator.'
            ], 403);
        }

        // Verify the reset token
        $tokenRecord = DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->first();

        if (!$tokenRecord || !Hash::check($request->reset_token, $tokenRecord->token)) {
            return response()->json([
                'message' => 'Invalid or expired reset token.'
            ], 400);
        }

        // Reset password
        $user->password = Hash::make($request->password);
        $user->save();

        // Delete the used token
        DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->delete();

        event(new PasswordReset($user));

        // Log the reset success
        Log::info('Password reset successful', [
            'email' => $request->email,
            'ip' => $request->ip()
        ]);

        return response()->json([
            'message' => 'Password has been reset successfully.'
        ], 200);
    }

    public function validateResetToken(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'reset_token' => 'required',
            'email' => 'required|email|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $tokenRecord = DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->first();

        $isValid = $tokenRecord && Hash::check($request->reset_token, $tokenRecord->token);
        
        return response()->json([
            'valid' => $isValid,
            'message' => $isValid ? 'Token is valid' : 'Token is invalid or expired'
        ], 200);
    }
}
