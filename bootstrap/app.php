<?php

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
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
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Semua error di /api/* selalu dibalas JSON (misalnya 422 validasi),
        // walaupun Postman tidak mengirim header "Accept: application/json".
        $exceptions->shouldRenderJsonWhen(function (Request $request) {
            return $request->is('api/*') || $request->expectsJson();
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

        // Method salah, misalnya POST /api/users (pengguna hanya bisa dibaca) -> 405.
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
