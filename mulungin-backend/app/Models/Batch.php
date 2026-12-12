<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Batch extends Model
{
    protected $table = 'batches';

    protected $fillable = [
        'batch_code',
        'collector_id',
        'status',
        'scheduled_date',
    ];

    public function collector()
    {
        return $this->belongsTo(User::class, 'collector_id');
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class, 'batch_id');
    }
}