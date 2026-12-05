<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'created_by',
        'customer_number',
        'nik',
        'name',
        'birth_place',
        'birth_date',
        'gender',
        'phone',
        'email',
        'address',
        'marital_status',
        'occupation',
        'company_name',
        'income',
        'company_address',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'income' => 'decimal:2',
    ];

    /**
     * Sales hanya melihat customer yang ia buat sendiri atau yang ada pada ordernya.
     * Admin dan supervisor melihat semua.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if (! $user->isSales()) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($user) {
            $q->where('customers.created_by', $user->id)
                ->orWhereHas('orders', fn (Builder $o) => $o->where('sales_id', $user->id));
        });
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Generate nomor customer berikutnya, format: CUST0001, CUST0002, dst.
     */
    public static function generateCustomerNumber(): string
    {
        $next = static::withTrashed()->count() + 1;

        do {
            $number = 'CUST'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            $next++;
        } while (static::withTrashed()->where('customer_number', $number)->exists());

        return $number;
    }
}
