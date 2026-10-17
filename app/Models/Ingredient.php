<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Owned by the Stock Levels module. Shared with Expiry (batches) and,
 * later, Supplier Orders (order items).
 */
class Ingredient extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'category_id', 'unit', 'quantity', 'reorder_level'];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'reorder_level' => 'decimal:2',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function expiryRecords(): HasMany
    {
        return $this->hasMany(ExpiryRecord::class);
    }
}
