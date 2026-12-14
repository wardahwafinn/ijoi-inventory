<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A batch of a perishable ingredient and its expiry date.
 *
 * Expiry status is calculated, never stored:
 *   expired     = expiry date is before today
 *   near_expiry = 0 to NEAR_EXPIRY_DAYS days left (today counts as 0)
 *   fresh       = more than NEAR_EXPIRY_DAYS days left
 */
class ExpiryRecord extends Model
{
    use HasFactory;

    public const NEAR_EXPIRY_DAYS = 3;

    public const UNITS = ['kg', 'g', 'L', 'ml', 'pcs', 'pack'];

    public const STORAGE_LOCATIONS = ['Chiller', 'Freezer', 'Dry store', 'Pantry'];

    public const INVENTORY_STATUSES = ['active' => 'Active', 'used' => 'Used up', 'discarded' => 'Discarded'];

    public const EXPIRY_STATUSES = ['expired' => 'Expired', 'near_expiry' => 'Near Expiry', 'fresh' => 'Fresh'];

    protected $fillable = [
        'ingredient_id', 'batch_number', 'quantity', 'unit', 'received_date', 'expiry_date',
        'storage_location', 'inventory_status', 'notes', 'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'received_date' => 'date',
            'expiry_date' => 'date',
        ];
    }

    // ---- Relationships -------------------------------------------------

    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(ExpiryAuditLog::class)->latest('id');
    }

    // ---- Query scopes (used by the list filter and the stat cards) -----

    public function scopeExpired(Builder $query): Builder
    {
        return $query->whereDate('expiry_date', '<', today());
    }

    public function scopeNearExpiry(Builder $query): Builder
    {
        return $query->whereDate('expiry_date', '>=', today())
            ->whereDate('expiry_date', '<=', today()->addDays(self::NEAR_EXPIRY_DAYS));
    }

    public function scopeFreshStock(Builder $query): Builder
    {
        return $query->whereDate('expiry_date', '>', today()->addDays(self::NEAR_EXPIRY_DAYS));
    }

    public function scopeWithExpiryStatus(Builder $query, ?string $status): Builder
    {
        return match ($status) {
            'expired' => $query->expired(),
            'near_expiry' => $query->nearExpiry(),
            'fresh' => $query->freshStock(),
            default => $query,
        };
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        $like = '%'.mb_strtolower(trim($term)).'%';

        return $query->where(function (Builder $q) use ($like) {
            $q->whereRaw('LOWER(batch_number) LIKE ?', [$like])
                ->orWhereHas('ingredient', fn (Builder $i) => $i->whereRaw('LOWER(name) LIKE ?', [$like]));
        });
    }

    // ---- Calculated values ---------------------------------------------

    /** Days until expiry. Negative = already expired. */
    public function daysLeft(): int
    {
        return (int) today()->diffInDays($this->expiry_date, false);
    }

    public function expiryStatus(): string
    {
        $days = $this->daysLeft();

        return match (true) {
            $days < 0 => 'expired',
            $days <= self::NEAR_EXPIRY_DAYS => 'near_expiry',
            default => 'fresh',
        };
    }

    public function expiryStatusLabel(): string
    {
        return self::EXPIRY_STATUSES[$this->expiryStatus()];
    }

    /** Colour of the status chip: danger | warning | success */
    public function expiryTone(): string
    {
        return ['expired' => 'danger', 'near_expiry' => 'warning', 'fresh' => 'success'][$this->expiryStatus()];
    }

    public function daysLeftLabel(): string
    {
        $days = $this->daysLeft();

        if ($days === 0) {
            return 'Today';
        }

        return $days.' '.(abs($days) === 1 ? 'day' : 'days');
    }

    public function inventoryStatusLabel(): string
    {
        return self::INVENTORY_STATUSES[$this->inventory_status] ?? ucfirst($this->inventory_status);
    }

    /** "4 L", "12.5 kg" - drops pointless ".00". */
    public function quantityLabel(): string
    {
        return rtrim(rtrim(number_format((float) $this->quantity, 2, '.', ''), '0'), '.').' '.$this->unit;
    }

    /** Total shelf life (received -> expiry) in days, at least 1. */
    public function shelfLifeDays(): int
    {
        return max(1, (int) $this->received_date->diffInDays($this->expiry_date));
    }

    /** Days of shelf life already used, clamped to 0..total. */
    public function shelfLifeUsedDays(): int
    {
        $used = (int) $this->received_date->diffInDays(Carbon::today(), false);

        return min(max($used, 0), $this->shelfLifeDays());
    }
}
