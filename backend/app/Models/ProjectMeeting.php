<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectMeeting extends Model
{
    protected $guarded = [];

    protected $casts = [
        'attendees' => 'array',
        'action_items' => 'array',
    ];
}
