<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class ProductImage extends Model
{
    public const DISK = 'public';

    protected $fillable = [
        'path',
    ];

    public function url(): string
    {
        return Storage::disk(self::DISK)->url($this->path);
    }
}
