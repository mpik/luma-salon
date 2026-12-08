<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'action', 'entity', 'entity_id', 'details', 'ip_address'];

    protected function casts(): array
    {
        return ['details' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Record an action by the current user. */
    public static function record(string $action, Model|string $entity, array $details = []): void
    {
        static::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'entity' => is_string($entity) ? $entity : class_basename($entity),
            'entity_id' => is_string($entity) ? null : $entity->getKey(),
            'details' => $details ?: null,
            'ip_address' => request()->ip(),
        ]);
    }
}
