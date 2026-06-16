<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ParkirVehicleType extends Model
{
    use HasFactory;

    protected $table = 'vehicle_types';

    protected $fillable = [
        'jenis',
        'perjam_pertama',
        'perjam_berikutnya',
        'max_perhari'
    ];

    /**
     * Relationship with Transactions
     */
    public function transactions()
    {
        return $this->hasMany(ParkirTransaction::class, 'id_jenis');
    }

    public function getPerjamPertamaAttribute(): ?int
    {
        return $this->attributes['perjam_pertama'] ?? null;
    }

    public function getPerjamBerikutnyaAttribute(): ?int
    {
        return $this->attributes['perjam_berikutnya'] ?? null;
    }

    public function getMaxPerhariAttribute(): ?int
    {
        return $this->attributes['max_perhari'] ?? null;
    }
}
