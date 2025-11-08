<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use Tymon\JWTAuth\Facades\JWTAuth;

class LoginController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        $credentials = $request->only('email', 'password');

        if (!$token = auth()->attempt($credentials)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid email or password'
            ], 401);
        }

        $user = auth()->user();

        return response()->json([
            'status' => 'success',
            'user'   => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'token'  => $token,
            'expires_in' => auth()->factory()->getTTL() * 60
        ], 200);
    }

    public function logout()
    {
        try {
            auth()->logout();
            return response()->json(['message' => 'Logged out successfully']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Token invalid or already logged out'], 500);
        }
    }

    public function me()
    {
        $user = auth()->user();
        
        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ]
        ]);
    }
}