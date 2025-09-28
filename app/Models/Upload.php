<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Upload extends Model
{
    use HasFactory;

    protected $fillable = [
        'filename',
        'original_filename',
        'mime_type',
        'size',
        'checksum',
        'metadata',
        'status',
        'upload_session_id',
        'total_chunks',
        'uploaded_chunks',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function images()
    {
        return $this->hasMany(Image::class);
    }

    public function users()
    {
        return $this->hasMany(User::class, 'primary_image_id');
    }

    public function isCompleted()
    {
        return $this->uploaded_chunks >= $this->total_chunks;
    }
}
