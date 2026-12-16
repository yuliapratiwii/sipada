<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    protected $table = 'audit_log';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'aksi',
        'entitas',
        'entitas_id',
        'detail',
        'ip',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'detail' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public static function record(string $aksi, string $entitas, ?int $entitasId = null, array $detail = [], ?int $userId = null, ?string $ip = null): void
    {
        static::query()->create([
            'user_id' => $userId ?? auth()->id(),
            'aksi' => $aksi,
            'entitas' => $entitas,
            'entitas_id' => $entitasId,
            'detail' => $detail,
            'ip' => $ip ?? (app()->runningInConsole() ? '127.0.0.1' : request()?->ip()),
            'created_at' => now(),
        ]);
    }
}
