<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel katalog media FlipPlay.
     *
     * Di Modul 3, Media adalah abstract class dengan turunan Anime, Drama, dan Manga.
     * Di database, ketiganya disimpan di SATU tabel dan dibedakan lewat kolom `type`.
     */
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['anime', 'drama', 'manga']);
            $table->string('title');
            $table->text('synopsis')->nullable();
            $table->unsignedSmallInteger('release_year');
            $table->json('genres')->nullable();          // contoh: ["Action", "Drama"]
            $table->decimal('rating', 3, 1)->nullable(); // 0.0 - 10.0

            // Jumlah episode (anime/drama) atau chapter (manga)
            $table->unsignedInteger('total_units');

            // Data khusus tiap tipe (di Modul 3 berupa property milik class turunan).
            // Hanya satu yang terisi sesuai `type`, dua lainnya null.
            $table->string('studio', 100)->nullable();  // anime: studio animasi (Anime::$studio)
            $table->string('country', 100)->nullable(); // drama: negara asal   (Drama::$country)
            $table->string('author', 100)->nullable();  // manga: pengarang     (Manga::$author)

            $table->timestamps();

            // Judul boleh sama asal tipenya beda (Attack on Titan versi anime & manga)
            $table->unique(['title', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
