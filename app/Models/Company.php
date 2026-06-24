<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'mobile', 'email', 'gstin', 'pan', 'address',
        'city', 'state', 'pincode', 'country', 'website',
        'logo', 'max_users', 'status'
    ];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function canAddUser()
    {
        return $this->users()->count() < $this->max_users;
    }


    public function invoicePrefixes()
{
    return $this->hasMany(InvoicePrefix::class);
}

public static function booted()
{
    static::created(function ($company) {
        // When a new company is created, add default "INV" prefix
        InvoicePrefix::create([
            'company_id' => $company->id,
            'prefix' => 'INV',
            'is_default' => true,
        ]);
    });
}

    
}