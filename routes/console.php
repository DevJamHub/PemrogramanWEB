<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// php artisan jwt:secret  -> mengisi JWT_SECRET di .env dengan 64 karakter acak
Artisan::command('jwt:secret {--force : Ganti secret yang sudah ada (semua token lama jadi tidak berlaku)}', function () {
    $path = base_path('.env');

    if (! file_exists($path)) {
        $this->error('File .env belum ada. Jalankan dulu: cp .env.example .env');

        return 1;
    }

    $env = file_get_contents($path);

    if (preg_match('/^JWT_SECRET=.+$/m', $env) && ! $this->option('force')) {
        $this->info('JWT_SECRET sudah terisi. Pakai --force untuk menggantinya.');

        return 0;
    }

    $line = 'JWT_SECRET=' . bin2hex(random_bytes(32));

    $env = preg_match('/^JWT_SECRET=.*$/m', $env)
        ? preg_replace('/^JWT_SECRET=.*$/m', $line, $env)
        : rtrim($env) . PHP_EOL . PHP_EOL . $line . PHP_EOL;

    file_put_contents($path, $env);
    $this->info('JWT_SECRET berhasil dibuat di .env');

    return 0;
})->purpose('Membuat secret untuk menandatangani token JWT');
