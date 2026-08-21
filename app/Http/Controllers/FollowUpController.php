<?php

namespace App\Http\Controllers;

use App\Models\FollowUp;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FollowUpController extends Controller
{
    public function store(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'notes' => ['required', 'string'],
            'next_follow_up_date' => ['nullable', 'date'],
        ]);

        $order->followUps()->create([
            'notes' => $data['notes'],
            'next_follow_up_date' => $data['next_follow_up_date'] ?? null,
            'status' => 'open',
            'user_id' => auth()->id(),
        ]);

        return back()->with('status', 'Follow up berhasil dicatat.');
    }

    public function toggle(FollowUp $followUp): RedirectResponse
    {
        $followUp->update([
            'status' => $followUp->status === 'open' ? 'done' : 'open',
        ]);

        return back()->with('status', 'Status follow up diperbarui.');
    }

    public function destroy(FollowUp $followUp): RedirectResponse
    {
        $followUp->delete();

        return back()->with('status', 'Follow up berhasil dihapus.');
    }
}
