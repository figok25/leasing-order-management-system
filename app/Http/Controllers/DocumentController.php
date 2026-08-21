<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    public static function typeLabels(): array
    {
        return [
            'ktp' => 'KTP',
            'kk' => 'Kartu Keluarga',
            'npwp' => 'NPWP',
            'payslip' => 'Slip Gaji',
            'bank_statement' => 'Rekening Koran',
            'home_photo' => 'Foto Rumah',
            'business_photo' => 'Foto Usaha',
            'other' => 'Lainnya',
        ];
    }

    public function store(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:'.implode(',', array_keys(self::typeLabels()))],
            'label' => ['nullable', 'string', 'max:255'],
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $path = $request->file('file')->store("documents/{$order->id}", 'public');

        $order->documents()->create([
            'type' => $data['type'],
            'label' => $data['type'] === 'other' ? ($data['label'] ?? 'Lainnya') : null,
            'file_path' => $path,
            'status' => 'pending',
            'uploaded_by' => auth()->id(),
        ]);

        return back()->with('status', 'Dokumen berhasil diupload.');
    }

    public function updateStatus(Request $request, Document $document): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:verified,rejected'],
        ]);

        $document->update(['status' => $data['status']]);

        return back()->with('status', 'Status dokumen diperbarui.');
    }

    public function destroy(Document $document): RedirectResponse
    {
        Storage::disk('public')->delete($document->file_path);
        $document->delete();

        return back()->with('status', 'Dokumen berhasil dihapus.');
    }
}
