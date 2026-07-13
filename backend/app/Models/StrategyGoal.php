<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StrategyGoal extends Model
{
    protected $guarded = [];

    protected $casts = [
        'target_date' => 'date',
        'progress' => 'integer',
    ];
}
