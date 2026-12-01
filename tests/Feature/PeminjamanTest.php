<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Peminjaman\Models\Peminjaman;

uses(RefreshDatabase::class);

function peminjamanPayload(array $overrides = []): array
{
    return array_merge([
        'nama_peminjam' => 'Budi Santoso',
        'judul_buku' => 'Pemrograman Web dengan Laravel',
        'tanggal_pinjam' => '2026-12-01',
        'tanggal_kembali' => '2026-12-10',
        'status' => 'Dipinjam',
    ], $overrides);
}

test('guests cannot access peminjaman endpoints', function () {
    $this->get('/peminjaman')->assertRedirect('/login');
    $this->getJson('/peminjaman/data')->assertUnauthorized();
});

test('authenticated users can view the peminjaman page', function () {
    $this->actingAs(User::factory()->create())
        ->get('/peminjaman')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Peminjaman::index', false)
            ->where('statuses', Peminjaman::statuses()));
});

test('peminjaman data endpoint returns paginated json', function () {
    $user = User::factory()->create();

    Peminjaman::create(peminjamanPayload());
    Peminjaman::create(peminjamanPayload([
        'nama_peminjam' => 'Siti Aminah',
        'status' => 'Dikembalikan',
    ]));

    $this->actingAs($user)
        ->getJson('/peminjaman/data?search=Siti')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.nama_peminjam', 'Siti Aminah');
});

test('peminjaman validation returns 422 json errors', function () {
    $this->actingAs(User::factory()->create())
        ->postJson('/peminjaman', [])
        ->assertStatus(422)
        ->assertJsonValidationErrors([
            'nama_peminjam',
            'judul_buku',
            'tanggal_pinjam',
            'tanggal_kembali',
            'status',
            'bukti',
        ]);
});

test('peminjaman rejects unsupported or oversized files', function () {
    Storage::fake('public');

    $this->actingAs(User::factory()->create())
        ->postJson('/peminjaman', peminjamanPayload([
            'bukti' => UploadedFile::fake()->create('bukti.txt', 10, 'text/plain'),
        ]))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['bukti']);

    $this->actingAs(User::factory()->create())
        ->postJson('/peminjaman', peminjamanPayload([
            'bukti' => UploadedFile::fake()->create('bukti.pdf', 3000, 'application/pdf'),
        ]))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['bukti']);
});

test('any authenticated user can create a peminjaman with bukti', function () {
    Storage::fake('public');

    $response = $this->actingAs(User::factory()->create())
        ->postJson('/peminjaman', peminjamanPayload([
            'bukti' => UploadedFile::fake()->create('bukti.pdf', 500, 'application/pdf'),
        ]));

    $response->assertCreated()
        ->assertJsonPath('data.nama_peminjam', 'Budi Santoso');

    $peminjaman = Peminjaman::firstOrFail();

    expect($peminjaman->bukti_nama)->toBe('bukti.pdf');
    Storage::disk('public')->assertExists($peminjaman->bukti);

    $this->get($response->json('data.bukti_url'))->assertOk();
});

test('editing replaces the old bukti and deleting removes it from storage', function () {
    Storage::fake('public');

    $user = User::factory()->create();

    $this->actingAs($user)->postJson('/peminjaman', peminjamanPayload([
        'bukti' => UploadedFile::fake()->create('lama.pdf', 100, 'application/pdf'),
    ]));

    $peminjaman = Peminjaman::firstOrFail();
    $oldPath = $peminjaman->bukti;
    Storage::disk('public')->assertExists($oldPath);

    $this->actingAs($user)->putJson("/peminjaman/{$peminjaman->id}", peminjamanPayload([
        'status' => 'Dikembalikan',
        'bukti' => UploadedFile::fake()->create('baru.png', 10, 'image/png'),
    ]))->assertOk()
        ->assertJsonPath('data.status', 'Dikembalikan');

    $peminjaman->refresh();

    expect($peminjaman->bukti_nama)->toBe('baru.png');
    expect($peminjaman->bukti)->not->toBe($oldPath);

    Storage::disk('public')->assertMissing($oldPath);
    Storage::disk('public')->assertExists($peminjaman->bukti);

    $this->actingAs($user)->deleteJson("/peminjaman/{$peminjaman->id}")->assertOk();

    $this->assertDatabaseMissing('peminjamans', ['id' => $peminjaman->id]);
    Storage::disk('public')->assertMissing($peminjaman->bukti);
});

test('updating without a new file keeps the existing bukti', function () {
    Storage::fake('public');

    $user = User::factory()->create();

    $this->actingAs($user)->postJson('/peminjaman', peminjamanPayload([
        'bukti' => UploadedFile::fake()->create('bukti.jpg', 10, 'image/jpeg'),
    ]));

    $peminjaman = Peminjaman::firstOrFail();
    $path = $peminjaman->bukti;

    $this->actingAs($user)->putJson("/peminjaman/{$peminjaman->id}", peminjamanPayload([
        'nama_peminjam' => 'Nama Baru',
    ]))->assertOk();

    $peminjaman->refresh();

    expect($peminjaman->nama_peminjam)->toBe('Nama Baru');
    expect($peminjaman->bukti)->toBe($path);
    Storage::disk('public')->assertExists($path);
});
