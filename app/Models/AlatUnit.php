<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AlatUnit extends Model
{
    protected $table = 'alat_unit';

    protected $primaryKey = 'id_unit';

    public const CREATED_AT = 'created_at';
    public const UPDATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'id_alat',
        'kode_aset',
        'nomor_seri',
        'kode_kelompok',
        'lokasi',
        'tahun_perolehan',
        'kondisi',
        'status_unit',
        'foto_awal',
        'label_terverifikasi',
        'verified_at',
        'verified_by',
        'catatan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tahun_perolehan' => 'integer',
            'label_terverifikasi' => 'boolean',
            'verified_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function alat(): BelongsTo
    {
        return $this->belongsTo(Alat::class, 'id_alat', 'id_alat');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by', 'id_user');
    }

    public function opnameDetails(): HasMany
    {
        return $this->hasMany(OpnameDetail::class, 'id_unit', 'id_unit');
    }

    public function peminjamanUnits(): HasMany
    {
        return $this->hasMany(PeminjamanUnit::class, 'id_unit', 'id_unit');
    }
}
