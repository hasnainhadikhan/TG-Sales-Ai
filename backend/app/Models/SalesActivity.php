<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalesActivity extends Model
{
    protected $guarded = [];

    protected $casts = [
        'activity_date' => 'datetime',
    ];
}
