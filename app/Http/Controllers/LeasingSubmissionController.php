<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\GuardsFinalOrders;
use App\Models\LeasingSubmission;
use App\Models\Order;
use App\Services\OrderStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class LeasingSubmissionController extends Controller
{
    use GuardsFinalOrders;

    public function __construct(private readonly OrderStatusService $statuses) {}

    public function store(Request $request, Order $order): RedirectResponse
    {
        Gate::authorize('view', $order);

        if ($locked = $this->rejectIfFinal($order)) {
            return $locked;
        }

        $labels = Order::statusLabels();

        if (! in_array($order->status, Order::SUBMITTABLE_STATUSES, true)) {
            return back()->withErrors([
                'order' => 'Order berstatus '.($labels[$order->status] ?? $order->status)
                    .' belum bisa diajukan ke leasing. Ubah status menjadi "Siap Diajukan" setelah dokumen lengkap.',
            ]);
        }

        if ($gate = $order->documentGateMessage()) {
            return back()->withErrors(['order' => $gate]);
        }

        $data = $request->validate([
            'leasing_id' => [
                'required',
                Rule::exists('leasings', 'id')->where('is_active', true)->whereNull('deleted_at'),
                'unique:leasing_submissions,leasing_id,NULL,id,order_id,'.$order->id,
            ],
            'notes' => ['nullable', 'string'],
        ], [
            'leasing_id.exists' => 'Leasing nonaktif atau sudah dihapus.',
        ]);

        $submission = DB::transaction(function () use ($order, $data) {
            $submission = $order->leasingSubmissions()->create([
                'leasing_id' => $data['leasing_id'],
                'status' => 'submitted',
                'notes' => $data['notes'] ?? null,
                'submitted_at' => now(),
            ]);

            $description = 'Diajukan ke leasing '.$submission->leasing->name.'.';

            if ($order->status === 'ready_to_submit') {
                // Pengajuan pertama menggeser order ke "Diajukan" (mencatat timeline-nya sendiri).
                $this->statuses->change($order, 'submitted', auth()->user(), description: $description);
            } else {
                $order->timelines()->create([
                    'status' => $order->status,
                    'description' => $description,
                    'user_id' => auth()->id(),
                    'created_at' => now(),
                ]);
            }

            return $submission;
        });

        return back()->with('status', 'Pengajuan ke '.$submission->leasing->name.' berhasil ditambahkan.');
    }

    /** Keputusan leasing: hanya admin/supervisor (dijaga di route). Beberapa leasing boleh approve. */
    public function updateStatus(Request $request, LeasingSubmission $leasingSubmission): RedirectResponse
    {
        $order = $leasingSubmission->order;

        if (in_array($order->status, ['rejected', 'cancelled'], true)) {
            return back()->withErrors([
                'order' => 'Order berstatus '.(Order::statusLabels()[$order->status] ?? $order->status)
                    .', keputusan leasing tidak dapat diubah lagi.',
            ]);
        }

        $allowed = array_values(array_diff(array_keys(LeasingSubmission::statusLabels()), ['draft']));

        $data = $request->validate([
            'status' => ['required', Rule::in($allowed)],
            'notes' => ['nullable', 'string'],
        ], [
            'status.in' => 'Status tidak valid. Pengajuan yang sudah dikirim tidak bisa dikembalikan ke Draft.',
        ]);

        if ($leasingSubmission->is_chosen && $data['status'] !== 'approved') {
            return back()->withErrors([
                'order' => 'Pengajuan ini sudah dipilih konsumen untuk akad, statusnya tidak bisa diubah dari Approve.',
            ]);
        }

        $data['decided_at'] = in_array($data['status'], ['approved', 'rejected'], true) ? now() : null;

        // Satu transaksi: bila order gagal di-approve (mis. kendaraan sudah dipegang order lain),
        // perubahan status pengajuan ikut dibatalkan.
        DB::transaction(function () use ($leasingSubmission, $order, $data) {
            $leasingSubmission->update($data);

            $order->timelines()->create([
                'status' => $order->status,
                'description' => 'Pengajuan ke '.$leasingSubmission->leasing->name.' diubah menjadi '
                    .(LeasingSubmission::statusLabels()[$data['status']] ?? $data['status']).'.',
                'user_id' => auth()->id(),
                'created_at' => now(),
            ]);

            if ($data['status'] === 'approved') {
                $this->statuses->approveFromSubmission($order, $leasingSubmission->leasing, auth()->user());
            }
        });

        return back()->with('status', 'Status pengajuan diperbarui.');
    }

    public function destroy(LeasingSubmission $leasingSubmission): RedirectResponse
    {
        if ($locked = $this->rejectIfFinal($leasingSubmission->order)) {
            return $locked;
        }

        if ($leasingSubmission->is_chosen) {
            return back()->withErrors(['order' => 'Pengajuan yang dipilih konsumen tidak bisa dihapus.']);
        }

        $leasingSubmission->delete();

        return back()->with('status', 'Pengajuan berhasil dihapus.');
    }
}
