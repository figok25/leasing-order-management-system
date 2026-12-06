<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        return view('settings.edit', [
            'setting' => Setting::current(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $setting = Setting::current();

        $data = $request->validate([
            'dealer_name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'order_number_format' => ['required', 'string', 'max:50', 'regex:/\{0+\}/'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'required_documents' => ['nullable', 'array'],
            'required_documents.*' => ['string', Rule::in(array_keys(Document::requirableTypes()))],
        ], [
            'order_number_format.regex' => 'Format harus memuat penanda nomor urut, contoh: ORD{0000}.',
            'required_documents.*.in' => 'Jenis dokumen wajib tidak dikenal.',
        ]);

        // Daftar dokumen wajib hanya diubah bila form mengirim penandanya, supaya permintaan yang
        // tidak menyertakan bagian ini tidak mengosongkan daftar secara tidak sengaja.
        unset($data['required_documents']);
        if ($request->boolean('required_documents_submitted')) {
            $data['required_documents'] = array_values(array_unique($request->input('required_documents', [])));
        }

        if ($request->hasFile('logo')) {
            if ($setting->logo_path) {
                Storage::disk('public')->delete($setting->logo_path);
            }
            $data['logo_path'] = $request->file('logo')->store('logos', 'public');
        }

        $setting->update($data);

        return back()->with('status', 'Pengaturan berhasil disimpan.');
    }
}
