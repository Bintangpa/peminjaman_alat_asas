<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Peminjaman extends Model
{
    protected $table = 'peminjaman';

    protected $primaryKey = 'id_peminjaman';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'id_user',
        'id_alat',
        'id_petugas',
        'jumlah',
        'tgl_pengajuan',
        'tgl_pinjam',
        'tgl_kembali_rencana',
        'status',
        'catatan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'tgl_pengajuan' => 'datetime',
            'tgl_pinjam' => 'date',
            'tgl_kembali_rencana' => 'date',
        ];
    }

    public function peminjam(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_petugas', 'id_user');
    }

    public function alat(): BelongsTo
    {
        return $this->belongsTo(Alat::class, 'id_alat', 'id_alat');
    }

    public function pengembalian(): HasOne
    {
        return $this->hasOne(Pengembalian::class, 'id_peminjaman', 'id_peminjaman');
    }

    public function peminjamanUnits(): HasMany
    {
        return $this->hasMany(PeminjamanUnit::class, 'id_peminjaman', 'id_peminjaman');
    }

    public function units(): BelongsToMany
    {
        return $this->belongsToMany(AlatUnit::class, 'peminjaman_unit', 'id_peminjaman', 'id_unit')
            ->withPivot(['kondisi_kembali', 'catatan', 'created_at']);
    }
}
