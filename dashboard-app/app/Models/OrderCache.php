<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Local cache of orders fetched from the Orders Service.
 */
class OrderCache extends Model
{
    use HasFactory;

    protected $table = 'orders_cache';

    protected $fillable = [
        'remote_id',
        'user_id',
        'product',
        'total',
        'status',
    ];

    protected $casts = [
        'total' => 'decimal:2',
    ];
}
