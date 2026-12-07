<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Jalankan dengan: php artisan migrate:fresh --seed
     */
    public function run(): void
    {
        $this->call(MediaSeeder::class);

        // Pengguna contoh (register/login baru ada di Modul 5, jadi dibuat lewat seeder)
        $rina = User::create(['name' => 'Rina', 'email' => 'rina@flipplay.test', 'password' => 'password123']);
        $budi = User::create(['name' => 'Budi', 'email' => 'budi@flipplay.test', 'password' => 'password123']);
        User::create(['name' => 'Dewi', 'email' => 'dewi@flipplay.test', 'password' => 'password123']);

        // Isi koleksi awal: attach(id media, data kolom pivot)
        $rina->media()->attach([
            2 => ['progress' => 12], // Frieren, episode 12
            6 => ['progress' => 0],  // One Piece, belum mulai
        ]);
        $budi->media()->attach([
            1 => ['progress' => 25], // Attack on Titan (anime), selesai
            4 => ['progress' => 5],  // Crash Landing on You
        ]);
    }
}
