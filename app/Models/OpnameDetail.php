<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OpnameDetail extends Model
{
    protected $table = 'opname_detail';

    protected $primaryKey = 'id_opname_detail';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'id_opname',
        'id_unit',
        'status_scan',
        'lokasi_ditemukan',
        'waktu_scan',
        'catatan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'waktu_scan' => 'datetime',
        ];
    }

    public function opname(): BelongsTo
    {
        return $this->belongsTo(Opname::class, 'id_opname', 'id_opname');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(AlatUnit::class, 'id_unit', 'id_unit');
    }
}
