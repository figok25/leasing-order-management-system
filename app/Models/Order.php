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
        return $this->belongsTo(User::class, 'sales_id');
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
        return $this->belongsTo(Leasing::class, 'target_leasing_id');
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
}
