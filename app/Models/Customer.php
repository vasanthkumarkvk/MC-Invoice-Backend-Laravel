<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id', 'name', 'mobile', 'email', 'gstin',
        'billing_address', 'city', 'state', 'pincode',
        'opening_balance', 'profile_image', 'pan', 'price_list',
        'debit_limit', 'tags', 'notes', 'cc_emails', 'default_due_days',
        'bank_name', 'account_number', 'ifsc_code', 'branch', 'upi_id',
    ];

    protected $casts = [
        'opening_balance' => 'decimal:2',
        'debit_limit' => 'decimal:2',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}