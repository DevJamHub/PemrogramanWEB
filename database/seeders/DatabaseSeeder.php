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
     * Semua akun memakai password: password123
     */
    public function run(): void
    {
        // Role "user" (default kolom role). Sama dengan pengguna di Modul 4.
        $rina = User::create(['name' => 'Rina', 'email' => 'rina@flipplay.test', 'password' => 'password123']);
        $budi = User::create(['name' => 'Budi', 'email' => 'budi@flipplay.test', 'password' => 'password123']);
        User::create(['name' => 'Dewi', 'email' => 'dewi@flipplay.test', 'password' => 'password123']);

        // Role "creator". Kolom role tidak ada di $fillable (tidak bisa diisi lewat register),
        // jadi di seeder dibuat dengan forceCreate() yang mengabaikan $fillable.
        User::forceCreate(['name' => 'FlipPlay Studio', 'email' => 'creator@flipplay.test', 'password' => 'password123', 'role' => User::ROLE_CREATOR]);
        User::forceCreate(['name' => 'Nusantara Animation', 'email' => 'creator2@flipplay.test', 'password' => 'password123', 'role' => User::ROLE_CREATOR]);

        // Katalog awal milik FlipPlay Studio. Nusantara Animation mulai tanpa media.
        $this->call(MediaSeeder::class);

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
