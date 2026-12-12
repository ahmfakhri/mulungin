<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WasteCategory extends Model
{
    protected $table = 'waste_categories';

    protected $fillable = [
        'name',
        'unit',
        'price_per_unit',
        'description',
        'is_active',
    ];

    protected $casts = [
        'price_per_unit' => 'float',
        'is_active' => 'boolean',
    ];
}