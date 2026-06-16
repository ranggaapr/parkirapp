<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ParkirLocation extends Model
{
    use HasFactory;

    protected $table = 'locations';

    protected $fillable = [
        'location_name',
        'max_motorcycle',
        'max_car',
        'max_other',
        'available_motorcycle',
        'available_car',
        'available_other',
    ];

    /**
     * Relationship with Transactions
     */
    public function transactions()
    {
        return $this->hasMany(ParkirTransaction::class, 'id_lokasi');
    }

    public function getActiveVehicleCount($jenis): int
    {
        return $this->transactions()
            ->whereNull('keluar')
            ->whereHas('vehicleType', function ($query) use ($jenis) {
                if (is_array($jenis)) {
                    $query->whereIn('jenis', $jenis);
                } else {
                    $query->where('jenis', $jenis);
                }
            })
            ->count();
    }

    public function recalculateAvailability(): array
    {
        $availableMotorcycle = max(0, ($this->max_motorcycle ?? 0) - $this->getActiveVehicleCount(['motor', 'motorcycle']));
        $availableCar = max(0, ($this->max_car ?? 0) - $this->getActiveVehicleCount('car'));
        $availableOther = max(0, ($this->max_other ?? 0) - $this->getActiveVehicleCount('other'));

        $this->available_motorcycle = $availableMotorcycle;
        $this->available_car = $availableCar;
        $this->available_other = $availableOther;

        return [
            'available_motorcycle' => $availableMotorcycle,
            'available_car' => $availableCar,
            'available_other' => $availableOther,
        ];
    }

    public function getAvailableMotorcycleAttribute(): int
    {
        if (!is_null($this->attributes['available_motorcycle'] ?? null)) {
            return (int) $this->attributes['available_motorcycle'];
        }

        $count = $this->getActiveVehicleCount(['motor', 'motorcycle']);

        return max(0, ($this->max_motorcycle ?? 0) - $count);
    }

    public function getAvailableCarAttribute(): int
    {
        if (!is_null($this->attributes['available_car'] ?? null)) {
            return (int) $this->attributes['available_car'];
        }

        $count = $this->transactions()
            ->whereNull('keluar')
            ->whereHas('vehicleType', function ($query) {
                $query->where('jenis', 'car');
            })
            ->count();

        return max(0, ($this->max_car ?? 0) - $count);
    }

    public function getAvailableOtherAttribute(): int
    {
        if (!is_null($this->attributes['available_other'] ?? null)) {
            return (int) $this->attributes['available_other'];
        }

        $count = $this->transactions()
            ->whereNull('keluar')
            ->whereHas('vehicleType', function ($query) {
                $query->where('jenis', 'other');
            })
            ->count();

        return max(0, ($this->max_other ?? 0) - $count);
    }
}
