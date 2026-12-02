<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Alat extends Model
{
    protected $table = 'alat';

    protected $primaryKey = 'id_alat';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'id_kategori',
        'kode_alat',
        'barcode',
        'kode_prefix',
        'tingkat_pelabelan',
        'nama_alat',
        'stok',
        'kondisi',
        'keterangan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stok' => 'integer',
        ];
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'id_kategori', 'id_kategori');
    }

    public function prefixInfo(): BelongsTo
    {
        return $this->belongsTo(KodeAsetCounter::class, 'kode_prefix', 'prefix');
    }

    public function units(): HasMany
    {
        return $this->hasMany(AlatUnit::class, 'id_alat', 'id_alat');
    }

    public function peminjaman(): HasMany
    {
        return $this->hasMany(Peminjaman::class, 'id_alat', 'id_alat');
    }
}
