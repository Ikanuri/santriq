<?php

namespace Database\Seeders;

use App\Models\RayonKamar;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        // Tidak ada password bawaan: pakai ADMIN_PASSWORD, atau buat acak dan tampilkan sekali.
        $password = env('ADMIN_PASSWORD') ?: Str::password(16, symbols: false);
        User::create([
            'name' => 'Administrator',
            'email' => 'admin@admin.com',
            'password' => $password,
            'role' => 'pusat',
        ]);
        if (! env('ADMIN_PASSWORD')) {
            $this->command?->warn("Password admin@admin.com: {$password} (catat sekarang, tidak ditampilkan lagi)");
        }
        $rayon_kamar = ["As-Syafi'ie", 'Al-Ghazali', 'Al-Bukhari', "Al-Asy'ari", 'Dalfis', 'EAL', 'Tahfidh', 'Salaf', 'Lokal Santri Baru'];
        foreach ($rayon_kamar as $rayon) {
            RayonKamar::create([
                'nama' => $rayon,
            ]);
        }
    }
}
