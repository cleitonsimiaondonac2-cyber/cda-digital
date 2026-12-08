<?php

namespace App\Models;

use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentFile extends Model
{
    /** @use HasFactory<\Database\Factories\DocumentFileFactory> */
    use HasFactory;
    use HasPublicId;

    protected $fillable = [
        'document_version_id',
        'storage_key',
        'checksum_sha256',
        'mime_type',
        'size_bytes',
        'page_count',
        'original_filename',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'page_count' => 'integer',
        ];
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(DocumentVersion::class, 'document_version_id');
    }

    public function ocrJobs(): HasMany
    {
        return $this->hasMany(OcrJob::class, 'document_file_id');
    }

    public function texts(): HasMany
    {
        return $this->hasMany(DocumentText::class, 'document_file_id');
    }
}