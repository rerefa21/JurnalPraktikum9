<?php

namespace Modules\Peminjaman\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Peminjaman extends Model
{
    use HasFactory;

    /**
     * Nama tabel (bentuk jamak bahasa Indonesia bukan "peminjamen").
     *
     * @var string
     */
    protected $table = 'peminjamans';

    public const STATUS_DIPINJAM = 'Dipinjam';

    public const STATUS_DIKEMBALIKAN = 'Dikembalikan';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'nama_peminjam',
        'judul_buku',
        'tanggal_pinjam',
        'tanggal_kembali',
        'status',
        'bukti',
        'bukti_nama',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'tanggal_pinjam' => 'date:Y-m-d',
        'tanggal_kembali' => 'date:Y-m-d',
    ];

    /**
     * Daftar status yang tersedia.
     *
     * @return array<int, string>
     */
    public static function statuses(): array
    {
        return [self::STATUS_DIPINJAM, self::STATUS_DIKEMBALIKAN];
    }
}
