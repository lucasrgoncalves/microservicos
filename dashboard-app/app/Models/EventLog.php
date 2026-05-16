<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Log of all events processed by this consumer.
 */
class EventLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_type',
        'source',
        'payload',
        'processed_at',
    ];

    protected $casts = [
        'payload'      => 'array',
        'processed_at' => 'datetime',
    ];
}
