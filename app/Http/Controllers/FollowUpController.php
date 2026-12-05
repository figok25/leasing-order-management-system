<?php

namespace App\Http\Controllers;

use App\Models\FollowUp;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class FollowUpController extends Controller
{
    public function store(Request $request, Order $order): RedirectResponse
    {
        Gate::authorize('view', $order);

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
        Gate::authorize('view', $followUp->order);

        $followUp->update([
            'status' => $followUp->status === 'open' ? 'done' : 'open',
        ]);

        return back()->with('status', 'Status follow up diperbarui.');
    }

    public function destroy(FollowUp $followUp): RedirectResponse
    {
        Gate::authorize('view', $followUp->order);

        $followUp->delete();

        return back()->with('status', 'Follow up berhasil dihapus.');
    }
}
