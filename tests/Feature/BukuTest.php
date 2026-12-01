<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Buku\Models\Buku;

uses(RefreshDatabase::class);

test('guests are redirected to login from buku routes', function () {
    $this->get('/buku')->assertRedirect('/login');
});

test('all authenticated users can view the buku list', function () {
    Buku::create([
        'judul' => 'Pemrograman Web',
        'penulis' => 'Abdul Kadir',
        'penerbit' => 'Andi Publisher',
        'tahun_terbit' => 2023,
        'stok' => 5,
    ]);

    $this->actingAs(User::factory()->create())
        ->get('/buku')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Buku::index', false)
            ->where('canManage', false)
            ->has('bukus.data', 1));
});

test('regular users cannot open admin-only buku pages', function () {
    $user = User::factory()->create();
    $buku = Buku::create([
        'judul' => 'Clean Code',
        'penulis' => 'Robert C. Martin',
        'penerbit' => 'Prentice Hall',
        'tahun_terbit' => 2008,
        'stok' => 3,
    ]);

    $this->actingAs($user)->get('/buku/create')->assertForbidden();
    $this->actingAs($user)->get("/buku/{$buku->id}/edit")->assertForbidden();
    $this->actingAs($user)->post('/buku', [])->assertForbidden();
    $this->actingAs($user)->delete("/buku/{$buku->id}")->assertForbidden();
});

test('admin can create, update, and delete buku', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/buku/create')->assertOk();

    $this->actingAs($admin)->post('/buku', [
        'judul' => 'Buku Baru',
        'penulis' => 'Penulis',
        'penerbit' => 'Penerbit',
        'tahun_terbit' => 2024,
        'stok' => 4,
    ])->assertRedirect('/buku');

    $buku = Buku::where('judul', 'Buku Baru')->firstOrFail();
    expect($buku->stok)->toBe(4);

    $this->actingAs($admin)->put("/buku/{$buku->id}", [
        'judul' => 'Buku Diperbarui',
        'penulis' => 'Penulis',
        'penerbit' => 'Penerbit',
        'tahun_terbit' => 2025,
        'stok' => 9,
    ])->assertRedirect('/buku');

    expect($buku->refresh()->judul)->toBe('Buku Diperbarui');

    $this->actingAs($admin)->delete("/buku/{$buku->id}")->assertRedirect('/buku');
    $this->assertDatabaseMissing('bukus', ['id' => $buku->id]);
});

test('buku validation returns errors for invalid input', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post('/buku', [
        'judul' => '',
        'tahun_terbit' => 'bukan-angka',
        'stok' => -1,
    ])->assertSessionHasErrors(['judul', 'penulis', 'penerbit', 'tahun_terbit', 'stok']);
});

test('buku list supports search and pagination', function () {
    $this->actingAs(User::factory()->create());

    foreach (range(1, 12) as $index) {
        Buku::create([
            'judul' => "Buku Umum {$index}",
            'penulis' => 'Penulis Umum',
            'penerbit' => 'Penerbit Umum',
            'tahun_terbit' => 2020,
            'stok' => 1,
        ]);
    }

    Buku::create([
        'judul' => 'Laravel Untuk Pemula',
        'penulis' => 'Taylor Otwell',
        'penerbit' => 'Laravel Press',
        'tahun_terbit' => 2024,
        'stok' => 2,
    ]);

    $this->get('/buku?search=Laravel')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('bukus.data', 1)
            ->where('bukus.data.0.judul', 'Laravel Untuk Pemula'));

    $this->get('/buku')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('bukus.data', 10)
            ->where('bukus.total', 13));
});
