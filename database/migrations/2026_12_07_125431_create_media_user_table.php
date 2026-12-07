<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pivot table untuk relasi many-to-many Media <-> User (koleksi pribadi pengguna).
     *
     * Nama tabel mengikuti konvensi Laravel: nama kedua model dalam bentuk singular,
     * urut alfabet -> media_user (bukan user_media).
     *
     * Kolom `progress` menggantikan class CollectionItem di Modul 3
     * (episode/chapter terakhir yang sudah ditonton/dibaca).
     */
    public function up(): void
    {
        Schema::create('media_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('media_id')->constrained('media')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('progress')->default(0);
            $table->timestamps();

            // Satu media hanya boleh masuk satu kali ke koleksi pengguna yang sama
            $table->unique(['media_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_user');
    }
};
