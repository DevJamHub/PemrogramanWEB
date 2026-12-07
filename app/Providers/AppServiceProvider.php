<?php

namespace App\Providers;

use App\Models\User;
use App\Services\JwtService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // php.ini bawaan XAMPP memakai serialize_precision = 100, sehingga rating 8.8
        // tampil di JSON sebagai 8.800000000000000710... Nilai -1 membuat PHP memakai
        // representasi terpendek yang tetap akurat (8.8).
        ini_set('serialize_precision', '-1');

        // Driver "jwt" untuk guard "api" (config/auth.php), dipakai middleware auth:api.
        // Setiap request: ambil token dari header "Authorization: Bearer <token>",
        // periksa signature & masa berlakunya, lalu cari pengguna berdasarkan sub (id).
        // Kalau hasilnya null, middleware auth:api membalas 401.
        Auth::viaRequest('jwt', function (Request $request) {
            $token = $request->bearerToken();
            $payload = $token ? app(JwtService::class)->decode($token) : null;

            return $payload ? User::find($payload->sub) : null;
        });
    }
}
