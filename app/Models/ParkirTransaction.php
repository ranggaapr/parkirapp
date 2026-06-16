<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ParkirTransaction extends Model
{
    use HasFactory;

    protected $table = 'transactions';

    protected $fillable = [
        'id_lokasi',
        'no_tiket',
        'no_polisi',
        'id_jenis',
        'masuk',
        'keluar',
        'perjam_pertama',
        'perjam_berikutnya',
        'max_perhari',
        'total_jam',
        'total_bayar',
    ];

    protected $casts = [
        'masuk' => 'datetime',
        'keluar' => 'datetime',
        'total_jam' => 'integer',
        'total_bayar' => 'integer',
    ];

    public function location()
    {
        return $this->belongsTo(ParkirLocation::class, 'id_lokasi');
    }

    public function vehicleType()
    {
        return $this->belongsTo(ParkirVehicleType::class, 'id_jenis');
    }

    public function getNoTiketAttribute(): ?string
    {
        return $this->attributes['no_tiket'] ?? null;
    }

    public function getNoPolisiAttribute(): ?string
    {
        return $this->attributes['no_polisi'] ?? null;
    }

    public function getMasukAttribute($value)
    {
        return $this->asDateTime($value);
    }

    public function getKeluarAttribute($value)
    {
        return $value !== null ? $this->asDateTime($value) : null;
    }

    public function getTotalBayarAttribute(): ?int
    {
        return $this->attributes['total_bayar'] ?? null;
    }
}
