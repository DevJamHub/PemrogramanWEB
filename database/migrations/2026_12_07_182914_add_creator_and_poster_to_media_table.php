<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * creator_id  : pemilik media (creator yang membuatnya di Creator Studio).
     *               Relasi one-to-many: satu creator punya banyak media.
     * poster_path : lokasi file poster di disk "public", contoh: posters/AbC123.png
     *               URL publiknya dibuat oleh accessor Media::poster_url.
     */
    public function up(): void
    {
        Schema::table('media', function (Blueprint $table) {
            // nullOnDelete: kalau akun creator dihapus, medianya tetap ada di katalog (creator_id jadi null)
            $table->foreignId('creator_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            $table->string('poster_path')->nullable()->after('author');
        });
    }

    public function down(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->dropConstrainedForeignId('creator_id');
            $table->dropColumn('poster_path');
        });
    }
};
