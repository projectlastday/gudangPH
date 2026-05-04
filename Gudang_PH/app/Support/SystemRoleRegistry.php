<?php

namespace App\Support;

use App\Models\Role;
use Illuminate\Support\Facades\Schema;

class SystemRoleRegistry
{
    public static function baseRoles(): array
    {
        return [
            'admin' => 'Admin',
            'manager' => 'Manager',
            'teacher' => 'Guru',
        ];
    }

    public static function labels(): array
    {
        if (! Schema::hasTable('roles')) {
            return self::baseRoles();
        }

        $roles = Role::query()
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get(['slug', 'name'])
            ->pluck('name', 'slug')
            ->all();

        return $roles !== [] ? $roles : self::baseRoles();
    }

    public static function exists(string $slug): bool
    {
        if (! Schema::hasTable('roles')) {
            return array_key_exists($slug, self::baseRoles());
        }

        return Role::query()->where('slug', $slug)->exists();
    }

    public static function isSystem(string $slug): bool
    {
        if (! Schema::hasTable('roles')) {
            return array_key_exists($slug, self::baseRoles());
        }

        return (bool) Role::query()->where('slug', $slug)->value('is_system');
    }

    public static function label(string $slug): string
    {
        return self::labels()[$slug] ?? ucfirst(str_replace(['-', '_'], ' ', $slug));
    }
}
