<?php

use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Nama pendek middleware, dipakai di route: ->middleware('role:creator')
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);

        // Cek role SEBELUM Route Model Binding, supaya role "user" selalu mendapat 403 di
        // /api/studio/media/{id}, tidak bisa "mengintip" id mana yang ada lewat beda 403/404.
        $middleware->prependToPriorityList(SubstituteBindings::class, EnsureUserHasRole::class);

        // Bawaan Laravel: tamu (belum login) di-redirect ke route "login" (halaman web).
        // API tidak punya halaman login, jadi untuk /api/* tidak ada redirect, langsung 401 JSON.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') ? null : '/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Semua error di /api/* selalu dibalas JSON (misalnya 422 validasi),
        // walaupun Postman tidak mengirim header "Accept: application/json".
        $exceptions->shouldRenderJsonWhen(function (Request $request) {
            return $request->is('api/*') || $request->expectsJson();
        });

        // 401: token tidak dikirim, rusak/diubah, kedaluwarsa, atau sudah logout (dari middleware auth:api)
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'message' => 'Anda belum login atau token tidak valid/kedaluwarsa. Kirim header Authorization: Bearer <token>',
            ], 401);
        });

        // 403 dari Policy (middleware can:manage,media). Tanpa ini, APP_DEBUG=true ikut menampilkan stack trace.
        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json(['message' => $e->getMessage() ?: 'Akses ditolak'], 403);
        });

        // Pesan 404 yang lebih jelas daripada "No query results for model [App\Models\Media] 99"
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            $message = $e->getPrevious() instanceof ModelNotFoundException
                ? 'Data tidak ditemukan'
                : 'Endpoint tidak ditemukan';

            return response()->json(['message' => $message], 404);
        });

        // Method salah, misalnya POST /api/media (katalog publik hanya bisa dibaca) -> 405.
        // Tanpa ini, APP_DEBUG=true menampilkan pesan bahasa Inggris + stack trace panjang.
        $exceptions->render(function (MethodNotAllowedHttpException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            // Header "Allow" berisi method yang tersedia, contoh: "GET, HEAD"
            $allowed = $e->getHeaders()['Allow'] ?? '-';

            return response()->json([
                'message' => "Method {$request->method()} tidak didukung untuk endpoint ini. Method yang tersedia: {$allowed}",
            ], 405, $e->getHeaders());
        });
    })->create();
