@csrf

<div class="space-y-8">
    <div>
        <h2 class="text-sm font-semibold text-slate-700 mb-4">Identitas Kendaraan</h2>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-5">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Merk <span class="text-red-500">*</span></label>
                <input type="text" name="brand" value="{{ old('brand', $vehicle->brand ?? '') }}" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                @error('brand') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Model / Tipe <span class="text-red-500">*</span></label>
                <input type="text" name="model" value="{{ old('model', $vehicle->model ?? '') }}" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                @error('model') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Tahun <span class="text-red-500">*</span></label>
                <input type="number" name="year" value="{{ old('year', $vehicle->year ?? date('Y')) }}" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                @error('year') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Warna</label>
                <input type="text" name="color" value="{{ old('color', $vehicle->color ?? '') }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
        </div>
    </div>

    <div class="border-t border-slate-100 pt-6">
        <h2 class="text-sm font-semibold text-slate-700 mb-4">Harga & Status</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Harga OTR <span class="text-red-500">*</span></label>
                <div class="relative">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm">Rp</span>
                    <input type="text" inputmode="numeric" id="otr_price_display"
                        value="{{ number_format((float) old('otr_price', $vehicle->otr_price ?? 0), 0, ',', '.') }}"
                        class="w-full rounded-lg border border-slate-300 pl-9 pr-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <input type="hidden" id="otr_price" name="otr_price" value="{{ old('otr_price', $vehicle->otr_price ?? '') }}">
                @error('otr_price') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Harga Jual <span class="text-red-500">*</span></label>
                <div class="relative">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm">Rp</span>
                    <input type="text" inputmode="numeric" id="selling_price_display"
                        value="{{ number_format((float) old('selling_price', $vehicle->selling_price ?? 0), 0, ',', '.') }}"
                        class="w-full rounded-lg border border-slate-300 pl-9 pr-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <input type="hidden" id="selling_price" name="selling_price" value="{{ old('selling_price', $vehicle->selling_price ?? '') }}">
                @error('selling_price') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Status <span class="text-red-500">*</span></label>
                <select name="status" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    @foreach (['available' => 'Available', 'reserved' => 'Reserved', 'sold' => 'Sold'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('status', $vehicle->status ?? 'available') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>
</div>

<div class="mt-8 flex items-center gap-3">
    <button type="submit"
        class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg px-5 py-2.5 transition">
        Simpan
    </button>
    <a href="{{ route('vehicles.index') }}" class="text-sm text-slate-500 hover:text-slate-700">Batal</a>
</div>

<script>
    bindRupiahField('otr_price');
    bindRupiahField('selling_price');
</script>
