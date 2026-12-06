<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Document extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'type',
        'label',
        'file_path',
        'status',
        'uploaded_by',
    ];

    /** Jenis dokumen yang bisa diunggah. 'other' berlabel bebas dan tidak bisa dijadikan dokumen wajib. */
    public static function typeLabels(): array
    {
        return [
            'ktp' => 'KTP',
            'kk' => 'Kartu Keluarga',
            'npwp' => 'NPWP',
            'payslip' => 'Slip Gaji',
            'bank_statement' => 'Rekening Koran',
            'home_photo' => 'Foto Rumah',
            'business_photo' => 'Foto Usaha',
            'other' => 'Lainnya',
        ];
    }

    /** Jenis yang boleh dijadikan dokumen wajib (semua kecuali 'other'). */
    public static function requirableTypes(): array
    {
        return array_diff_key(self::typeLabels(), ['other' => true]);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by')->withTrashed();
    }
}
