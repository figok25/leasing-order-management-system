@extends('layouts.app')

@section('title', 'Leasing')

@section('content')
    <div class="px-6 py-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-lg font-semibold text-slate-800">Leasing</h1>
                <p class="text-sm text-slate-500">Daftar perusahaan leasing rekanan dealer.</p>
            </div>
            <a href="{{ route('leasings.create') }}"
                class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg px-4 py-2.5 transition">
                + Tambah Leasing
            </a>
        </div>

        @if (session('status'))
            <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm px-4 py-3">
                {{ session('status') }}
            </div>
        @endif

        @include('partials.trash-tabs', ['route' => 'leasings.index', 'trashed' => $trashed])

        <form method="GET" class="mb-4">
            @if ($trashed)
                <input type="hidden" name="trashed" value="1">
            @endif
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama, kode, atau PIC..."
                class="w-full max-w-md rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
        </form>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            @if ($leasings->isEmpty())
                <div class="p-10 text-center text-sm text-slate-400">
                    @if (request('q'))
                        Tidak ada leasing yang cocok dengan pencarian "{{ request('q') }}".
                    @else
                        Belum ada leasing. Klik "Tambah Leasing" untuk mendaftarkan yang pertama.
                    @endif
                </div>
            @else
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs text-slate-400 border-b border-slate-100">
                            <th class="px-5 py-3 font-medium">Kode</th>
                            <th class="px-5 py-3 font-medium">Nama</th>
                            <th class="px-5 py-3 font-medium">PIC</th>
                            <th class="px-5 py-3 font-medium">Kontak</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                            <th class="px-5 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($leasings as $leasing)
                            <tr class="border-b border-slate-50 last:border-0">
                                <td class="px-5 py-3 font-medium text-blue-600">{{ $leasing->code }}</td>
                                <td class="px-5 py-3 text-slate-700">{{ $leasing->name }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $leasing->pic_name ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600">
                                    {{ $leasing->phone ?? '-' }}
                                    @if ($leasing->email)
                                        <div class="text-xs text-slate-400">{{ $leasing->email }}</div>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    @if ($leasing->is_active)
                                        <span class="text-xs px-2 py-1 rounded-full bg-emerald-100 text-emerald-700">Aktif</span>
                                    @else
                                        <span class="text-xs px-2 py-1 rounded-full bg-slate-200 text-slate-600">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end gap-3">
                                        @if ($trashed)
                                            <form method="POST" action="{{ route('leasings.restore', $leasing->id) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="text-emerald-600 hover:underline">Pulihkan</button>
                                            </form>
                                        @else
                                        <a href="{{ route('leasings.edit', $leasing) }}"
                                            class="text-blue-600 hover:underline">Ubah</a>
                                        @if (auth()->user()->isAdmin())
                                            <form method="POST" action="{{ route('leasings.destroy', $leasing) }}"
                                                onsubmit="return confirm('Hapus leasing {{ $leasing->name }}?')">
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
            {{ $leasings->links() }}
        </div>
    </div>
@endsection
