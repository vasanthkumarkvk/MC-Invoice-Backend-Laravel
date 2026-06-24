<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id', 'type', 'name', 'sku', 'hsn_sac_code', 'category',
        'selling_price', 'purchase_price', 'unit', 'gst_rate',
        'opening_stock', 'low_stock_alert', 'description', 'image'
    ];

    protected $casts = [
        'selling_price' => 'decimal:2',
        'purchase_price' => 'decimal:2',
        'gst_rate' => 'decimal:2',
        'opening_stock' => 'integer',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }


    // app/Models/Product.php (add inside class)

public function purchaseItems()
{
    return $this->hasMany(PurchaseItem::class);
}

// Optional: prevent deletion via model boot (controller also checks)
protected static function booted()
{
    static::deleting(function ($product) {
        if ($product->purchaseItems()->exists()) {
            throw new \Exception('Cannot delete product because it has purchase history (stock exists).');
        }
    });
}



}