<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class KodeAsetCounter extends Model
{
    protected $table = 'kode_aset_counter';

    protected $primaryKey = 'prefix';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'prefix',
        'nama_jenis',
        'ukuran_label',
        'penempatan_label',
        'last_number',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_number' => 'integer',
        ];
    }

    public function alat(): HasMany
    {
        return $this->hasMany(Alat::class, 'kode_prefix', 'prefix');
    }

    /**
     * Atomically generate the next monotonic asset code (e.g. PC-0007).
     * Numbers are never reused even if units are deleted.
     */
    public static function nextKodeAset(string $prefix): string
    {
        $prefix = strtoupper(trim($prefix));

        return DB::transaction(function () use ($prefix): string {
            $counter = static::where('prefix', $prefix)->lockForUpdate()->firstOrFail();
            $nextNumber = $counter->last_number + 1;

            // Ensure monotonicity even if manual rows exist above last_number.
            $existingMax = (int) AlatUnit::where('kode_aset', 'like', $prefix . '-%')
                ->selectRaw("COALESCE(MAX(CAST(SUBSTRING_INDEX(kode_aset, '-', -1) AS UNSIGNED)), 0) AS max_num")
                ->value('max_num');

            if ($existingMax >= $nextNumber) {
                $nextNumber = $existingMax + 1;
            }

            $counter->update(['last_number' => $nextNumber]);

            return sprintf('%s-%04d', $prefix, $nextNumber);
        });
    }
}
