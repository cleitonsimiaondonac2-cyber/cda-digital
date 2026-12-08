<?php

namespace App\Models;

use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentAccessGrant extends Model
{
    /** @use HasFactory<\Database\Factories\DocumentAccessGrantFactory> */
    use HasFactory;
    use HasPublicId;

    protected $fillable = [
        'document_id',
        'grantee_type',
        'grantee_id',
        'permission',
        'granted_at',
        'expires_at',
        'granted_by',
    ];

    protected function casts(): array
    {
        return [
            'granted_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function grantedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }
}