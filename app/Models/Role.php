<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    public const LEVEL_SUPER_ADMIN = 5;
    public const LEVEL_ADMIN = 4;
    public const LEVEL_MANAGER = 3;
    public const LEVEL_EDITOR = 2;
    public const LEVEL_VIEWER = 1;

    protected $fillable = [
        'name',
        'name_bn',
        'sort_order',
    ];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function permissions()
    {
        return $this->belongsToMany(Permission::class, 'role_permission')->withTimestamps();
    }

    public function getDisplayNameAttribute(): string
    {
        return trim(($this->name_bn && app()->getLocale() === 'bn' ? $this->name_bn : $this->name));
    }

    public function hierarchyLevel(): int
    {
        return match (preg_replace('/[^a-z]/', '', strtolower(trim($this->name)))) {
            'superadmin', 'superadministrator' => self::LEVEL_SUPER_ADMIN,
            'admin', 'administrator' => self::LEVEL_ADMIN,
            'manager' => self::LEVEL_MANAGER,
            'editor' => self::LEVEL_EDITOR,
            'viewer' => self::LEVEL_VIEWER,
            default => 0,
        };
    }
}
