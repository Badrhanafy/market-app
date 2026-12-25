<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Google\Client as GoogleClient;
use Illuminate\Support\Str;
class AuthController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Register
    |--------------------------------------------------------------------------
    */

public function googleLogin(Request $request)
{
    $request->validate([
        'id_token' => ['required', 'string'],
    ]);

    try {
        $client = new GoogleClient([
            'client_id' => config('services.google.client_id'),
        ]);

        // Verify Google ID Token
        $payload = $client->verifyIdToken($request->id_token);

        if (!$payload || empty($payload['email'])) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid Google token.',
            ], 401);
        }

        // Only accept verified Google emails
        if (
            !isset($payload['email_verified']) ||
            $payload['email_verified'] !== true
        ) {
            return response()->json([
                'status' => false,
                'message' => 'Google email is not verified.',
            ], 403);
        }

        $googleId = $payload['sub'];
        $email = strtolower($payload['email']);

        // Find account by Google ID first
        $user = User::where('google_id', $googleId)->first();

        if (!$user) {
            // Link Google to an existing account with the same email
            $user = User::where('email', $email)->first();
        }

        if ($user) {
            $user->google_id = $googleId;

            if (!$user->email_verified_at) {
                $user->email_verified_at = now();
            }

            $user->save();
        } else {
            // Create a new account
            $user = User::create([
                'name' => $payload['name'] ?? 'Google User',
                'email' => $email,
                'google_id' => $googleId,
                'password' => Str::random(40),
                'email_verified_at' => now(),
            ]);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'status' => true,
            'message' => 'Google login successful.',
            'token' => $token,
            'user' => $user,
        ], 200);

    } catch (\Throwable $e) {
        \Log::error('Google Login Error: ' . $e->getMessage());

        return response()->json([
            'status' => false,
            'message' => 'Google authentication failed.',
        ], 401);
    }
}
public function Update(Request $request)
{
    $user = Auth::user();

    $validated = $request->validate([
        'name' => 'sometimes|required|string|max:255',
        'email' => 'sometimes|required|email|max:255|unique:users,email,' . $user->id,
        'phone' => 'sometimes|nullable|string|max:30',
        'city' => 'sometimes|nullable|string|max:100',
        'avatar' => 'sometimes|nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
    ]);

    // Upload avatar
    if ($request->hasFile('avatar')) {

        // Delete previous avatar
        if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
            Storage::disk('public')->delete($user->avatar);
        }

        $path = $request->file('avatar')->store('users/avatars', 'public');

        $user->avatar = $path;
    }

    unset($validated['avatar']);

    $user->update($validated);
    $user->save();
    $user->refresh();

    return response()->json([
        'status' => true,
        'message' => 'User updated successfully.',
        'user' => $user,
    ]);
}

    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'city' => 'nullable|string|max:100',
            'password' => 'required|min:8',
        ]);

        $user = User::create([
            'name'        => $request->name,
            'email'       => $request->email,
            'phone'       => $request->phone,
            'city'        => $request->city,
            'password'    => $request->password,
            'avatar'      => null,
            'is_verified' => false,
        ]);

        $token = $user->createToken('mobile')->plainTextToken;

        return response()->json([
            'status' => true,
            'message' => 'Account created successfully.',
            'token' => $token,
            'user' => $user,
        ], 201);
    }

    /*
    |--------------------------------------------------------------------------
    | Login
    |--------------------------------------------------------------------------
    */

    
    public function login(Request $request)
    {
      /*   dd([
        'content_type' => $request->header('Content-Type'),
        'all' => $request->all(),
        'json' => $request->json()->all(),
        'raw' => $request->getContent(),
    ]); */

        if (!Auth::attempt($request->only('email', 'password'))) {

            return response()->json([
                'status' => false,
                'message' => 'Invalid email or password.',
            ], 401);

        }

        $user = Auth::user();

        $user->tokens()->delete();

        $token = $user->createToken('mobile')->plainTextToken;

        return response()->json([
            'status' => true,
            'message' => 'Login successful.',
            'token' => $token,
            'user' => $user,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Logout
    |--------------------------------------------------------------------------
    */

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'status' => true,
            'message' => 'Logged out successfully.',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Current User
    |--------------------------------------------------------------------------
    */

    public function user(Request $request)
    {
        return response()->json([
            'status' => true,
            'user' => $request->user(),
        ]);
    }
}