<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Modules\Buku\Database\Seeders\BukuDatabaseSeeder;
use Modules\Peminjaman\Database\Seeders\PeminjamanDatabaseSeeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed akun admin, akun user, serta data contoh buku dan peminjaman.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@sipustaka.test'],
            [
                'name' => 'Administrator Perpustakaan',
                'password' => 'password',
                'role' => UserRole::Admin,
                'email_verified_at' => now(),
            ],
        );

        User::updateOrCreate(
            ['email' => 'user@sipustaka.test'],
            [
                'name' => 'Anggota Perpustakaan',
                'password' => 'password',
                'role' => UserRole::User,
                'email_verified_at' => now(),
            ],
        );

        User::factory()->count(5)->create();

        $this->call([
            BukuDatabaseSeeder::class,
            PeminjamanDatabaseSeeder::class,
        ]);
    }
}
