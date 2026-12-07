<?php

return [

    /*
    | Kunci rahasia untuk menandatangani (sign) token dengan algoritma HS256.
    | Buat dengan: php artisan jwt:secret
    | Siapa pun yang tahu secret ini bisa membuat token palsu, jadi jangan di-commit.
    */
    'secret' => env('JWT_SECRET'),

    /*
    | Masa berlaku token dalam menit. Setelah lewat, token ditolak (401) dan harus login ulang.
    */
    'ttl' => (int) env('JWT_TTL', 60),

];
