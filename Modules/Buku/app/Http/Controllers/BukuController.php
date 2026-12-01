<?php

namespace Modules\Buku\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Buku\Http\Requests\BukuRequest;
use Modules\Buku\Models\Buku;

class BukuController extends Controller
{
    /**
     * Daftar buku dengan pencarian dan pagination. Dapat dilihat semua role.
     */
    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString();

        $bukus = Buku::query()
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('judul', 'like', "%{$search}%")
                        ->orWhere('penulis', 'like', "%{$search}%")
                        ->orWhere('penerbit', 'like', "%{$search}%");
                });
            })
            ->orderBy('judul')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Buku $buku) => [
                'id' => $buku->id,
                'judul' => $buku->judul,
                'penulis' => $buku->penulis,
                'penerbit' => $buku->penerbit,
                'tahun_terbit' => $buku->tahun_terbit,
                'stok' => $buku->stok,
                'created_at' => $buku->created_at?->translatedFormat('d M Y'),
            ]);

        return Inertia::render('Buku::index', [
            'bukus' => $bukus,
            'filters' => [
                'search' => $search,
            ],
            'canManage' => $request->user()->isAdmin(),
        ]);
    }

    /**
     * Form tambah buku (khusus admin).
     */
    public function create(): Response
    {
        return Inertia::render('Buku::create');
    }

    /**
     * Simpan buku baru.
     */
    public function store(BukuRequest $request): RedirectResponse
    {
        Buku::create($request->validated());

        return redirect()->route('buku.index')->with('success', 'Buku berhasil ditambahkan.');
    }

    /**
     * Form edit buku (khusus admin).
     */
    public function edit(Buku $buku): Response
    {
        return Inertia::render('Buku::edit', [
            'buku' => [
                'id' => $buku->id,
                'judul' => $buku->judul,
                'penulis' => $buku->penulis,
                'penerbit' => $buku->penerbit,
                'tahun_terbit' => $buku->tahun_terbit,
                'stok' => $buku->stok,
            ],
        ]);
    }

    /**
     * Perbarui data buku.
     */
    public function update(BukuRequest $request, Buku $buku): RedirectResponse
    {
        $buku->update($request->validated());

        return redirect()->route('buku.index')->with('success', 'Buku berhasil diperbarui.');
    }

    /**
     * Hapus data buku.
     */
    public function destroy(Buku $buku): RedirectResponse
    {
        $buku->delete();

        return redirect()->route('buku.index')->with('success', 'Buku berhasil dihapus.');
    }
}
