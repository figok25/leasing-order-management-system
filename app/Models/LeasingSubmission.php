<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeasingSubmission extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'leasing_id',
        'status',
        'is_chosen',
        'notes',
        'submitted_at',
        'decided_at',
    ];

    protected $casts = [
        'is_chosen' => 'boolean',
        'submitted_at' => 'datetime',
        'decided_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function leasing(): BelongsTo
    {
        return $this->belongsTo(Leasing::class)->withTrashed();
    }

    public static function statusLabels(): array
    {
        return [
            'draft' => 'Draft',
            'submitted' => 'Diajukan',
            'survey' => 'Survey',
            'pending' => 'Pending',
            'approved' => 'Approve',
            'rejected' => 'Reject',
        ];
    }
}
