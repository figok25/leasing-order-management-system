@extends('layouts.app')

@section('title', 'Pengaturan')

@section('content')
    <div class="px-4 sm:px-6 py-8">
        <div class="mb-6">
            <h1 class="text-lg font-semibold text-slate-800">Pengaturan Dealer</h1>
            <p class="text-sm text-slate-500">Identitas dealer dan format nomor order yang dipakai di seluruh aplikasi.</p>
        </div>

        @if (session('status'))
            <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm px-4 py-3">
                {{ session('status') }}
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm p-6">
                <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="space-y-5">
                    @csrf
                    @method('PUT')

                    <div class="flex items-center gap-4">
                        <div id="logoPreviewBox" class="w-16 h-16 rounded-lg bg-slate-100 border border-slate-200 flex items-center justify-center overflow-hidden shrink-0">
                            @if ($setting->logo_path)
                                <img id="logoPreviewImg" src="{{ Storage::url($setting->logo_path) }}" alt="Logo" class="w-full h-full object-cover">
                            @else
                                <span id="logoPreviewImg" class="text-xs text-slate-400">Logo</span>
                            @endif
                        </div>
                        <div class="flex-1">
                            <label class="block text-sm font-medium text-slate-700 mb-1">Logo Dealer</label>
                            <input type="file" name="logo" id="logoInput" accept=".jpg,.jpeg,.png"
                                class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-slate-100 file:text-slate-600 file:text-sm">
                            @error('logo') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Nama Dealer <span class="text-red-500">*</span></label>
                            <input type="text" name="dealer_name" id="dealerNameInput" value="{{ old('dealer_name', $setting->dealer_name) }}" required
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                            @error('dealer_name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Format Nomor Order <span class="text-red-500">*</span></label>
                            <input type="text" name="order_number_format" value="{{ old('order_number_format', $setting->order_number_format) }}" required
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 font-mono">
                        </div>
                    </div>
                    <p class="text-xs text-slate-400 -mt-3">
                        Gunakan <code class="bg-slate-100 px-1 rounded">{0000}</code> untuk penomoran otomatis.
                        Contoh: <code class="bg-slate-100 px-1 rounded">ORD{0000}</code> → ORD0001, ORD0002, dst.
                    </p>
                    @error('order_number_format') <p class="text-xs text-red-600">{{ $message }}</p> @enderror

                    @php
                        $selectedDocs = old('required_documents_submitted')
                            ? (array) old('required_documents', [])
                            : $setting->requiredDocumentTypes();
                    @endphp
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Dokumen Wajib</label>
                        <p class="text-xs text-slate-400 mb-2">
                            Order baru bisa berstatus "Siap Diajukan" dan diajukan ke leasing setelah semua dokumen di bawah
                            diverifikasi. Kosongkan semua untuk tidak mewajibkan dokumen apa pun.
                        </p>
                        <input type="hidden" name="required_documents_submitted" value="1">
                        <div class="grid grid-cols-2 gap-2">
                            @foreach (\App\Models\Document::requirableTypes() as $type => $label)
                                <label class="flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-700">
                                    <input type="checkbox" name="required_documents[]" value="{{ $type }}"
                                        class="rounded border-slate-300 text-blue-600" @checked(in_array($type, $selectedDocs, true))>
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                        @error('required_documents.*') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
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

                    <div class="pt-2">
                        <button type="submit"
                            class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg px-5 py-2.5 transition">
                            Simpan Pengaturan
                        </button>
                    </div>
                </form>
            </div>

            {{-- Preview live: begini tampilannya di sidebar setiap halaman --}}
            <div class="lg:sticky lg:top-24">
                <p class="text-xs font-medium text-slate-500 mb-2 uppercase tracking-wide">Preview di Sidebar</p>
                <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-4">
                    <div class="flex items-center gap-2 px-1 py-2 border-b border-slate-100">
                        <div class="w-7 h-7 rounded-md bg-slate-100 overflow-hidden flex items-center justify-center shrink-0">
                            <img id="sidebarPreviewImg" src="{{ $setting->logo_path ? Storage::url($setting->logo_path) : '' }}"
                                class="w-full h-full object-cover {{ $setting->logo_path ? '' : 'hidden' }}">
                            <span id="sidebarPreviewInitial" class="text-[10px] text-slate-400 {{ $setting->logo_path ? 'hidden' : '' }}">
                                {{ substr($setting->dealer_name, 0, 1) }}
                            </span>
                        </div>
                        <p id="sidebarPreviewName" class="text-xs text-slate-500 truncate">{{ $setting->dealer_name }}</p>
                    </div>
                    <p class="text-xs text-slate-400 mt-3">
                        Logo & nama ini otomatis tampil di sidebar setiap halaman setelah disimpan.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script>
        const dealerNameInput = document.getElementById('dealerNameInput');
        const sidebarPreviewName = document.getElementById('sidebarPreviewName');
        const sidebarPreviewInitial = document.getElementById('sidebarPreviewInitial');

        dealerNameInput.addEventListener('input', function () {
            const value = this.value || 'Dealer';
            sidebarPreviewName.textContent = value;
            sidebarPreviewInitial.textContent = value.substring(0, 1).toUpperCase();
        });

        document.getElementById('logoInput').addEventListener('change', function (e) {
            const file = e.target.files[0];
            if (!file) return;

            const reader = new FileReader();
            reader.onload = function (event) {
                document.getElementById('logoPreviewBox').innerHTML =
                    `<img src="${event.target.result}" class="w-full h-full object-cover">`;

                const sidebarImg = document.getElementById('sidebarPreviewImg');
                sidebarImg.src = event.target.result;
                sidebarImg.classList.remove('hidden');
                sidebarPreviewInitial.classList.add('hidden');
            };
            reader.readAsDataURL(file);
        });
    </script>
@endsection
