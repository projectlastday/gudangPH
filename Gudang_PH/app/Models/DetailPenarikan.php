<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class DetailPenarikan extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'detail_penarikan';

    protected $fillable = [
        'penarikan_id',
        'barang_id',
        'qty_baik',
        'qty_kurang_baik',
        'qty_rusak',
    ];

    protected $casts = [
        'penarikan_id' => 'integer',
        'barang_id' => 'integer',
        'qty_baik' => 'integer',
        'qty_kurang_baik' => 'integer',
        'qty_rusak' => 'integer',
    ];

    public function penarikan(): BelongsTo
    {
        return $this->belongsTo(Penarikan::class, 'penarikan_id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }
}
