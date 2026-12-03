<?php

namespace App\Http\Controllers;

use App\Models\Leasing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeasingController extends Controller
{
    private const UNIQUE_MESSAGES = [
        'code.unique' => 'Kode sudah dipakai. Bisa jadi oleh data yang sudah dihapus: buka tab "Dihapus" untuk memulihkannya.',
    ];

    public function index(Request $request): View
    {
        $trashed = $request->boolean('trashed');

        $leasings = Leasing::query()
            ->when($trashed, fn ($query) => $query->onlyTrashed())
            ->when($request->filled('q'), function ($query) use ($request) {
                $keyword = $request->string('q');
                $query->where(function ($q) use ($keyword) {
                    $q->where('name', 'like', "%{$keyword}%")
                        ->orWhere('code', 'like', "%{$keyword}%")
                        ->orWhere('pic_name', 'like', "%{$keyword}%");
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('leasings.index', compact('leasings', 'trashed'));
    }

    public function create(): View
    {
        return view('leasings.create');
    }

    public function store(Request $request): RedirectResponse
    {
        Leasing::create($this->validateData($request));

        return redirect()->route('leasings.index')->with('status', 'Leasing berhasil ditambahkan.');
    }

    public function edit(Leasing $leasing): View
    {
        return view('leasings.edit', compact('leasing'));
    }

    public function update(Request $request, Leasing $leasing): RedirectResponse
    {
        $leasing->update($this->validateData($request, $leasing->id));

        return redirect()->route('leasings.index')->with('status', 'Leasing berhasil diperbarui.');
    }

    public function destroy(Leasing $leasing): RedirectResponse
    {
        $leasing->delete();

        return redirect()->route('leasings.index')->with('status', 'Leasing berhasil dihapus.');
    }

    private function validateData(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:leasings,code'.($ignoreId ? ",{$ignoreId}" : '')],
            'name' => ['required', 'string', 'max:255'],
            'pic_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ], self::UNIQUE_MESSAGES);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    /**
     * Memulihkan data yang sudah dihapus (soft delete). Aman dari bentrok: nilai unik
     * milik data terhapus tetap terkunci di database, jadi tidak mungkin sudah dipakai data lain.
     */
    public function restore(int $id): RedirectResponse
    {
        $leasing = Leasing::onlyTrashed()->findOrFail($id);
        $leasing->restore();

        return redirect()->route('leasings.index', ['trashed' => 1])->with('status', 'Leasing berhasil dipulihkan.');
    }
}
