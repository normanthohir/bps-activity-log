<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CkpArsipItem extends Model
{
    protected $table = 'ckp_arsip_items';

    protected $fillable = [
        'ckp_arsip_id', 'laporan_harian_id', 'urutan', 'jenis',
        'uraian_kegiatan', 'satuan', 'target_kuantitas', 'realisasi_kuantitas',
        'tim', 'angka_kredit', 'kualitas', 'tanggal_kegiatan',
        'output_laporan', 'judul_tugas',
    ];

    protected function casts(): array
    {
        return ['tanggal_kegiatan' => 'date'];
    }

    public function arsip(): BelongsTo
    {
        return $this->belongsTo(CkpArsip::class, 'ckp_arsip_id');
    }
}
