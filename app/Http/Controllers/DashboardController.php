<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Buku\Models\Buku;
use Modules\Peminjaman\Models\Peminjaman;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        return Inertia::render('dashboard', [
            'totalBuku' => Buku::count(),
            'totalStok' => (int) Buku::sum('stok'),
            'totalPeminjaman' => Peminjaman::count(),
            'totalDipinjam' => Peminjaman::where('status', Peminjaman::STATUS_DIPINJAM)->count(),
            'totalUsers' => $request->user()->isAdmin() ? User::count() : null,
        ]);
    }
}
