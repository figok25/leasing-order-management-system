<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'order_number',
        'order_date',
        'sales_id',
        'customer_id',
        'vehicle_id',
        'target_leasing_id',
        'price',
        'down_payment',
        'tenor',
        'installment_estimate',
        'status',
    ];

    protected $casts = [
        'order_date' => 'date',
        'price' => 'decimal:2',
        'down_payment' => 'decimal:2',
        'installment_estimate' => 'decimal:2',
        'tenor' => 'integer',
    ];

    public function sales(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sales_id')->withTrashed();
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function targetLeasing(): BelongsTo
    {
        return $this->belongsTo(Leasing::class, 'target_leasing_id')->withTrashed();
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function leasingSubmissions(): HasMany
    {
        return $this->hasMany(LeasingSubmission::class);
    }

    public function timelines(): HasMany
    {
        return $this->hasMany(OrderTimeline::class)->orderByDesc('created_at');
    }

    public function followUps(): HasMany
    {
        return $this->hasMany(FollowUp::class);
    }

    /**
     * Generate nomor order berikutnya berdasarkan format di Setting (contoh: ORD{0000} -> ORD0001).
     */
    public static function generateOrderNumber(): string
    {
        $format = Setting::current()->order_number_format ?: 'ORD{0000}';
        $next = static::withTrashed()->count() + 1;

        do {
            if (preg_match('/\{(0+)\}/', $format, $matches)) {
                $number = str_replace(
                    $matches[0],
                    str_pad((string) $next, strlen($matches[1]), '0', STR_PAD_LEFT),
                    $format
                );
            } else {
                $number = $format.$next;
            }
            $next++;
        } while (static::withTrashed()->where('order_number', $number)->exists());

        return $number;
    }

    public static function statusLabels(): array
    {
        return [
            'draft' => 'Draft',
            'incomplete_documents' => 'Dok. Tidak Lengkap',
            'ready_to_submit' => 'Siap Diajukan',
            'submitted' => 'Diajukan',
            'survey' => 'Survey',
            'pending' => 'Pending',
            'approved' => 'Approve',
            'rejected' => 'Reject',
            'cancelled' => 'Cancel',
        ];
    }

    public function getStatusLabelAttribute(): string
    {
        return static::statusLabels()[$this->status] ?? $this->status;
    }
}
