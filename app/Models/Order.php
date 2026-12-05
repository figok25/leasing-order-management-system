<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\UniqueConstraintViolationException;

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
    /**
     * Membuat order dengan nomor otomatis. Dua request bersamaan bisa menghitung nomor yang sama;
     * unique index di database yang menentukan pemenangnya, yang kalah mengulang dengan nomor berikutnya.
     */
    public static function createWithNumber(array $attributes): static
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return static::create($attributes + ['order_number' => static::generateOrderNumber()]);
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= 5 || ! str_contains($e->getMessage(), 'order_number')) {
                    throw $e;
                }
            }
        }
    }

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

    /** Status final: order terkunci (tidak bisa diedit). */
    public const FINAL_STATUSES = ['approved', 'rejected', 'cancelled'];

    /** Order yang sudah tidak memakai customer/kendaraan lagi (ditolak atau dibatalkan). */
    public const CLOSED_STATUSES = ['rejected', 'cancelled'];

    /** Status yang boleh menerima pengajuan ke leasing. */
    public const SUBMITTABLE_STATUSES = ['ready_to_submit', 'submitted', 'survey', 'pending'];

    public function isFinal(): bool
    {
        return in_array($this->status, self::FINAL_STATUSES, true);
    }

    /**
     * Perpindahan status yang diizinkan lewat form order. approved/rejected hanya boleh
     * dilakukan admin/supervisor (lihat OrderStatusService). Pembatalan order yang sudah approve
     * hanya lewat aksi khusus admin, bukan lewat peta ini.
     */
    public static function allowedTransitions(): array
    {
        return [
            'draft' => ['incomplete_documents', 'ready_to_submit', 'cancelled'],
            'incomplete_documents' => ['draft', 'ready_to_submit', 'cancelled'],
            'ready_to_submit' => ['draft', 'incomplete_documents', 'submitted', 'cancelled'],
            'submitted' => ['ready_to_submit', 'survey', 'pending', 'approved', 'rejected', 'cancelled'],
            'survey' => ['submitted', 'pending', 'approved', 'rejected', 'cancelled'],
            'pending' => ['submitted', 'survey', 'approved', 'rejected', 'cancelled'],
            'approved' => [],
            'rejected' => [],
            'cancelled' => [],
        ];
    }

    /** Sales hanya melihat order miliknya; admin dan supervisor melihat semua. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isSales() ? $query->where('sales_id', $user->id) : $query;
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
