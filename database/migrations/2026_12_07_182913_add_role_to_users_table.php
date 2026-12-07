<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Role pengguna untuk otorisasi (Modul 5):
     * - user    : penonton/pembaca, mengelola koleksi pribadinya
     * - creator : pengelola konten, bisa masuk Creator Studio
     *
     * Pengguna yang register lewat API selalu mendapat role default "user".
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['user', 'creator'])->default('user')->after('password');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }
};
