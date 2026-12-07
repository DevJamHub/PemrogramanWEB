<?php

namespace App\Providers;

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
    }
}
