<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MediaAsset extends Model
{
    protected $fillable = ['company_id', 'media_folder_id', 'uploaded_by', 'title', 'original_name', 'file_name', 'disk', 'path', 'mime_type', 'extension', 'type', 'size', 'width', 'height', 'duration', 'metadata', 'is_active'];
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'is_active' => 'boolean',
            'checksum_verified_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getUrlAttribute(): string
    {
        return route('admin.media-assets.stream', $this->id);
    }
    
    public function folder(): BelongsTo
    {
        return $this->belongsTo(MediaFolder::class, 'media_folder_id');
    }

    public function getSizeFormattedAttribute(): string
    {
        return self::formatSize((int) $this->size);
    }

    public static function formatSize(int $bytes): string
    {
        if ($bytes >= Company::BYTES_PER_GB) {
            return number_format($bytes / Company::BYTES_PER_GB, 2) . ' GB';
        }

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        }

        return $bytes . ' B';
    }

    public function scopeForCompany($query, ?int $companyId)
    {
        if ($companyId === null) {
            return $query;
        }

        return $query->where('company_id', $companyId);
    }
}
