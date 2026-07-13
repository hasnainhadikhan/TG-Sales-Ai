<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(Request $r)
    {
        $r->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
        ]);
        $user = User::create([
            'name'     => $r->name,
            'email'    => $r->email,
            'password' => Hash::make($r->password),
            'role'     => 'employee',
        ]);
        $token = $user->createToken('spa')->plainTextToken;
        return response()->json(['success' => true, 'data' => ['user' => $user, 'token' => $token]], 201);
    }

    public function login(Request $r)
    {
        $r->validate(['email' => 'required|email', 'password' => 'required']);
        $user = User::where('email', $r->email)->first();
        if (!$user || !Hash::check($r->password, $user->password)) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }
        $token = $user->createToken('spa')->plainTextToken;
        return response()->json(['success' => true, 'data' => ['user' => $user, 'token' => $token]]);
    }

    public function me(Request $r)
    {
        return response()->json(['success' => true, 'data' => $r->user()]);
    }

    public function logout(Request $r)
    {
        $r->user()?->currentAccessToken()?->delete();
        return response()->json(['message' => 'Logged out']);
    }
}
