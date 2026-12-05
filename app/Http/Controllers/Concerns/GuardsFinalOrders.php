<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Order;
use Illuminate\Http\RedirectResponse;

trait GuardsFinalOrders
{
    /**
     * Order final (approve/reject/cancel) terkunci: dokumen, pengajuan, dan datanya tidak boleh berubah.
     * Mengembalikan redirect berpesan bila terkunci, atau null bila boleh lanjut.
     */
    protected function rejectIfFinal(Order $order): ?RedirectResponse
    {
        if (! $order->isFinal()) {
            return null;
        }

        return back()->withErrors([
            'order' => 'Order berstatus '.(Order::statusLabels()[$order->status] ?? $order->status).' sudah final dan tidak bisa diubah.',
        ]);
    }
}
