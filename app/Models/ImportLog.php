<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ImportLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',
        'filename',
        'total_rows',
        'imported_rows',
        'updated_rows',
        'invalid_rows',
        'duplicate_rows',
        'errors',
        'status',
    ];

    protected $casts = [
        'errors' => 'array',
    ];
}
