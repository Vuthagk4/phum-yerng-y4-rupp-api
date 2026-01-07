<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    // ---------------- REGISTER ---------------- //
    public function register(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:6',
            'avatar'   => 'nullable|image|mimes:jpg,png,jpeg|max:2048',
        ]);

        $avatar = null;
        if ($request->hasFile('avatar')) {
            $avatar = $request->file('avatar')->store('users', 'public');
        }

        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
            'avatar'   => $avatar,
        ]);

        // Full avatar URL
        $user->avatar = $user->avatar ? asset('storage/' . $user->avatar) : null;

        return response()->json([
            'message' => 'User registered successfully',
            'user'    => $user
        ], 200);
    }

    // ---------------- LOGIN ---------------- //
    public function login(Request $request)
{
    $request->validate([
        'email'    => 'required|string|email',
        'password' => 'required|string',
    ]);

    $user = User::where('email', $request->email)->first();

    if (!$user || !Hash::check($request->password, $user->password)) {
        return response()->json([
            'message' => 'Invalid credentials'
        ], 401);
    }

    $token = $user->createToken('auth_token')->plainTextToken;

    $user->avatar = $user->avatar ? asset('storage/' . $user->avatar) : null;

    return response()->json([
        'token' => $token,
        'user'  => $user
    ], 200);
}


    // ---------------- LOGOUT ---------------- //
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json([
            'message' => 'Logged out successfully'
        ], 200);
    }

    // ---------------- UPDATE PROFILE ---------------- //
    public function update(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'name'     => 'nullable|string|max:255',
            'password' => 'nullable|string|min:6',
            'avatar'   => 'nullable|image|mimes:jpg,png,jpeg|max:2048',
        ]);

        if ($request->hasFile('avatar')) {
            // Delete old avatar if exists
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }

            $user->avatar = $request->file('avatar')->store('users', 'public');
        }

        if ($request->password) {
            $user->password = Hash::make($request->password);
        }

        if ($request->name) {
            $user->name = $request->name;
        }

        $user->save();

        $user->avatar = $user->avatar ? asset('storage/' . $user->avatar) : null;

        return response()->json([
            'message' => 'Profile updated successfully',
            'user'    => $user
        ], 200);
    }

    // ---------------- GET AUTH USER ---------------- //
    public function me(Request $request)
    {
        $user = $request->user();
        $user->avatar = $user->avatar ? asset('storage/' . $user->avatar) : null;
        return response()->json($user, 200);
    }
}
