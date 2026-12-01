<?php

namespace Modules\Buku\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Buku\Models\Buku;

class BukuDatabaseSeeder extends Seeder
{
    /**
     * Contoh data buku perpustakaan.
     */
    public function run(): void
    {
        $bukus = [
            ['judul' => 'Pemrograman Web dengan Laravel', 'penulis' => 'Abdul Kadir', 'penerbit' => 'Andi Publisher', 'tahun_terbit' => 2023, 'stok' => 5],
            ['judul' => 'Clean Code: A Handbook of Agile Software Craftsmanship', 'penulis' => 'Robert C. Martin', 'penerbit' => 'Prentice Hall', 'tahun_terbit' => 2008, 'stok' => 3],
            ['judul' => 'Algoritma dan Pemrograman', 'penulis' => 'Rinaldi Munir', 'penerbit' => 'Informatika', 'tahun_terbit' => 2016, 'stok' => 4],
            ['judul' => 'Basis Data Relasional', 'penulis' => 'Fathansyah', 'penerbit' => 'Informatika', 'tahun_terbit' => 2018, 'stok' => 6],
            ['judul' => 'React: Up & Running', 'penulis' => 'Stoyan Stefanov', 'penerbit' => "O'Reilly Media", 'tahun_terbit' => 2022, 'stok' => 2],
            ['judul' => 'Sistem Informasi Manajemen', 'penulis' => 'Jogiyanto Hartono', 'penerbit' => 'BPFE', 'tahun_terbit' => 2017, 'stok' => 3],
            ['judul' => 'Jaringan Komputer Dasar', 'penulis' => 'Iwan Sofana', 'penerbit' => 'Informatika', 'tahun_terbit' => 2019, 'stok' => 5],
            ['judul' => 'Rekayasa Perangkat Lunak', 'penulis' => 'Rosa A. S.', 'penerbit' => 'Modula', 'tahun_terbit' => 2020, 'stok' => 2],
        ];

        foreach ($bukus as $buku) {
            Buku::firstOrCreate(['judul' => $buku['judul']], $buku);
        }
    }
}
