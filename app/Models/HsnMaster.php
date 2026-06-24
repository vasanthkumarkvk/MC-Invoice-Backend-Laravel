<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HsnMaster extends Model
{
    protected $table = 'hsn_master';
    public $timestamps = false; // since your table has no created_at/updated_at

    protected $fillable = ['hsn_code', 'description', 'gst_rate'];
}