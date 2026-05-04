<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Penarikan extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'penarikan';

    protected $fillable = [
        'tanggal_penarikan',
        'ulasan',
        'status',
        'requested_by',
        'ruangan_id',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
    ];

    protected $casts = [
        'tanggal_penarikan' => 'datetime',
        'ruangan_id' => 'integer',
        'reviewed_at' => 'datetime',
    ];

    public function detail(): HasMany
    {
        return $this->hasMany(DetailPenarikan::class, 'penarikan_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'ruangan_id');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }
}
