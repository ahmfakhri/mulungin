<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    protected $table = 'bookings';

    protected $fillable = [
        'booking_code',
        'customer_id',
        'category_id',
        'batch_id',
        'address',
        'latitude',
        'longitude',
        'estimated_weight',
        'final_weight',
        'total_price',
        'photo_path',
        'notes',
        'status',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'estimated_weight' => 'float',
        'final_weight' => 'float',
        'total_price' => 'float',
    ];

    // Relasi ke User (Customer)
    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    // Relasi ke Kategori Sampah
    public function category()
    {
        return $this->belongsTo(WasteCategory::class, 'category_id');
    }

    public function batch()
    {
    return $this->belongsTo(Batch::class, 'batch_id');
    }
}