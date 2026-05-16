<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Local cache of users fetched from the Users Service.
 */
class UserCache extends Model
{
    use HasFactory;

    protected $table = 'users_cache';

    protected $fillable = [
        'remote_id',
        'name',
        'email',
    ];
}
