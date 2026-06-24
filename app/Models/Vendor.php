<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vendor extends Model
{
    protected $fillable = [
        'company_id', 'name', 'mobile', 'email', 'gstin', 'address',
        'bank_name', 'account_number', 'ifsc_code', 'branch', 'upi_id'
    ];
  protected $casts = [
        'type' => 'string',
    ];
    public function purchaseItems()
    {
        return $this->hasMany(PurchaseItem::class);
    }
}


