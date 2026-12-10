<?php

namespace App\Models;

use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentText extends Model
{
    /** @use HasFactory<\Database\Factories\DocumentTextFactory> */
    use HasFactory;
    use HasPublicId;

    protected $fillable = [
        'document_file_id',
        'page_no',
        'content',
    ];

    protected function casts(): array
    {
        return [];
    }

    public function documentFile(): BelongsTo
    {
        return $this->belongsTo(DocumentFile::class);
    }
}