<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Support\SystemRoleRegistry;
use App\Support\SystemSettings;
use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Authenticatable
{
    use HasFactory;
    use Notifiable;
    use SoftDeletes;

    protected $fillable = [
        'username',
        'email',
        'phone_whatsapp',
        'email_verified_at',
        'password',
        'role',
        'google_id',
        'ruangan_id',
        'force_password_change',
        'otp_code',
        'otp_email',
        'otp_expires_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'otp_code',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'ruangan_id' => 'integer',
            'force_password_change' => 'boolean',
            'otp_expires_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function isManager(): bool
    {
        return $this->role === 'manager';
    }

    public function isTeacher(): bool
    {
        return $this->role === 'teacher';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function roleLabel(): string
    {
        return SystemRoleRegistry::label((string) $this->role);
    }

    public function hasPermission(string $permission): bool
    {
        return SystemSettings::userCan($this, $permission);
    }

    public function preferredHomeRoute(): string
    {
        $map = [
            'dashboard.view' => 'dasbor',
            'barang_keluar.view' => 'barang-keluar',
            'barang.view' => 'barang',
            'kategori.view' => 'kategori',
            'barang_masuk.view' => 'barang-masuk',
            'stok_opname.view' => 'stok-opname',
        ];

        foreach ($map as $permission => $route) {
            if ($this->hasPermission($permission)) {
                return $route;
            }
        }

        return 'akun.pengaturan';
    }

    public function needsOnboarding(): bool
    {
        return $this->isTeacher()
            && ($this->force_password_change || $this->email_verified_at === null || str_ends_with((string) $this->email, '@pending.local'));
    }

    public function penarikanDiajukan(): HasMany
    {
        return $this->hasMany(Penarikan::class, 'requested_by');
    }

    public function penarikanDitinjau(): HasMany
    {
        return $this->hasMany(Penarikan::class, 'reviewed_by');
    }

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'ruangan_id');
    }

    public function ruanganDipimpin(): HasMany
    {
        return $this->hasMany(Ruangan::class, 'pic_user_id');
    }
}
