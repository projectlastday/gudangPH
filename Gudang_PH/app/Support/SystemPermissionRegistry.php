<?php

namespace App\Support;

class SystemPermissionRegistry
{
    public static function roleLabels(): array
    {
        return SystemRoleRegistry::labels();
    }

    public static function permissions(): array
    {
        return [
            "dashboard.view" => [
                "label" => "Lihat Dasbor",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => false,
                ],
            ],
            "kategori.view" => [
                "label" => "Lihat Kategori",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => true,
                ],
            ],
            "kategori.manage" => [
                "label" => "Kelola Kategori",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => false,
                ],
            ],
            "barang.view" => [
                "label" => "Lihat Barang",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => true,
                ],
            ],
            "barang.manage" => [
                "label" => "Kelola Barang",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => false,
                ],
            ],
            "barang_masuk.view" => [
                "label" => "Lihat Barang Masuk",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => true,
                ],
            ],
            "barang_masuk.manage" => [
                "label" => "Kelola Barang Masuk",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => false,
                ],
            ],
            "barang_keluar.view" => [
                "label" => "Lihat Barang Keluar",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => true,
                ],
            ],
            "barang_keluar.manage" => [
                "label" => "Kelola Barang Keluar",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => true,
                ],
            ],
            "barang_keluar.review" => [
                "label" => "Setujui / Tolak Barang Keluar",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => false,
                ],
            ],
            "stok_opname.view" => [
                "label" => "Lihat Stok Opname",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => true,
                ],
            ],
            "stok_opname.manage" => [
                "label" => "Kelola Stok Opname",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => false,
                ],
            ],
            "ruangan.view" => [
                "label" => "Lihat Ruangan",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => false,
                ],
            ],
            "ruangan.manage" => [
                "label" => "Kelola Ruangan",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => false,
                ],
            ],
            "pindah_barang.view" => [
                "label" => "Lihat Pindah Barang",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => true,
                ],
            ],
            "pindah_barang.manage" => [
                "label" => "Kelola Pindah Barang",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => true,
                ],
            ],
            "pindah_barang.review" => [
                "label" => "Setujui / Tolak Pindah Barang",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => false,
                ],
            ],
            "log_tambah.view" => [
                "label" => "Lihat Log Tambah",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => false,
                ],
            ],
            "log_edit.view" => [
                "label" => "Lihat Log Edit",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => false,
                ],
            ],
            "log_hapus.view" => [
                "label" => "Lihat Log Hapus",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => false,
                ],
            ],
            "akun.manage" => [
                "label" => "Kelola Akun",
                "defaults" => [
                    "admin" => true,
                    "manager" => false,
                    "teacher" => false,
                ],
            ],
            "database.backup" => [
                "label" => "Backup Database",
                "defaults" => [
                    "admin" => true,
                    "manager" => false,
                    "teacher" => false,
                ],
            ],
            "system_settings.manage" => [
                "label" => "Pengaturan Sistem",
                "defaults" => [
                    "admin" => true,
                    "manager" => false,
                    "teacher" => false,
                ],
            ],
            "export.docx" => [
                "label" => "Export DOCX",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => true,
                ],
            ],
            "export.pdf" => [
                "label" => "Export PDF",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => true,
                ],
            ],
            "ai_chat.use" => [
                "label" => "Pakai AI Chat",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => true,
                ],
            ],
            "google_login.use" => [
                "label" => "Google Login",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => true,
                ],
            ],
            "otp_login.use" => [
                "label" => "Login dengan OTP",
                "defaults" => [
                    "admin" => true,
                    "manager" => true,
                    "teacher" => true,
                ],
            ],
        ];
    }

    public static function defaultAllowed(
        string $role,
        string $permission,
    ): bool {
        return (bool) (self::permissions()[$permission]["defaults"][$role] ??
            false);
    }

    public static function isLocked(string $role, string $permission): bool
    {
        if ($role !== "admin") {
            return false;
        }

        return in_array(
            $permission,
            ["akun.manage", "database.backup", "system_settings.manage"],
            true,
        );
    }
}
