<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id', 'user_id', 'customer_id', 'invoice_number', 'invoice_date',
        'due_date', 'status', 'type', 'subtotal', 'gst_amount', 'discount_amount',
        'adjustment_amount', 'total_amount', 'round_off', 'tds_applicable', 'tds_rate',
        'tds_amount', 'tcs_applicable', 'tcs_rate', 'tcs_amount', 'rcm_applicable',
        'notes', 'terms_conditions', 'attachment'
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'due_date' => 'date',
        'round_off' => 'boolean',
        'tds_applicable' => 'boolean',
        'tcs_applicable' => 'boolean',
        'rcm_applicable' => 'boolean',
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
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    // Calculate balance due dynamically
    public function getBalanceDueAttribute()
    {
        $paid = $this->payments()->sum('amount');
        return $this->total_amount - $paid;
    }
}