<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseItem extends Model
{
    protected $table = 'purchase_items';

    protected $fillable = [
        'company_id', 'product_id', 'vendor_id', 'quantity',
        'remaining_quantity', 'cost_price', 'purchase_date'
    ];

    protected $casts = [
        'purchase_date' => 'date:Y-m-d',
        'cost_price' => 'decimal:2',
        'quantity' => 'integer',
        'remaining_quantity' => 'integer',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }
}