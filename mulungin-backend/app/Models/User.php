<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;

    protected $table = 'users';

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'is_active',
        'address',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public $timestamps = true;

    public function bookings()
    {
        return $this->hasMany(Booking::class, 'customer_id');
    }

    public function collectedBatches()
    {
        return $this->hasMany(Batch::class, 'collector_id');
    }
}
