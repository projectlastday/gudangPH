<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BarangMasuk extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'barang_masuk';

    protected $fillable = [
        'tanggal_masuk',
        'sumber_toko',
        'dana_keluar',
        'catatan',
        'gambar_paths',
    ];

    protected $casts = [
        'tanggal_masuk' => 'datetime',
        'dana_keluar' => 'integer',
        'gambar_paths' => 'array',
    ];

    public function detail(): HasMany
    {
        return $this->hasMany(DetailBarangMasuk::class, 'barang_masuk_id');
    }
}
