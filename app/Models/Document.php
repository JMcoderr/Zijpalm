<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Document extends Model
{
    public const MAX_UPLOAD_MB = 50;

    protected $fillable = ['original_name', 'path', 'category', 'folder_path', 'size', 'user_id'];

    protected $casts = ['size' => 'integer'];

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }
}