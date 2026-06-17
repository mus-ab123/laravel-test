<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Income extends Model
{
    use HasFactory;

    protected $fillable = [
        'external_id',
        'date',
        'raw_data',
    ];

    protected $casts = [
        'date' => 'datetime',
        'raw_data' => 'array',
    ];
}

