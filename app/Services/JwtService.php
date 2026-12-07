<?php

namespace App\Services;

use App\Models\User;
use DomainException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use RuntimeException;
use UnexpectedValueException;

/**
 * Membuat dan memeriksa JWT (JSON Web Token) dengan library firebase/php-jwt.
 *
 * Bentuk token: header.payload.signature (masing-masing Base64URL, dipisah titik).
 * - payload berisi siapa pemiliknya (sub) dan kapan kedaluwarsa (exp). Isinya BISA dibaca
 *   siapa saja (coba tempel token di jwt.io), jadi jangan simpan password di payload.
 * - signature dibuat dari header + payload + JWT_SECRET (HS256). Kalau payload diubah,
 *   misalnya sub diganti id orang lain, signature tidak cocok lagi dan token ditolak.
 *
 * Server tidak menyimpan token (stateless). Yang disimpan hanya daftar token yang sudah
 * logout (blacklist), supaya token itu tidak bisa dipakai lagi walaupun belum kedaluwarsa.
 */
class JwtService
{
    private const ALGORITHM = 'HS256';

    public function issue(User $user): string
    {
        $now = time();

        return JWT::encode([
            'iss' => config('app.url'),    // issuer: aplikasi yang menerbitkan token
            'sub' => (string) $user->id,   // subject: id pemilik token
            'iat' => $now,                 // issued at: waktu dibuat
            'exp' => $now + $this->ttl(),  // expiration: waktu kedaluwarsa
            'jti' => (string) Str::uuid(), // JWT ID: id unik token, dipakai untuk blacklist saat logout
        ], $this->secret(), self::ALGORITHM);
    }

    /**
     * Mengembalikan payload token, atau null kalau token palsu, rusak,
     * signature tidak cocok, sudah kedaluwarsa, atau sudah logout.
     */
    public function decode(string $token): ?object
    {
        try {
            // Signature dan exp dicek otomatis oleh JWT::decode()
            $payload = JWT::decode($token, new Key($this->secret(), self::ALGORITHM));
        } catch (UnexpectedValueException|DomainException) {
            return null;
        }

        if (! isset($payload->sub, $payload->jti) || Cache::has($this->blacklistKey($payload->jti))) {
            return null;
        }

        return $payload;
    }

    /**
     * Logout: jti token dimasukkan ke blacklist (cache) sampai waktu exp token itu habis.
     * Setelah exp lewat, token sudah ditolak oleh JWT::decode(), jadi tidak perlu disimpan lagi.
     */
    public function revoke(object $payload): void
    {
        Cache::put($this->blacklistKey($payload->jti), true, Carbon::createFromTimestamp($payload->exp));
    }

    /** Masa berlaku token dalam detik (config jwt.ttl dalam menit). */
    public function ttl(): int
    {
        return config('jwt.ttl') * 60;
    }

    private function secret(): string
    {
        $secret = config('jwt.secret');

        if (blank($secret)) {
            throw new RuntimeException('JWT_SECRET belum diisi di .env. Jalankan: php artisan jwt:secret');
        }

        return $secret;
    }

    private function blacklistKey(string $jti): string
    {
        return 'jwt-blacklist:' . $jti;
    }
}
