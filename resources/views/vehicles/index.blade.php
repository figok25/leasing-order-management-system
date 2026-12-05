@extends('layouts.app')

@section('title', 'Kendaraan')

@section('content')
    <div class="px-6 py-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-lg font-semibold text-slate-800">Kendaraan</h1>
                <p class="text-sm text-slate-500">Daftar unit kendaraan yang tersedia di dealer.</p>
            </div>
            <a href="{{ route('vehicles.create') }}"
                class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg px-4 py-2.5 transition">
                + Tambah Kendaraan
            </a>
        </div>

        @if ($errors->any())
            <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3">
                {{ $errors->first() }}
            </div>
        @endif

        @if (session('status'))
            <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm px-4 py-3">
                {{ session('status') }}
            </div>
        @endif

        @include('partials.trash-tabs', ['route' => 'vehicles.index', 'trashed' => $trashed])

        <form method="GET" class="mb-4 flex flex-wrap items-center gap-3">
            @if ($trashed)
                <input type="hidden" name="trashed" value="1">
            @endif
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari merk, model, atau warna..."
                class="w-full max-w-md rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">

            <select name="status" onchange="this.form.submit()"
                class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="">Semua Status</option>
                <option value="available" @selected(request('status') === 'available')>Available</option>
                <option value="reserved" @selected(request('status') === 'reserved')>Reserved</option>
                <option value="sold" @selected(request('status') === 'sold')>Sold</option>
            </select>
        </form>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            @if ($vehicles->isEmpty())
                <div class="p-10 text-center text-sm text-slate-400">
                    @if (request('q') || request('status'))
                        Tidak ada kendaraan yang cocok dengan filter.
                    @else
                        Belum ada kendaraan. Klik "Tambah Kendaraan" untuk mendaftarkan yang pertama.
                    @endif
                </div>
            @else
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs text-slate-400 border-b border-slate-100">
                            <th class="px-5 py-3 font-medium">Merk / Model</th>
                            <th class="px-5 py-3 font-medium">Tahun</th>
                            <th class="px-5 py-3 font-medium">Warna</th>
                            <th class="px-5 py-3 font-medium text-right">Harga OTR</th>
                            <th class="px-5 py-3 font-medium text-right">Harga Jual</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                            <th class="px-5 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($vehicles as $vehicle)
                            <tr class="border-b border-slate-50 last:border-0">
                                <td class="px-5 py-3 font-medium text-slate-700">{{ $vehicle->brand }} {{ $vehicle->model }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $vehicle->year }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $vehicle->color ?? '-' }}</td>
                                <td class="px-5 py-3 text-right text-slate-600">Rp{{ number_format($vehicle->otr_price, 0, ',', '.') }}</td>
                                <td class="px-5 py-3 text-right text-slate-600">Rp{{ number_format($vehicle->selling_price, 0, ',', '.') }}</td>
                                <td class="px-5 py-3">
                                    @php
                                        $statusColor = match ($vehicle->status) {
                                            'available' => 'bg-emerald-100 text-emerald-700',
                                            'reserved' => 'bg-amber-100 text-amber-700',
                                            'sold' => 'bg-slate-200 text-slate-600',
                                        };
                                    @endphp
                                    <span class="text-xs px-2 py-1 rounded-full {{ $statusColor }}">{{ ucfirst($vehicle->status) }}</span>
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end gap-3">
                                        @if ($trashed)
                                            <form method="POST" action="{{ route('vehicles.restore', $vehicle->id) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="text-emerald-600 hover:underline">Pulihkan</button>
                                            </form>
                                        @else
                                        <a href="{{ route('vehicles.edit', $vehicle) }}"
                                            class="text-blue-600 hover:underline">Ubah</a>
                                        @if (auth()->user()->isAdmin())
                                            <form method="POST" action="{{ route('vehicles.destroy', $vehicle) }}"
                                                onsubmit="return confirm('Hapus {{ $vehicle->brand }} {{ $vehicle->model }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:underline">Hapus</button>
                                            </form>
                                        @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        <div class="mt-4">
            {{ $vehicles->links() }}
        </div>
    </div>
@endsection
