<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CkpArsip extends Model
{
    protected $table = 'ckp_arsip';

    protected $fillable = [
        'user_id', 'periode', 'nama_pegawai', 'nip_pegawai',
        'nama_jabatan', 'nama_atasan', 'nip_atasan',
        'jumlah_kegiatan', 'nama_file', 'path_file',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(CkpArsipItem::class, 'ckp_arsip_id')->orderBy('urutan');
    }
}
