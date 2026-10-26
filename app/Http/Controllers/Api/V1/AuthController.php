<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Traits\ApiResponseTrait;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController
{
    use ApiResponseTrait;

    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'student_id' => ['nullable', 'string', 'max:20'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']), // Secure bcrypt hash
            'student_id' => $validated['student_id'] ?? null,
            'role' => 'student', // Default role for open registration
        ]);

        $token = $user->createToken('campusconnect-mobile')->plainTextToken;

        return $this->successResponse([
            'user' => $this->formatUser($user),
            'token' => $token,
            'token_type' => 'Bearer',
        ], 'Account created successfully. Welcome to CampusConnect!', 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        // Important: Check if $user is null before calling Hash::check to prevent a PHP crash
        if (!$user || !Hash::check($validated['password'], $user->password)) {
            // Generic message prevents user enumeration attacks
            return $this->errorResponse('Invalid credentials. Please check your email and password.', 401);
        }

        $user->tokens()->delete(); // Revoke all existing tokens for this user

        $token = $user->createToken('campusconnect-mobile')->plainTextToken;

        return $this->successResponse([
            'user' => $this->formatUser($user),
            'token' => $token,
            'token_type' => 'Bearer',
        ], "Login successful. Welcome back, {$user->name}!");
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete(); // Single-device logout
        return $this->successResponse(null, 'Logged out successfully. Your session has been ended.');
    }

    public function logoutAll(Request $request): JsonResponse
    {
        $count = $request->user()->tokens()->count();
        $request->user()->tokens()->delete(); // All-devices logout
        return $this->successResponse(null, "Logged out from {$count} device(s) successfully.");
    }

    public function me(Request $request): JsonResponse
    {
        return $this->successResponse($this->formatUser($request->user()), 'Profile retrieved successfully.');
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'student_id' => ['sometimes', 'nullable', 'string', 'max:20'],
        ]);

        $user->update($validated);

        return $this->successResponse($this->formatUser($user->fresh()), 'Profile updated successfully.');
    }

    // Helper to strip sensitive data before returning the JSON payload
    private function formatUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'student_id' => $user->student_id,
            'role' => $user->role,
            'created_at' => $user->created_at->toDateTimeString(),
            'updated_at' => $user->updated_at->toDateTimeString(),
        ];
    }

    // Secure internal account creation (Admin only)
    public function storeUser(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'required|string|in:student,faculty,admin' // Role is explicitly required here
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
        ]);

        return response()->json([
            'success' => true,
            'message' => ucfirst($request->role) . ' account created securely.',
            'user' => $user
        ], 201);
    }
}