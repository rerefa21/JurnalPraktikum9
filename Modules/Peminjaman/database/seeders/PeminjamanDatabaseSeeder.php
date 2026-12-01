<?php

namespace Modules\Peminjaman\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Peminjaman\Models\Peminjaman;

class PeminjamanDatabaseSeeder extends Seeder
{
    /**
     * Contoh data peminjaman.
     */
    public function run(): void
    {
        $peminjamans = [
            ['nama_peminjam' => 'Budi Santoso', 'judul_buku' => 'Pemrograman Web dengan Laravel', 'tanggal_pinjam' => now()->subDays(10)->toDateString(), 'tanggal_kembali' => now()->addDays(4)->toDateString(), 'status' => 'Dipinjam'],
            ['nama_peminjam' => 'Siti Aminah', 'judul_buku' => 'Clean Code: A Handbook of Agile Software Craftsmanship', 'tanggal_pinjam' => now()->subDays(30)->toDateString(), 'tanggal_kembali' => now()->subDays(16)->toDateString(), 'status' => 'Dikembalikan'],
            ['nama_peminjam' => 'Rizky Pratama', 'judul_buku' => 'Algoritma dan Pemrograman', 'tanggal_pinjam' => now()->subDays(3)->toDateString(), 'tanggal_kembali' => now()->addDays(11)->toDateString(), 'status' => 'Dipinjam'],
        ];

        foreach ($peminjamans as $peminjaman) {
            Peminjaman::firstOrCreate(
                ['nama_peminjam' => $peminjaman['nama_peminjam'], 'judul_buku' => $peminjaman['judul_buku']],
                $peminjaman,
            );
        }
    }
}
