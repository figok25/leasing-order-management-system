@extends('layouts.app')

@section('title', 'Pengaturan')

@section('content')
    <div class="px-6 py-8 max-w-2xl">
        <div class="mb-6">
            <h1 class="text-lg font-semibold text-slate-800">Pengaturan Dealer</h1>
            <p class="text-sm text-slate-500">Identitas dealer dan format nomor order yang dipakai di seluruh aplikasi.</p>
        </div>

        @if (session('status'))
            <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm px-4 py-3">
                {{ session('status') }}
            </div>
        @endif

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
            <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="space-y-5">
                @csrf
                @method('PUT')

                <div class="flex items-center gap-4">
                    <div class="w-16 h-16 rounded-lg bg-slate-100 border border-slate-200 flex items-center justify-center overflow-hidden">
                        @if ($setting->logo_path)
                            <img src="{{ Storage::url($setting->logo_path) }}" alt="Logo" class="w-full h-full object-cover">
                        @else
                            <span class="text-xs text-slate-400">Logo</span>
                        @endif
                    </div>
                    <div class="flex-1">
                        <label class="block text-sm font-medium text-slate-700 mb-1">Logo Dealer</label>
                        <input type="file" name="logo" accept=".jpg,.jpeg,.png,.svg"
                            class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-slate-100 file:text-slate-600 file:text-sm">
                        @error('logo') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nama Dealer <span class="text-red-500">*</span></label>
                    <input type="text" name="dealer_name" value="{{ old('dealer_name', $setting->dealer_name) }}" required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    @error('dealer_name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Alamat</label>
                    <textarea name="address" rows="2"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">{{ old('address', $setting->address) }}</textarea>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Telepon</label>
                        <input type="text" name="phone" value="{{ old('phone', $setting->phone) }}"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                        <input type="email" name="email" value="{{ old('email', $setting->email) }}"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        @error('email') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Format Nomor Order <span class="text-red-500">*</span></label>
                    <input type="text" name="order_number_format" value="{{ old('order_number_format', $setting->order_number_format) }}" required
                        class="w-full max-w-xs rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 font-mono">
                    <p class="text-xs text-slate-400 mt-1">
                        Gunakan <code class="bg-slate-100 px-1 rounded">{0000}</code> untuk penomoran otomatis.
                        Contoh: <code class="bg-slate-100 px-1 rounded">ORD{0000}</code> → ORD0001, ORD0002, dst.
                    </p>
                    @error('order_number_format') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="pt-2">
                    <button type="submit"
                        class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg px-5 py-2.5 transition">
                        Simpan Pengaturan
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
