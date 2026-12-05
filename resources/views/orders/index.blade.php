@extends('layouts.app')

@section('title', 'Order')

@section('content')
    <div class="px-6 py-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-lg font-semibold text-slate-800">Order Leasing</h1>
                <p class="text-sm text-slate-500">Daftar order kendaraan yang diajukan ke leasing.</p>
            </div>
            <a href="{{ route('orders.create') }}"
                class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg px-4 py-2.5 transition">
                + Order Baru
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

        <form method="GET" class="mb-4 flex flex-wrap items-center gap-3">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari no. order atau nama customer..."
                class="w-full max-w-md rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">

            <select name="status" onchange="this.form.submit()"
                class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="">Semua Status</option>
                @foreach ($statusLabels as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </form>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            @if ($orders->isEmpty())
                <div class="p-10 text-center text-sm text-slate-400">
                    @if (request('q') || request('status'))
                        Tidak ada order yang cocok dengan filter.
                    @else
                        Belum ada order. Klik "Order Baru" untuk membuat yang pertama.
                    @endif
                </div>
            @else
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs text-slate-400 border-b border-slate-100">
                            <th class="px-5 py-3 font-medium">No. Order</th>
                            <th class="px-5 py-3 font-medium">Tanggal</th>
                            <th class="px-5 py-3 font-medium">Customer</th>
                            <th class="px-5 py-3 font-medium">Kendaraan</th>
                            <th class="px-5 py-3 font-medium">Sales</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                            <th class="px-5 py-3 font-medium text-right">Harga</th>
                            <th class="px-5 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr class="border-b border-slate-50 last:border-0">
                                <td class="px-5 py-3 font-medium text-blue-600">
                                    <a href="{{ route('orders.show', $order) }}" class="hover:underline">{{ $order->order_number }}</a>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $order->order_date->format('d/m/Y') }}</td>
                                <td class="px-5 py-3 text-slate-700">{{ $order->customer->name ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $order->vehicle->full_name ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $order->sales->name ?? '-' }}</td>
                                <td class="px-5 py-3">
                                    <span class="text-xs px-2 py-1 rounded-full bg-slate-100 text-slate-600">
                                        {{ $statusLabels[$order->status] ?? $order->status }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right text-slate-700">
                                    Rp{{ number_format($order->price, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end gap-3">
                                        <a href="{{ route('orders.show', $order) }}" class="text-slate-500 hover:underline">Detail</a>
                                        <a href="{{ route('orders.edit', $order) }}"
                                            class="text-blue-600 hover:underline">Ubah</a>
                                        @if (auth()->user()->isAdmin())
                                            <form method="POST" action="{{ route('orders.destroy', $order) }}"
                                                onsubmit="return confirm('Hapus order {{ $order->order_number }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:underline">Hapus</button>
                                            </form>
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
            {{ $orders->links() }}
        </div>
    </div>
@endsection
