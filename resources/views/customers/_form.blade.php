@csrf

<div class="space-y-8">
    <div>
        <h2 class="text-sm font-semibold text-slate-700 mb-4">Data Pribadi</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">NIK <span class="text-red-500">*</span></label>
                <input type="text" name="nik" maxlength="16" value="{{ old('nik', $customer->nik ?? '') }}" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                @error('nik') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Lengkap <span class="text-red-500">*</span></label>
                <input type="text" name="name" value="{{ old('name', $customer->name ?? '') }}" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Tempat Lahir</label>
                <input type="text" name="birth_place" value="{{ old('birth_place', $customer->birth_place ?? '') }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Tanggal Lahir</label>
                <input type="date" name="birth_date"
                    value="{{ old('birth_date', isset($customer) && $customer->birth_date ? $customer->birth_date->format('Y-m-d') : '') }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Jenis Kelamin</label>
                <select name="gender"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">- Pilih -</option>
                    <option value="male" @selected(old('gender', $customer->gender ?? '') === 'male')>Laki-laki</option>
                    <option value="female" @selected(old('gender', $customer->gender ?? '') === 'female')>Perempuan</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Status Pernikahan</label>
                <select name="marital_status"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">- Pilih -</option>
                    @foreach (['single' => 'Belum Menikah', 'married' => 'Menikah', 'divorced' => 'Cerai', 'widowed' => 'Janda/Duda'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('marital_status', $customer->marital_status ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">No. HP <span class="text-red-500">*</span></label>
                <input type="text" name="phone" value="{{ old('phone', $customer->phone ?? '') }}" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                @error('phone') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                <input type="email" name="email" value="{{ old('email', $customer->email ?? '') }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
        </div>
    </div>

    <div class="border-t border-slate-100 pt-6">
        <h2 class="text-sm font-semibold text-slate-700 mb-4">Alamat</h2>
        <textarea name="address" rows="2"
            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">{{ old('address', $customer->address ?? '') }}</textarea>
    </div>

    <div class="border-t border-slate-100 pt-6">
        <h2 class="text-sm font-semibold text-slate-700 mb-4">Data Pekerjaan</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Pekerjaan</label>
                <input type="text" name="occupation" value="{{ old('occupation', $customer->occupation ?? '') }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Penghasilan / bulan</label>
                @php $incomeRaw = old('income', $customer->income ?? null); @endphp
                <div class="relative">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm">Rp</span>
                    <input type="text" inputmode="numeric" id="income_display"
                        value="{{ $incomeRaw ? number_format((float) $incomeRaw, 0, ',', '.') : '' }}"
                        class="w-full rounded-lg border border-slate-300 pl-9 pr-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <input type="hidden" id="income" name="income" value="{{ $incomeRaw }}">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Perusahaan</label>
                <input type="text" name="company_name" value="{{ old('company_name', $customer->company_name ?? '') }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div class="md:col-span-3">
                <label class="block text-sm font-medium text-slate-700 mb-1">Alamat Perusahaan</label>
                <textarea name="company_address" rows="2"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">{{ old('company_address', $customer->company_address ?? '') }}</textarea>
            </div>
        </div>
    </div>
</div>

<div class="mt-8 flex items-center gap-3">
    <button type="submit"
        class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg px-5 py-2.5 transition">
        Simpan
    </button>
    <a href="{{ route('customers.index') }}" class="text-sm text-slate-500 hover:text-slate-700">Batal</a>
</div>

<script>
    bindRupiahField('income');
</script>
