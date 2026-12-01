<?php

namespace Modules\Peminjaman\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Peminjaman\Http\Requests\PeminjamanRequest;
use Modules\Peminjaman\Models\Peminjaman;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PeminjamanController extends Controller
{
    /**
     * Halaman React. Seluruh data diambil melalui fetch() ke endpoint JSON.
     */
    public function index(): Response
    {
        return Inertia::render('Peminjaman::index', [
            'statuses' => Peminjaman::statuses(),
        ]);
    }

    /**
     * Daftar peminjaman (JSON) dengan pencarian, filter status, dan pagination.
     */
    public function data(Request $request): JsonResponse
    {
        $search = $request->string('search')->trim()->toString();
        $status = $request->string('status')->trim()->toString();

        $paginator = Peminjaman::query()
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('nama_peminjam', 'like', "%{$search}%")
                        ->orWhere('judul_buku', 'like', "%{$search}%");
                });
            })
            ->when(in_array($status, Peminjaman::statuses(), true), fn (Builder $query) => $query->where('status', $status))
            ->orderByDesc('tanggal_pinjam')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return response()->json([
            'data' => $paginator->getCollection()->map(fn (Peminjaman $peminjaman) => $this->serialize($peminjaman))->values(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    /**
     * Simpan peminjaman baru beserta bukti unggahan.
     */
    public function store(PeminjamanRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $file = $request->file('bukti');

        $validated['bukti'] = $file->store('bukti-peminjaman', 'public');
        $validated['bukti_nama'] = $file->getClientOriginalName();

        $peminjaman = Peminjaman::create($validated);

        return response()->json([
            'message' => 'Data peminjaman berhasil ditambahkan.',
            'data' => $this->serialize($peminjaman),
        ], 201);
    }

    /**
     * Perbarui data peminjaman. Bukti lama diganti bila mengunggah berkas baru.
     */
    public function update(PeminjamanRequest $request, Peminjaman $peminjaman): JsonResponse
    {
        $validated = $request->validated();
        unset($validated['bukti']);

        if ($request->hasFile('bukti')) {
            if ($peminjaman->bukti && Storage::disk('public')->exists($peminjaman->bukti)) {
                Storage::disk('public')->delete($peminjaman->bukti);
            }

            $file = $request->file('bukti');
            $validated['bukti'] = $file->store('bukti-peminjaman', 'public');
            $validated['bukti_nama'] = $file->getClientOriginalName();
        }

        $peminjaman->update($validated);

        return response()->json([
            'message' => 'Data peminjaman berhasil diperbarui.',
            'data' => $this->serialize($peminjaman),
        ]);
    }

    /**
     * Hapus data peminjaman sekaligus berkas buktinya dari storage.
     */
    public function destroy(Peminjaman $peminjaman): JsonResponse
    {
        if ($peminjaman->bukti && Storage::disk('public')->exists($peminjaman->bukti)) {
            Storage::disk('public')->delete($peminjaman->bukti);
        }

        $peminjaman->delete();

        return response()->json([
            'message' => 'Data peminjaman berhasil dihapus.',
        ]);
    }

    /**
     * Buka kembali berkas bukti peminjaman melalui tautan.
     */
    public function bukti(Peminjaman $peminjaman): StreamedResponse
    {
        if (! $peminjaman->bukti || ! Storage::disk('public')->exists($peminjaman->bukti)) {
            abort(404, 'Berkas bukti tidak ditemukan.');
        }

        return Storage::disk('public')->response($peminjaman->bukti);
    }

    /**
     * Bentuk data yang dikirim ke React.
     *
     * @return array<string, mixed>
     */
    private function serialize(Peminjaman $peminjaman): array
    {
        return [
            'id' => $peminjaman->id,
            'nama_peminjam' => $peminjaman->nama_peminjam,
            'judul_buku' => $peminjaman->judul_buku,
            'tanggal_pinjam' => $peminjaman->tanggal_pinjam?->format('Y-m-d'),
            'tanggal_kembali' => $peminjaman->tanggal_kembali?->format('Y-m-d'),
            'status' => $peminjaman->status,
            'bukti_nama' => $peminjaman->bukti_nama,
            'bukti_url' => $peminjaman->bukti ? route('peminjaman.bukti', $peminjaman) : null,
            'created_at' => $peminjaman->created_at?->translatedFormat('d M Y H:i'),
        ];
    }
}
