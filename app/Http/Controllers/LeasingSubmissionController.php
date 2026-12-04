<?php

namespace App\Http\Controllers;

use App\Models\LeasingSubmission;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LeasingSubmissionController extends Controller
{
    public function store(Request $request, Order $order): RedirectResponse
    {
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

        $submission = $order->leasingSubmissions()->create([
            'leasing_id' => $data['leasing_id'],
            'status' => 'submitted',
            'notes' => $data['notes'] ?? null,
            'submitted_at' => now(),
        ]);

        $order->timelines()->create([
            'status' => $order->status,
            'description' => 'Diajukan ke leasing '.$submission->leasing->name.'.',
            'user_id' => auth()->id(),
            'created_at' => now(),
        ]);

        return back()->with('status', 'Pengajuan ke '.$submission->leasing->name.' berhasil ditambahkan.');
    }

    public function updateStatus(Request $request, LeasingSubmission $leasingSubmission): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:'.implode(',', array_keys(LeasingSubmission::statusLabels()))],
            'notes' => ['nullable', 'string'],
        ]);

        $data['decided_at'] = in_array($data['status'], ['approved', 'rejected'], true) ? now() : null;

        $leasingSubmission->update($data);

        $leasingSubmission->order->timelines()->create([
            'status' => $leasingSubmission->order->status,
            'description' => 'Pengajuan ke '.$leasingSubmission->leasing->name.' diubah menjadi '
                .(LeasingSubmission::statusLabels()[$data['status']] ?? $data['status']).'.',
            'user_id' => auth()->id(),
            'created_at' => now(),
        ]);

        return back()->with('status', 'Status pengajuan diperbarui.');
    }

    public function destroy(LeasingSubmission $leasingSubmission): RedirectResponse
    {
        $leasingSubmission->delete();

        return back()->with('status', 'Pengajuan berhasil dihapus.');
    }
}
