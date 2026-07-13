<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountInvoice extends Model
{
    protected $guarded = [];

    protected $casts = [
        'issue_date' => 'date',
        'due_date' => 'date',
        'amount' => 'decimal:2',
    ];
}
