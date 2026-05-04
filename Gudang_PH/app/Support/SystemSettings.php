<?php

namespace App\Support;

use App\Models\RolePermission;
use App\Models\User;
use App\Models\WebsiteSetting;
use Illuminate\Support\Facades\Schema;

class SystemSettings
{
    private static ?WebsiteSetting $cachedSetting = null;

    /** @var array<string, array<string, bool>> */
    private static array $permissionCache = [];

    public static function setting(): ?WebsiteSetting
    {
        if (! Schema::hasTable('website_settings')) {
            return null;
        }

        if (self::$cachedSetting === null) {
            self::$cachedSetting = WebsiteSetting::query()->firstOrCreate(['id' => 1]);

            $updates = [];

            if (Schema::hasColumn('website_settings', 'system_name') && blank(self::$cachedSetting->system_name)) {
                $updates['system_name'] = 'Gudang PH';
            }

            if (Schema::hasColumn('website_settings', 'school_name') && blank(self::$cachedSetting->school_name)) {
                $updates['school_name'] = 'Sekolah Permata Harapan';
            }

            if (Schema::hasColumn('website_settings', 'ai_chat_enabled') && self::$cachedSetting->ai_chat_enabled === null) {
                $updates['ai_chat_enabled'] = true;
            }

            if (Schema::hasColumn('website_settings', 'google_login_enabled') && self::$cachedSetting->google_login_enabled === null) {
                $updates['google_login_enabled'] = true;
            }

            if (Schema::hasColumn('website_settings', 'otp_login_enabled') && self::$cachedSetting->otp_login_enabled === null) {
                $updates['otp_login_enabled'] = true;
            }

            if (Schema::hasColumn('website_settings', 'pdf_export_enabled') && self::$cachedSetting->pdf_export_enabled === null) {
                $updates['pdf_export_enabled'] = true;
            }

            if ($updates !== []) {
                self::$cachedSetting->update($updates);
                self::$cachedSetting->refresh();
            }
        }

        return self::$cachedSetting;
    }

    public static function systemName(): string
    {
        return trim((string) (self::setting()?->system_name ?: 'Gudang PH'));
    }

    public static function schoolName(): string
    {
        return trim((string) (self::setting()?->school_name ?: 'Sekolah Permata Harapan'));
    }

    public static function logoPath(): string
    {
        return self::setting()?->logo_path ?: 'images/logo-ph.png';
    }

    public static function featureEnabled(string $key, bool $default = true): bool
    {
        $setting = self::setting();

        if (! $setting) {
            return $default;
        }

        return (bool) ($setting->{$key} ?? $default);
    }

    public static function userCan(?User $user, string $permission): bool
    {
        if (! $user) {
            return false;
        }

        if (SystemPermissionRegistry::isLocked($user->role, $permission)) {
            return true;
        }

        return self::permissionsForRole($user->role)[$permission] ?? SystemPermissionRegistry::defaultAllowed($user->role, $permission);
    }

    /** @return array<string, bool> */
    public static function permissionsForRole(string $role): array
    {
        if (isset(self::$permissionCache[$role])) {
            return self::$permissionCache[$role];
        }

        $permissions = [];

        foreach (array_keys(SystemPermissionRegistry::permissions()) as $permission) {
            $permissions[$permission] = SystemPermissionRegistry::defaultAllowed($role, $permission);
        }

        if (Schema::hasTable('role_permissions')) {
            RolePermission::query()
                ->where('role', $role)
                ->get(['permission', 'allowed'])
                ->each(function (RolePermission $row) use (&$permissions, $role) {
                    $permissions[$row->permission] = SystemPermissionRegistry::isLocked($role, $row->permission)
                        ? true
                        : (bool) $row->allowed;
                });
        }

        return self::$permissionCache[$role] = $permissions;
    }

    public static function flush(): void
    {
        self::$cachedSetting = null;
        self::$permissionCache = [];
    }
}
