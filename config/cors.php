<?php

/*
|--------------------------------------------------------------------------
| Cross-Origin Resource Sharing (CORS)
|--------------------------------------------------------------------------
|
| Browser memblokir JavaScript yang memanggil API dari origin lain
| (contoh: frontend http://localhost:5173 memanggil API http://127.0.0.1:8000),
| KECUALI API membalas dengan header Access-Control-Allow-Origin untuk origin tersebut.
| Postman dan curl tidak menerapkan aturan ini, hanya browser.
|
| Middleware HandleCors bawaan Laravel membaca file ini untuk setiap request ke paths di bawah.
|
*/

return [

    'paths' => ['api/*'],

    'allowed_methods' => ['GET', 'POST', 'PATCH', 'DELETE', 'OPTIONS'],

    // Hanya origin frontend yang terdaftar di .env (pisahkan dengan koma), bukan '*' (semua origin)
    'allowed_origins' => array_values(array_filter(array_map(
        'trim',
        explode(',', env('CORS_ALLOWED_ORIGINS', 'http://localhost:5173,http://127.0.0.1:5173'))
    ))),

    'allowed_origins_patterns' => [],

    // Authorization wajib diizinkan karena token JWT dikirim lewat header ini
    'allowed_headers' => ['Content-Type', 'Accept', 'Authorization', 'X-Requested-With'],

    'exposed_headers' => [],

    // Browser boleh menyimpan hasil preflight (OPTIONS) selama 1 jam
    'max_age' => 3600,

    // false: token dikirim lewat header Authorization, bukan cookie
    'supports_credentials' => false,

];
