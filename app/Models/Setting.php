<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'dealer_name',
        'logo_path',
        'address',
        'phone',
        'email',
        'order_number_format',
    ];

    /**
     * Ambil baris settings tunggal (id = 1), buat default kalau belum ada.
     */
    public static function current(): self
    {
        return static::firstOrCreate(
            ['id' => 1],
            ['dealer_name' => 'Dealer Saya']
        );
    }
}
