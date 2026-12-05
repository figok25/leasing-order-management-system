<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VehicleController extends Controller
{
    public function index(Request $request): View
    {
        $trashed = $request->boolean('trashed');

        $vehicles = Vehicle::query()
            ->when($trashed, fn ($query) => $query->onlyTrashed())
            ->when($request->filled('q'), function ($query) use ($request) {
                $keyword = $request->string('q');
                $query->where(function ($q) use ($keyword) {
                    $q->where('brand', 'like', "%{$keyword}%")
                        ->orWhere('model', 'like', "%{$keyword}%")
                        ->orWhere('color', 'like', "%{$keyword}%");
                });
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('vehicles.index', compact('vehicles', 'trashed'));
    }

    public function create(): View
    {
        return view('vehicles.create');
    }

    public function store(Request $request): RedirectResponse
    {
        Vehicle::create($this->validateData($request));

        return redirect()->route('vehicles.index')->with('status', 'Kendaraan berhasil ditambahkan.');
    }

    public function edit(Vehicle $vehicle): View
    {
        return view('vehicles.edit', compact('vehicle'));
    }

    public function update(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $vehicle->update($this->validateData($request));

        return redirect()->route('vehicles.index')->with('status', 'Kendaraan berhasil diperbarui.');
    }

    public function destroy(Vehicle $vehicle): RedirectResponse
    {
        $active = $vehicle->orders()->whereNotIn('status', Order::CLOSED_STATUSES)->count();

        if ($active > 0) {
            return back()->withErrors([
                'vehicle' => "Kendaraan tidak bisa dihapus: masih dipakai {$active} order aktif. Selesaikan atau batalkan order tersebut dulu.",
            ]);
        }

        $vehicle->delete();

        return redirect()->route('vehicles.index')->with('status', 'Kendaraan berhasil dihapus.');
    }

    private function validateData(Request $request): array
    {
        return $request->validate([
            'brand' => ['required', 'string', 'max:255'],
            'model' => ['required', 'string', 'max:255'],
            'year' => ['required', 'integer', 'min:1990', 'max:'.(date('Y') + 1)],
            'color' => ['nullable', 'string', 'max:100'],
            'otr_price' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'selling_price' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'status' => ['required', 'in:available,reserved,sold'],
        ]);
    }

    /**
     * Memulihkan data yang sudah dihapus (soft delete). Aman dari bentrok: nilai unik
     * milik data terhapus tetap terkunci di database, jadi tidak mungkin sudah dipakai data lain.
     */
    public function restore(int $id): RedirectResponse
    {
        $vehicle = Vehicle::onlyTrashed()->findOrFail($id);
        $vehicle->restore();

        return redirect()->route('vehicles.index', ['trashed' => 1])->with('status', 'Kendaraan berhasil dipulihkan.');
    }
}
