<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogAktivitas extends Model
{
    protected $table = 'log_aktivitas';

    protected $primaryKey = 'id_log';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'id_user',
        'aktivitas',
        'keterangan',
        'waktu',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'waktu' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public static function catat(?int $idUser, string $aktivitas, ?string $keterangan = null): void
    {
        static::create([
            'id_user' => $idUser,
            'aktivitas' => $aktivitas,
            'keterangan' => $keterangan,
            'waktu' => now(),
        ]);
    }
}
