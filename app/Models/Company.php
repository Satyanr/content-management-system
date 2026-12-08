<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    public const BYTES_PER_GB = 1_073_741_824;

    public const DEFAULT_STORAGE_LIMIT_GB = 5;

    protected $attributes = [
        'storage_limit_bytes' => self::DEFAULT_STORAGE_LIMIT_GB * self::BYTES_PER_GB,
    ];

    protected $fillable = ['name', 'code', 'email', 'phone', 'is_active', 'storage_limit_bytes'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'storage_limit_bytes' => 'integer',
        ];
    }

    public function devices(): HasMany { return $this->hasMany(Device::class); }
    public function deviceGroups(): HasMany { return $this->hasMany(DeviceGroup::class); }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    public function playlists(): HasMany
    {
        return $this->hasMany(Playlist::class);
    }

    public function mediaAssets(): HasMany
    {
        return $this->hasMany(MediaAsset::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
