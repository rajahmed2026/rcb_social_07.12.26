<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class User extends Model
{
    protected $fillable = [
        'name',
        'email',
        'password',
        'avatar',
        'role_id',
        'manager_id',
        'is_active',
    ];

    protected $hidden = [
        'password',
    ];

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function permissions()
    {
        return $this->belongsToMany(Permission::class, 'user_permission')->withTimestamps();
    }

    public function manager()
    {
        return $this->belongsTo(self::class, 'manager_id');
    }

    public function managedUsers()
    {
        return $this->hasMany(self::class, 'manager_id');
    }

    public function hierarchyLevel(): int
    {
        return $this->role?->hierarchyLevel() ?? 0;
    }

    public function isSuperAdmin(): bool
    {
        return $this->hierarchyLevel() === Role::LEVEL_SUPER_ADMIN;
    }

    public function isViewer(): bool
    {
        return $this->hierarchyLevel() <= Role::LEVEL_VIEWER;
    }

    public function canViewUser(self $subject): bool
    {
        if ($this->isSuperAdmin() || $this->is($subject)) {
            return true;
        }

        return $subject->hierarchyLevel() < $this->hierarchyLevel();
    }

    public function canManageUser(self $subject): bool
    {
        if ($this->is($subject)) {
            return false;
        }

        if ($this->isSuperAdmin()) {
            return true;
        }

        return $subject->hierarchyLevel() < $this->hierarchyLevel();
    }

    public function canCreateManagedUsers(): bool
    {
        return $this->isSuperAdmin() || $this->hierarchyLevel() > Role::LEVEL_VIEWER;
    }

    public function effectivePermissionIds(): Collection
    {
        $direct = $this->permissions()->pluck('permissions.id');
        $role = $this->role?->permissions()->pluck('permissions.id') ?? collect();

        return $direct->merge($role)->unique()->values();
    }

    public function hasPermission(string $slug): bool
    {
        return $this->permissions()->where('slug', $slug)->exists()
            || (bool) $this->role?->permissions()->where('slug', $slug)->exists();
    }
}
