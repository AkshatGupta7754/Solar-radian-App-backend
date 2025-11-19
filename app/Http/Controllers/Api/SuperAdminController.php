<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class SuperAdminController extends Controller
{
    /**
     * Get all staff users (admin and employee roles)
     */
    public function getStaffUsers(Request $request)
    {
        // Check if user is super admin
        if ($request->user()->role !== 'super_admin') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $users = User::whereIn('role', ['admin', 'employee'])
                    ->get(['id', 'custom_id', 'name', 'email', 'role', 'created_at']);

        return response()->json($users);
    }

    /**
     * Register a new admin/employee (super admin only)
     */
    public function registerUser(Request $request)
    {
        // Validate super admin permissions
        if ($request->user()->role !== 'super_admin') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'role' => 'required|in:admin,employee',
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'role' => $request->role,
            'password' => Hash::make($request->password),
        ]);

        return response()->json([
            'message' => 'User registered successfully',
            'user' => [
                'id' => $user->id,
                'custom_id' => $user->custom_id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ]
        ], 201);
    }

    /**
     * Reset user password (super admin only)
     */
    public function resetPassword(Request $request, $id)
    {
        if ($request->user()->role !== 'super_admin') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = User::findOrFail($id);
        
        // Prevent super admin from modifying other super admins
        if ($user->role === 'super_admin' && $request->user()->id !== $user->id) {
            return response()->json(['error' => 'Cannot modify other super admins'], 403);
        }

        $user->password = Hash::make($request->password);
        $user->save();

        return response()->json(['message' => 'Password reset successfully']);
    }

    /**
     * Delete user (super admin only)
     */
    public function deleteUser(Request $request, $id)
    {
        if ($request->user()->role !== 'super_admin') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $user = User::findOrFail($id);
        
        // Prevent super admin from deleting themselves or other super admins
        if ($user->role === 'super_admin') {
            return response()->json(['error' => 'Cannot delete super admin users'], 403);
        }

        $user->delete();

        return response()->json(['message' => 'User deleted successfully']);
    }
}