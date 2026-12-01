# SiPustaka — HMVC + React Starter Kit

Tugas Praktikum 9 (Modul 9 — HMVC, Authorization, dan AJAX dengan React).

Aplikasi perpustakaan kampus sederhana dengan dua peran pengguna:

| Fitur | Admin | User (anggota) |
| --- | --- | --- |
| Melihat daftar & mencari buku | ✅ | ✅ |
| Tambah / ubah / hapus buku (Inertia) | ✅ | ❌ (403) |
| Melihat & mencatat peminjaman (AJAX) | ✅ | ✅ |
| Kelola akun pengguna | ✅ | ❌ (403) |

## Stack

- PHP 8.2, Laravel 12
- React 19 + Inertia.js 2 + TypeScript
- Tailwind CSS 4 + shadcn/ui
- `nwidart/laravel-modules` (HMVC)
- MySQL (`db_sipustaka`)

## Akun Demo

Dibuat oleh `DatabaseSeeder`:

| Role | Email | Password |
| --- | --- | --- |
| Admin | `admin@sipustaka.test` | `password` |
| User | `user@sipustaka.test` | `password` |

Akun hasil **register** selalu otomatis berperan `user`.

## Struktur HMVC

```
Modules/
├── Buku/            # CRUD Inertia (admin menulis, user membaca)
├── Peminjaman/      # CRUD AJAX fetch() + upload bukti
└── UserManagement/  # CRUD akun (khusus admin)
```

- Autentikasi (register/login/logout) berada **di luar HMVC** (`routes/auth.php`,
  `app/Http/Controllers/Auth`).
- Middleware `role` ada di `app/Http/Middleware/EnsureUserHasRole.php` dan
  didaftarkan sebagai alias di `bootstrap/app.php`.
- Sidebar (`resources/js/components/app-sidebar.tsx`) membaca `auth.user` dari
  shared props: menu **Kelola User** hanya muncul untuk admin.
- Halaman modul React di-resolve di `resources/js/app.tsx` dengan format nama
  `Modul::halaman`, contoh `Buku::index`, dan `@source` untuk Tailwind ada di
  `resources/css/app.css`.

## Menjalankan Proyek

```bash
# 1. Dependensi
composer install
npm install

# 2. Konfigurasi
copy .env.example .env
php artisan key:generate

# 3. Siapkan database MySQL
#    buat database db_sipustaka (bisa lewat phpMyAdmin / CLI):
#    mysql -u root -e "CREATE DATABASE IF NOT EXISTS db_sipustaka"

# 4. Migrasi + data contoh
php artisan migrate:fresh --seed
php artisan storage:link

# 5. Aset frontend
npm run build      # produksi
# atau: npm run dev  (mode pengembangan)

# 6. Jalankan
php artisan serve
```

Buka `http://localhost:8000`, lalu login dengan akun demo di atas.

## Endpoint Penting

| Method | URL | Keterangan |
| --- | --- | --- |
| GET | `/buku` | Daftar buku Inertia (search + pagination) |
| POST/PUT/DELETE | `/buku...` | CRUD buku, hanya `role:admin` |
| GET | `/peminjaman` | Halaman React (data diambil via `fetch`) |
| GET | `/peminjaman/data` | JSON daftar peminjaman + pagination |
| POST | `/peminjaman` | Tambah peminjaman (multipart, AJAX) |
| PUT | `/peminjaman/{id}` | Ubah peminjaman (AJAX) |
| DELETE | `/peminjaman/{id}` | Hapus peminjaman + berkas bukti (AJAX) |
| GET | `/peminjaman/{id}/bukti` | Buka berkas bukti |
| GET | `/admin/users` | Kelola user, hanya `role:admin` |

## Bukti Pemenuhan Ketentuan

- **Validasi**: setiap modul memakai Form Request (`BukuRequest`,
  `PeminjamanRequest`, `StoreUserRequest`, `UpdateUserRequest`). Error 422 pada
  form AJAX ditampilkan di bawah input terkait.
- **Upload bukti**: JPG/JPEG/PNG/PDF maksimal 2 MB, disimpan di
  `storage/app/public/bukti-peminjaman`. Berkas diganti saat edit dan dihapus
  dari storage saat data dihapus.
- **403**: user biasa yang membuka `/buku/create`, `/buku/{id}/edit`, atau
  `/admin/users` mendapat `403 Forbidden`.
- **Admin tidak dapat menghapus/menurunkan role akunnya sendiri** (dijaga di
  `UserManagementController`).
- **Test otomatis**: `php artisan test` (41 test lulus), mencakup auth, role,
  CRUD buku, validasi, upload/ganti/hapus bukti peminjaman.

### Artefak yang perlu diambil sendiri untuk laporan

1. Screenshot **403** saat user membuka halaman admin (mis. `/admin/users`).
2. Screenshot tab **Network (Fetch/XHR)** DevTools saat menambah/mengubah/
   menghapus peminjaman — membuktikan request AJAX tanpa reload halaman.
3. Screenshot isi folder `storage/app/public/bukti-peminjaman`.
4. Screenshot kolom path berkas (`bukti`) pada tabel `peminjamans` di phpMyAdmin.

## Catatan Fortify

Starter kit Laravel 12 yang dipakai modul ini memakai controller autentikasi
bawaan starter kit (`RegisteredUserController`, `AuthenticatedSessionController`)
dan tidak memasang paket `laravel/fortify`. Aturan “akun register selalu
berperan user” diterapkan di `RegisteredUserController` sekaligus di
`app/Actions/Fortify/CreateNewUser.php` agar konsisten bila Fortify dipasang
kemudian.
