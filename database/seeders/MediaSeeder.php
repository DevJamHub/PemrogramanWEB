<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Katalog awal FlipPlay, sama dengan data awal di demo Modul 3 (index.php).
 * Modul 5: semua media ini milik creator "FlipPlay Studio" (dibuat di DatabaseSeeder).
 */
class MediaSeeder extends Seeder
{
    public function run(): void
    {
        // Kolom $detail = studio (anime), negara asal (drama), atau pengarang (manga)
        $catalog = [
            ['anime', 'Attack on Titan', 2013, ['Action', 'Drama', 'Fantasy'], 9.0, 25, 'Wit Studio',
                'Umat manusia bertahan di balik tembok raksasa dari serangan para Titan.'],
            ['anime', "Frieren: Beyond Journey's End", 2023, ['Adventure', 'Drama', 'Fantasy'], 9.3, 28, 'Madhouse',
                'Penyihir elf Frieren menempuh perjalanan baru setelah petualangan kelompoknya berakhir.'],
            ['anime', 'Spy x Family', 2022, ['Action', 'Comedy', 'Slice of Life'], 8.5, 25, 'Wit Studio & CloverWorks',
                'Seorang mata-mata membentuk keluarga palsu demi menjalankan misi rahasia.'],
            ['drama', 'Crash Landing on You', 2019, ['Romance', 'Comedy', 'Drama'], 8.7, 16, 'Korea Selatan',
                'Pewaris kaya asal Korea Selatan mendarat darurat di Korea Utara.'],
            ['drama', 'Alice in Borderland', 2020, ['Thriller', 'Sci-Fi', 'Mystery'], 7.7, 8, 'Jepang',
                'Sekelompok anak muda terjebak di Tokyo kosong dan dipaksa ikut permainan mematikan.'],
            ['manga', 'One Piece', 1997, ['Action', 'Adventure', 'Comedy'], 9.2, 1100, 'Eiichiro Oda',
                'Monkey D. Luffy berlayar mencari harta karun One Piece untuk menjadi Raja Bajak Laut.'],
            ['manga', 'Attack on Titan', 2009, ['Action', 'Drama', 'Dark Fantasy'], 8.8, 139, 'Hajime Isayama',
                'Versi manga dari kisah perlawanan umat manusia melawan Titan.'],
            ['manga', 'Vinland Saga', 2005, ['Action', 'Adventure', 'Drama'], 9.0, 210, 'Makoto Yukimura',
                'Thorfinn, pemuda Viking, mengejar balas dendam lalu mencari arti hidup tanpa perang.'],
        ];

        $creator = User::where('email', 'creator@flipplay.test')->firstOrFail();

        foreach ($catalog as [$type, $title, $year, $genres, $rating, $units, $detail, $synopsis]) {
            // Dibuat lewat relasi, jadi creator_id otomatis terisi
            $creator->createdMedia()->create([
                'type' => $type,
                'title' => $title,
                'synopsis' => $synopsis,
                'release_year' => $year,
                'genres' => $genres,
                'rating' => $rating,
                'total_units' => $units,
                // Nama kolom dipilih sesuai tipe: anime -> studio, drama -> country, manga -> author
                Media::DETAIL_FIELDS[$type] => $detail,
            ]);
        }
    }
}
