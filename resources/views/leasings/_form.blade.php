@csrf

<div class="space-y-8">
    <div>
        <h2 class="text-sm font-semibold text-slate-700 mb-4">Identitas Leasing</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Kode <span class="text-red-500">*</span></label>
                <input type="text" name="code" value="{{ old('code', $leasing->code ?? '') }}" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 uppercase">
                @error('code') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Leasing <span class="text-red-500">*</span></label>
                <input type="text" name="name" value="{{ old('name', $leasing->name ?? '') }}" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>
        </div>
    </div>

    <div class="border-t border-slate-100 pt-6">
        <h2 class="text-sm font-semibold text-slate-700 mb-4">Kontak PIC</h2>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-5">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama PIC</label>
                <input type="text" name="pic_name" value="{{ old('pic_name', $leasing->pic_name ?? '') }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Telepon</label>
                <input type="text" name="phone" value="{{ old('phone', $leasing->phone ?? '') }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                <input type="email" name="email" value="{{ old('email', $leasing->email ?? '') }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div class="flex items-end pb-2.5">
                <label class="flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="is_active" value="1"
                        @checked(old('is_active', $leasing->is_active ?? true))
                        class="rounded border-slate-300">
                    Aktif
                </label>
            </div>
        </div>
    </div>

    <div class="border-t border-slate-100 pt-6">
        <h2 class="text-sm font-semibold text-slate-700 mb-4">Alamat & Catatan</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Alamat</label>
                <textarea name="address" rows="3"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">{{ old('address', $leasing->address ?? '') }}</textarea>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Catatan</label>
                <textarea name="notes" rows="3"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">{{ old('notes', $leasing->notes ?? '') }}</textarea>
            </div>
        </div>
    </div>
</div>

<div class="mt-8 flex items-center gap-3">
    <button type="submit"
        class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg px-5 py-2.5 transition">
        Simpan
    </button>
    <a href="{{ route('leasings.index') }}" class="text-sm text-slate-500 hover:text-slate-700">Batal</a>
</div>
