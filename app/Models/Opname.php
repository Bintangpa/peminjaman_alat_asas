<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Opname extends Model
{
    protected $table = 'opname';

    protected $primaryKey = 'id_opname';

    public const CREATED_AT = 'created_at';
    public const UPDATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'kode_opname',
        'lokasi',
        'id_petugas',
        'tgl_opname',
        'status',
        'catatan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tgl_opname' => 'date',
            'created_at' => 'datetime',
        ];
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_petugas', 'id_user');
    }

    public function details(): HasMany
    {
        return $this->hasMany(OpnameDetail::class, 'id_opname', 'id_opname');
    }
}
