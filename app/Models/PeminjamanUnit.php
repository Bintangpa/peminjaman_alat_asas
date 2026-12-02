<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PeminjamanUnit extends Model
{
    protected $table = 'peminjaman_unit';

    protected $primaryKey = 'id_peminjaman_unit';

    public const CREATED_AT = 'created_at';
    public const UPDATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'id_peminjaman',
        'id_unit',
        'kondisi_kembali',
        'catatan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function peminjaman(): BelongsTo
    {
        return $this->belongsTo(Peminjaman::class, 'id_peminjaman', 'id_peminjaman');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(AlatUnit::class, 'id_unit', 'id_unit');
    }
}
