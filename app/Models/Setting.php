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
        'required_documents',
    ];

    /** Dokumen wajib bawaan bila admin belum pernah mengaturnya. */
    public const DEFAULT_REQUIRED_DOCUMENTS = ['ktp', 'kk'];

    protected $casts = [
        'required_documents' => 'array',
    ];

    /** Jenis dokumen wajib saat ini (hanya jenis yang masih dikenal, urutan sesuai daftar jenis). */
    public function requiredDocumentTypes(): array
    {
        $configured = $this->required_documents ?? self::DEFAULT_REQUIRED_DOCUMENTS;

        return array_values(array_intersect(array_keys(Document::requirableTypes()), $configured));
    }

    /**
     * Ambil baris pengaturan tunggal (yang tertua), buat default hanya bila tabel kosong.
     *
     * Tidak mengunci id = 1: `id` bukan $fillable, jadi `firstOrCreate(['id' => 1])` tidak pernah
     * benar-benar memaksa id tersebut dan bisa menyisipkan baris baru di setiap pemanggilan.
     */
    public static function current(): self
    {
        $setting = static::query()->oldest('id')->first();

        if ($setting) {
            return $setting;
        }

        // refresh() memuat nilai default kolom dari database (mis. order_number_format).
        return static::create(['dealer_name' => 'Dealer Saya'])->refresh();
    }
}
