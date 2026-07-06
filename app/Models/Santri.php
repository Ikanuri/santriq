<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Santri extends Model
{
    use HasFactory;
    protected $guarded = [];
    public function kamar()
    {
        return $this->belongsTo(Kamar::class);
    }
    public function pelanggaranSantris()
    {
        return $this->hasMany(PelanggaranSantri::class);
    }

    /**
     * Total poin pelanggaran santri, dihitung otomatis dari jumlah kejadian
     * dikali bobot poin tiap jenis pelanggaran.
     */
    public function getTotalPoinAttribute(): int
    {
        return $this->pelanggaranSantris()
            ->join('pelanggarans', 'pelanggarans.id', '=', 'pelanggaran_santris.pelanggaran_id')
            ->sum(\Illuminate\Support\Facades\DB::raw('pelanggaran_santris.jumlah * pelanggarans.poin'));
    }
}
