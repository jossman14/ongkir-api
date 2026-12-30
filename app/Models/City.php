<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class City extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $primaryKey = 'city_id';

    protected $fillable = ['province_id', 'province', 'type', 'city_name', 'postal_code'];

    /** Bentuk respons API: sama seperti RajaOngkir, semua nilai berupa string. */
    public function toApi(): array
    {
        return [
            'city_id' => (string) $this->city_id,
            'province_id' => (string) $this->province_id,
            'province' => $this->getAttribute('province'),
            'type' => $this->type,
            'city_name' => $this->city_name,
            'postal_code' => (string) $this->postal_code,
        ];
    }

    // Definisikan relasi dengan provinsi (satu kota dimiliki oleh satu provinsi)
    public function province()
    {
        return $this->belongsTo(Province::class, 'province_id', 'province_id');
    }
}
