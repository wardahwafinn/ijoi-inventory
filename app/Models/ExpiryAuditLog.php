<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Audit log entry: who changed which expiry record, how, and when.
 */
class ExpiryAuditLog extends Model
{
    // Entries are written once and never updated.
    public const UPDATED_AT = null;

    public const ACTIONS = ['created' => 'Created', 'updated' => 'Updated', 'deleted' => 'Deleted'];

    /** Readable names for the fields shown in the "details" column. */
    public const FIELD_LABELS = [
        'ingredient_id' => 'Product', 'batch_number' => 'Batch number', 'quantity' => 'Quantity',
        'unit' => 'Unit', 'received_date' => 'Received date', 'expiry_date' => 'Expiry date',
        'storage_location' => 'Storage location', 'inventory_status' => 'Inventory status', 'notes' => 'Notes',
    ];

    protected $fillable = ['expiry_record_id', 'batch_number', 'user_id', 'action', 'details'];

    protected function casts(): array
    {
        return ['details' => 'array', 'created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function record(): BelongsTo
    {
        return $this->belongsTo(ExpiryRecord::class, 'expiry_record_id');
    }

    /** Save one entry. For updates, $details is {"field": [old, new]}. */
    public static function write(string $action, ExpiryRecord $record, User $user, ?array $details = null): self
    {
        return self::create([
            'expiry_record_id' => $action === 'deleted' ? null : $record->id,
            'batch_number' => $record->batch_number,
            'user_id' => $user->id,
            'action' => $action,
            'details' => $details,
        ]);
    }

    public function actionLabel(): string
    {
        return self::ACTIONS[$this->action] ?? ucfirst($this->action);
    }

    /** "Inventory status: Active → Discarded; Quantity: 4 → 2.5" */
    public function changesLabel(): string
    {
        if (empty($this->details)) {
            return '—';
        }

        return collect($this->details)
            ->map(fn ($pair, $field) => (self::FIELD_LABELS[$field] ?? $field).': '.($pair[0] ?? '—').' → '.($pair[1] ?? '—'))
            ->implode('; ');
    }
}
