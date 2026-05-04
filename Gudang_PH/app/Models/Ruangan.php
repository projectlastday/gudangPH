<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Ruangan extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'ruangan';

    protected $fillable = [
        'nama_ruangan',
        'tipe_ruangan',
        'pic_user_id',
        'created_at',
    ];

    protected $casts = [
        'pic_user_id' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public const TIPE_OPTIONS = [
        'ruang_kelas' => 'Ruang Kelas',
        'ruang_praktik' => 'Ruang Praktik / Laboratorium',
        'ruang_kantor' => 'Ruang Kantor / Administrasi',
        'fasilitas_umum' => 'Fasilitas Umum',
    ];

    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_user_id');
    }

    public function stok(): HasMany
    {
        return $this->hasMany(StokRuangan::class, 'ruangan_id');
    }

    public function penarikan(): HasMany
    {
        return $this->hasMany(Penarikan::class, 'ruangan_id');
    }

    public function mutasiAsal(): HasMany
    {
        return $this->hasMany(PindahBarang::class, 'ruangan_asal_id');
    }

    public function mutasiTujuan(): HasMany
    {
        return $this->hasMany(PindahBarang::class, 'ruangan_tujuan_id');
    }

    public function tipeLabel(): string
    {
        return self::TIPE_OPTIONS[$this->tipe_ruangan] ?? (string) $this->tipe_ruangan;
    }
}
