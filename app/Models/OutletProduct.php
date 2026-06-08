<?php

namespace App\Models;

use App\Traits\HasOutlet;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OutletProduct extends Model
{
    use HasOutlet;

    protected $fillable = [
        'outlet_id',
        'product_id',
        'stock',
        'cost_price',
        'selling_price',
        'low_stock_threshold',
    ];

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
