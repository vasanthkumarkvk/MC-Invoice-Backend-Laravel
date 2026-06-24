<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Quotation extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id', 'user_id', 'customer_id', 'quotation_number',
        'quotation_date', 'validity_date', 'reference', 'status',
        'subtotal', 'gst_amount', 'discount_amount', 'adjustment_amount',
        'total_amount', 'round_off', 'notes', 'terms'
    ];

    protected $casts = [
        'quotation_date' => 'date',
        'validity_date' => 'date',
        'round_off' => 'boolean',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function items()
    {
        return $this->hasMany(QuotationItem::class);
    }
}