<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\GuardsFinalOrders;
use App\Models\Document;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class DocumentController extends Controller
{
    use GuardsFinalOrders;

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
        Gate::authorize('view', $order);

        if ($locked = $this->rejectIfFinal($order)) {
            return $locked;
        }

        $data = $request->validate([
            'type' => ['required', 'in:'.implode(',', array_keys(self::typeLabels()))],
            'label' => ['nullable', 'string', 'max:255'],
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $path = $request->file('file')->store("documents/{$order->id}", 'local');

        $order->documents()->create([
            'type' => $data['type'],
            'label' => $data['type'] === 'other' ? ($data['label'] ?? 'Lainnya') : null,
            'file_path' => $path,
            'status' => 'pending',
            'uploaded_by' => auth()->id(),
        ]);

        return back()->with('status', 'Dokumen berhasil diupload.');
    }

    /**
     * Dokumen identitas disajikan lewat route terotorisasi, tidak lewat URL publik.
     * Disk privat diprioritaskan; disk publik hanya fallback untuk file lama
     * sebelum `php artisan documents:make-private` dijalankan.
     */
    public function file(Document $document): Response
    {
        Gate::authorize('view', $document->order);

        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($document->file_path)) {
                return Storage::disk($disk)->response($document->file_path, null, [
                    'X-Content-Type-Options' => 'nosniff',
                    'Cache-Control' => 'private, max-age=0, no-store',
                ]);
            }
        }

        abort(404, 'File dokumen tidak ditemukan.');
    }

    public function updateStatus(Request $request, Document $document): RedirectResponse
    {
        if ($locked = $this->rejectIfFinal($document->order)) {
            return $locked;
        }

        $data = $request->validate([
            'status' => ['required', 'in:verified,rejected'],
        ]);

        $document->update(['status' => $data['status']]);

        return back()->with('status', 'Status dokumen diperbarui.');
    }

    public function destroy(Document $document): RedirectResponse
    {
        if ($locked = $this->rejectIfFinal($document->order)) {
            return $locked;
        }

        Storage::disk('local')->delete($document->file_path);
        Storage::disk('public')->delete($document->file_path); // file lama (sebelum dipindah ke privat)
        $document->delete();

        return back()->with('status', 'Dokumen berhasil dihapus.');
    }
}
