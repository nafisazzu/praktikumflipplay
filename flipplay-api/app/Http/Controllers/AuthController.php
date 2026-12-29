<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;

class AuthController extends Controller
{
    /**
     * POST /api/auth/register  (public)
     * Role selalu 'user' (default kolom). Field "role" dari request diabaikan.
     */
    public function register(RegisterRequest $request)
    {
        $user = User::create($request->validated());
        $user->refresh(); // ambil nilai default kolom role dari database

        return (new UserResource($user))
            ->additional(['message' => 'Registrasi berhasil'])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * POST /api/auth/login  (public)
     */
    public function login(LoginRequest $request)
    {
        $token = auth('api')->attempt($request->only('email', 'password'));

        if (! $token) {
            return response()->json(['message' => 'Email atau password salah'], 401);
        }

        return $this->tokenResponse($token);
    }

    /**
     * GET /api/auth/me  (protected)
     */
    public function me()
    {
        return new UserResource(auth('api')->user());
    }

    /**
     * POST /api/auth/logout  (protected)
     * Token dimasukkan ke blacklist sehingga tidak bisa dipakai lagi.
     */
    public function logout()
    {
        auth('api')->logout();

        return response()->json(['message' => 'Logout berhasil']);
    }

    private function tokenResponse(string $token)
    {
        return response()->json([
            'message'      => 'Login berhasil',
            'access_token' => $token,
            'token_type'   => 'bearer',
            'expires_in'   => auth('api')->factory()->getTTL() * 60,
            'user'         => new UserResource(auth('api')->user()),
        ]);
    }
}
