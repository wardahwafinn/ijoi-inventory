<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryReport extends Model
{
    protected $fillable = [
        'report_name',
        'report_type',
        'category_id',
        'date_from',
        'date_to',
        'include_current_stock',
        'include_low_stock',
        'include_expiry',
        'include_supplier_orders',
        'created_by',
        'report_data',
    ];

    protected $casts = [
        'date_from' => 'date',
        'date_to' => 'date',
        'include_current_stock' => 'boolean',
        'include_low_stock' => 'boolean',
        'include_expiry' => 'boolean',
        'include_supplier_orders' => 'boolean',
        'report_data' => 'array',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
