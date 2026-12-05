@extends('layouts.app')

@section('title', 'Customer')

@section('content')
    <div class="px-6 py-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-lg font-semibold text-slate-800">Customer</h1>
                <p class="text-sm text-slate-500">Daftar customer yang terdaftar di dealer.</p>
            </div>
            <a href="{{ route('customers.create') }}"
                class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg px-4 py-2.5 transition">
                + Tambah Customer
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

        @include('partials.trash-tabs', ['route' => 'customers.index', 'trashed' => $trashed])

        <form method="GET" class="mb-4">
            @if ($trashed)
                <input type="hidden" name="trashed" value="1">
            @endif
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama, NIK, no. customer, atau telepon..."
                class="w-full max-w-md rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
        </form>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            @if ($customers->isEmpty())
                <div class="p-10 text-center text-sm text-slate-400">
                    @if (request('q'))
                        Tidak ada customer yang cocok dengan pencarian "{{ request('q') }}".
                    @else
                        Belum ada customer. Klik "Tambah Customer" untuk mendaftarkan yang pertama.
                    @endif
                </div>
            @else
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs text-slate-400 border-b border-slate-100">
                            <th class="px-5 py-3 font-medium">No. Customer</th>
                            <th class="px-5 py-3 font-medium">Nama</th>
                            <th class="px-5 py-3 font-medium">NIK</th>
                            <th class="px-5 py-3 font-medium">Telepon</th>
                            <th class="px-5 py-3 font-medium">Pekerjaan</th>
                            <th class="px-5 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($customers as $customer)
                            <tr class="border-b border-slate-50 last:border-0">
                                <td class="px-5 py-3 font-medium text-blue-600">{{ $customer->customer_number }}</td>
                                <td class="px-5 py-3 text-slate-700">{{ $customer->name }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $customer->nik }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $customer->phone }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $customer->occupation ?? '-' }}</td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end gap-3">
                                        @if ($trashed)
                                            <form method="POST" action="{{ route('customers.restore', $customer->id) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="text-emerald-600 hover:underline">Pulihkan</button>
                                            </form>
                                        @else
                                        <a href="{{ route('customers.edit', $customer) }}"
                                            class="text-blue-600 hover:underline">Ubah</a>
                                        @if (auth()->user()->isAdmin())
                                            <form method="POST" action="{{ route('customers.destroy', $customer) }}"
                                                onsubmit="return confirm('Hapus customer {{ $customer->name }}?')">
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
            {{ $customers->links() }}
        </div>
    </div>
@endsection
