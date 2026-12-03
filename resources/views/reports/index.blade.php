@extends('layouts.app')

@section('title', 'Laporan Order')

@section('content')
    <div class="px-6 py-8">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
            <div>
                <h1 class="text-lg font-semibold text-slate-800">Laporan Order</h1>
                <p class="text-sm text-slate-500">Rekap order berdasarkan periode, sales, leasing, dan status.</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('reports.orders.export', request()->query()) }}"
                    class="bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium rounded-lg px-4 py-2.5 transition">
                    Export Excel
                </a>
                <a href="{{ route('reports.orders.pdf', request()->query()) }}" target="_blank"
                    class="bg-slate-700 hover:bg-slate-800 text-white text-sm font-medium rounded-lg px-4 py-2.5 transition">
                    Export PDF
                </a>
            </div>
        </div>

        @if ($errors->any())
            <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Filter --}}
        <form method="GET" class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 mb-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Dari Tanggal</label>
                    <input type="date" name="date_from" value="{{ request('date_from') }}"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Sampai Tanggal</label>
                    <input type="date" name="date_to" value="{{ request('date_to') }}"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Sales</label>
                    <select name="sales_id"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Semua Sales</option>
                        @foreach ($salesUsers as $sales)
                            <option value="{{ $sales->id }}" @selected(request('sales_id') == $sales->id)>{{ $sales->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Leasing</label>
                    <select name="target_leasing_id"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Semua Leasing</option>
                        @foreach ($leasings as $leasing)
                            <option value="{{ $leasing->id }}" @selected(request('target_leasing_id') == $leasing->id)>{{ $leasing->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Status</label>
                    <select name="status"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Semua Status</option>
                        @foreach ($statusLabels as $value => $label)
                            <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="mt-4 flex items-center gap-3">
                <button type="submit"
                    class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg px-4 py-2.5 transition">
                    Terapkan Filter
                </button>
                <a href="{{ route('reports.orders') }}" class="text-sm text-slate-500 hover:text-slate-700">Reset</a>
            </div>
        </form>

        {{-- Ringkasan --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-4">
                <p class="text-xs text-slate-400">Total Order</p>
                <p class="text-xl font-semibold text-slate-800 mt-1">{{ $totalOrders }}</p>
            </div>
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-4">
                <p class="text-xs text-slate-400">Total Nilai</p>
                <p class="text-xl font-semibold text-slate-800 mt-1">Rp{{ number_format($totalValue, 0, ',', '.') }}</p>
            </div>
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-4">
                <p class="text-xs text-slate-400">Order Approve</p>
                <p class="text-xl font-semibold text-slate-800 mt-1">{{ $approvedCount }}</p>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            @if ($orders->isEmpty())
                <div class="p-10 text-center text-sm text-slate-400">
                    Tidak ada order yang cocok dengan filter.
                </div>
            @else
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs text-slate-400 border-b border-slate-100">
                            <th class="px-5 py-3 font-medium">No. Order</th>
                            <th class="px-5 py-3 font-medium">Tanggal</th>
                            <th class="px-5 py-3 font-medium">Customer</th>
                            <th class="px-5 py-3 font-medium">Sales</th>
                            <th class="px-5 py-3 font-medium">Leasing</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                            <th class="px-5 py-3 font-medium text-right">Harga</th>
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
                                <td class="px-5 py-3 text-slate-600">{{ $order->sales->name ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $order->targetLeasing->name ?? '-' }}</td>
                                <td class="px-5 py-3">
                                    <span class="text-xs px-2 py-1 rounded-full bg-slate-100 text-slate-600">
                                        {{ $statusLabels[$order->status] ?? $order->status }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right text-slate-700">
                                    Rp{{ number_format($order->price, 0, ',', '.') }}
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
