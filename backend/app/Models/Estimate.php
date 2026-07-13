<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Estimate extends Model
{
    protected $guarded = [];

    protected $casts = [
        'line_items' => 'array',
    ];
}
