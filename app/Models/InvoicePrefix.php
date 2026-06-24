<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoicePrefix extends Model
{
    protected $fillable = ['company_id', 'prefix', 'is_default'];

    protected $casts = [
        'is_default' => 'boolean',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}