<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

/**
 * Siapa boleh melakukan apa pada order.
 *
 * - Sales hanya melihat dan mengubah order miliknya; admin dan supervisor melihat semua.
 * - Order final (approved/rejected/cancelled) terkunci untuk semua peran.
 * - Follow-up tetap boleh ditambah pada order final (hanya butuh hak lihat).
 */
class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        return ! $user->isSales() || (int) $order->sales_id === (int) $user->id;
    }

    /** Mengubah data order, dokumen, dan pengajuan leasing. */
    public function update(User $user, Order $order): bool
    {
        return $this->view($user, $order) && ! $order->isFinal();
    }

    /** Menghapus order (soft delete): admin saja, dan order approve harus dibatalkan dulu. */
    public function delete(User $user, Order $order): bool
    {
        return $user->isAdmin() && $order->status !== 'approved';
    }

    /** Memutuskan hasil pengajuan leasing: admin/supervisor, selama order belum rejected/cancelled. */
    public function decide(User $user, Order $order): bool
    {
        return ! $user->isSales() && ! in_array($order->status, ['rejected', 'cancelled'], true);
    }

    /** Menandai leasing pilihan konsumen: admin/supervisor, pada order yang sudah approve. */
    public function chooseLeasing(User $user, Order $order): bool
    {
        return ! $user->isSales() && $order->status === 'approved';
    }

    /** Membatalkan order yang sudah approve: admin saja. */
    public function cancelApproved(User $user, Order $order): bool
    {
        return $user->isAdmin() && $order->status === 'approved';
    }
}
