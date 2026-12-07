<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Autentikasi dengan JWT: register, login, profil (/me), logout.
 */
class AuthController extends Controller
{
    public function __construct(private JwtService $jwt)
    {
    }

    /**
     * POST /api/register (public)
     * Membuat akun baru dengan role "user", lalu langsung memberi token (tidak perlu login lagi).
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        // Password otomatis di-hash oleh cast 'hashed' di Model User
        $user = User::create($request->validated());

        return $this->tokenResponse($user, 'Registrasi berhasil', 201);
    }

    /**
     * POST /api/login (public)
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->validated('email'))->first();

        // Pesan sengaja sama untuk email tidak terdaftar dan password salah,
        // supaya orang lain tidak bisa menebak email mana yang terdaftar.
        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            return response()->json(['message' => 'Email atau password salah'], 401);
        }

        return $this->tokenResponse($user, 'Login berhasil');
    }

    /**
     * GET /api/me (protected)
     * $request->user() diisi oleh middleware auth:api dari token di header Authorization.
     */
    public function me(Request $request): UserResource
    {
        return new UserResource($request->user()->loadCount('media'));
    }

    /**
     * POST /api/logout (protected)
     * JWT tidak disimpan di server, jadi logout = memasukkan token ini ke blacklist.
     * Setelah itu token yang sama ditolak 401 walaupun belum kedaluwarsa.
     */
    public function logout(Request $request): JsonResponse
    {
        $this->jwt->revoke($this->jwt->decode($request->bearerToken()));

        return response()->json(['message' => 'Logout berhasil, token sudah tidak berlaku']);
    }

    private function tokenResponse(User $user, string $message, int $status = 200): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'access_token' => $this->jwt->issue($user),
            'token_type' => 'Bearer',
            'expires_in' => $this->jwt->ttl(), // detik
            'user' => new UserResource($user),
        ], $status);
    }
}
