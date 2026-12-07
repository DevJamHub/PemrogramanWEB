<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CollectionController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\StudioMediaController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| PUBLIC ROUTE: bisa diakses tanpa token
|--------------------------------------------------------------------------
*/
Route::post('register', [AuthController::class, 'register']);
Route::post('login', [AuthController::class, 'login']);

// Katalog media hanya bisa DIBACA oleh publik.
// Tambah/ubah/hapus media dari Modul 4 sekarang hanya ada di Creator Studio.
// parameters(): tanpa ini Laravel memberi nama parameter {medium} (bentuk singular "media").
Route::apiResource('media', MediaController::class)
    ->only(['index', 'show'])
    ->parameters(['media' => 'media']);

/*
|--------------------------------------------------------------------------
| PROTECTED ROUTE: wajib header "Authorization: Bearer <token>"
|--------------------------------------------------------------------------
| auth:api = middleware autentikasi dengan guard "api" (JWT). Tanpa token / token salah -> 401.
*/
Route::middleware('auth:api')->group(function () {
    Route::get('me', [AuthController::class, 'me']);
    Route::post('logout', [AuthController::class, 'logout']);

    // Koleksi milik pengguna yang login (Modul 4: /users/{user}/collection). Semua role boleh.
    Route::prefix('me/collection')->controller(CollectionController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::patch('{media}', 'update');
        Route::delete('{media}', 'destroy');
    });

    /*
    |----------------------------------------------------------------------
    | CREATOR STUDIO: khusus role creator
    |----------------------------------------------------------------------
    | role:creator      = middleware otorisasi role (EnsureUserHasRole). Role user -> 403.
    | can:manage,media  = Policy MediaPolicy@manage. Media milik creator lain -> 403.
    */
    Route::middleware('role:creator')
        ->prefix('studio')
        ->controller(StudioMediaController::class)
        ->group(function () {
            Route::get('media', 'index');
            Route::post('media', 'store');

            Route::middleware('can:manage,media')->group(function () {
                Route::get('media/{media}', 'show');
                Route::patch('media/{media}', 'update');
                Route::delete('media/{media}', 'destroy');
                Route::post('media/{media}/poster', 'uploadPoster'); // upload file (form-data)
            });
        });
});
