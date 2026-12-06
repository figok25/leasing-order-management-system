<?php

namespace App\Services;

use App\Models\Leasing;
use App\Models\Order;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Satu-satunya jalur mengubah status order, supaya aturan transisi, hak approve/reject,
 * reservasi kendaraan, dan riwayat (timeline) tidak bisa terlewat.
 */
class OrderStatusService
{
    /**
     * @param  bool  $strict  true: ikuti peta transisi (form order). false: dipakai alur otomatis
     *                        dari keputusan leasing, boleh dari status terbuka mana pun.
     */
    public function change(Order $order, string $to, User $by, bool $strict = true, ?string $description = null): void
    {
        $from = $order->status;

        if ($to === $from) {
            return;
        }

        $labels = Order::statusLabels();

        if ($order->isFinal()) {
            $this->fail('Order berstatus '.($labels[$from] ?? $from).' sudah final dan tidak bisa diubah.');
        }

        if (! array_key_exists($to, $labels)) {
            $this->fail('Status tidak dikenal.');
        }

        if (in_array($to, ['approved', 'rejected'], true) && $by->isSales()) {
            $this->fail('Hanya admin atau supervisor yang dapat meng-approve atau me-reject order.');
        }

        if ($strict && ! in_array($to, Order::allowedTransitions()[$from] ?? [], true)) {
            $this->fail('Status tidak bisa diubah dari '.($labels[$from] ?? $from).' ke '.($labels[$to] ?? $to).'.');
        }

        if ($to === 'ready_to_submit' && ($gate = $order->documentGateMessage())) {
            $this->fail($gate);
        }

        DB::transaction(function () use ($order, $to, $by, $description, $labels) {
            if ($to === 'approved') {
                $this->reserveVehicle($order);
            }

            $order->update(['status' => $to]);

            $order->timelines()->create([
                'status' => $to,
                'description' => $description ?? 'Status order diubah menjadi '.($labels[$to] ?? $to).'.',
                'user_id' => $by->id,
                'created_at' => now(),
            ]);
        });
    }

    /** Leasing pertama yang approve membuat order Approve (terkunci) dan kendaraan reserved. */
    public function approveFromSubmission(Order $order, Leasing $leasing, User $by): void
    {
        if ($order->isFinal()) {
            return;
        }

        $this->change($order, 'approved', $by, strict: false, description: 'Disetujui oleh leasing '.$leasing->name.'.');
    }

    /** Membatalkan order yang sudah approve (admin) dan melepas kendaraan. */
    public function cancelApproved(Order $order, User $by): void
    {
        if ($order->status !== 'approved') {
            $this->fail('Hanya order berstatus Approve yang dapat dibatalkan dengan cara ini.');
        }

        DB::transaction(function () use ($order, $by) {
            $vehicle = Vehicle::withTrashed()->lockForUpdate()->find($order->vehicle_id);

            if ($vehicle && $vehicle->status === 'reserved') {
                $vehicle->update(['status' => 'available']);
            }

            $order->update(['status' => 'cancelled']);

            $order->timelines()->create([
                'status' => 'cancelled',
                'description' => 'Order yang sudah approve dibatalkan oleh '.$by->name.'. Kendaraan dilepas kembali.',
                'user_id' => $by->id,
                'created_at' => now(),
            ]);
        });
    }

    private function reserveVehicle(Order $order): void
    {
        $vehicle = Vehicle::withTrashed()->lockForUpdate()->find($order->vehicle_id);

        if (! $vehicle || $vehicle->trashed()) {
            $this->fail('Kendaraan pada order ini sudah dihapus, order tidak bisa di-approve.');
        }

        if ($vehicle->status !== 'available') {
            $this->fail('Kendaraan '.$vehicle->brand.' '.$vehicle->model.' berstatus '.$vehicle->status
                .' (sudah dipegang order lain), order ini tidak bisa di-approve.');
        }

        $vehicle->update(['status' => 'reserved']);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['status' => $message]);
    }
}
