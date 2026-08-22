@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    {{-- Hero --}}
    <div class="bg-gradient-to-br from-blue-600 to-blue-500 px-6 pt-8 pb-10">
        <div class="flex items-start justify-between mb-6">
            <div>
                <p class="text-blue-100 text-sm">Selamat datang,</p>
                <h1 class="text-2xl font-semibold text-white">{{ auth()->user()->name }}</h1>
            </div>
            <a href="{{ route('orders.create') }}"
                class="bg-white text-blue-600 text-sm font-medium rounded-full px-5 py-2.5 hover:bg-blue-50 transition">
                + Order Baru
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            {{-- Order per bulan --}}
            <div class="bg-blue-700/40 backdrop-blur rounded-xl p-5 lg:col-span-1">
                <p class="text-blue-100 text-sm font-medium mb-3">Order per Bulan</p>
                @if ($monthlyChart->sum('total') > 0)
                    <canvas id="chartMonthly" height="140"></canvas>
                @else
                    <div class="h-[140px] flex items-center justify-center text-blue-100/70 text-sm text-center px-4">
                        Belum ada order tercatat.<br>Grafik akan muncul setelah order pertama dibuat.
                    </div>
                @endif
            </div>

            {{-- Order per status --}}
            <div class="bg-blue-700/40 backdrop-blur rounded-xl p-5 lg:col-span-1">
                <p class="text-blue-100 text-sm font-medium mb-3">Order per Status</p>
                @if ($statusChart->sum('total') > 0)
                    <canvas id="chartStatus" height="140"></canvas>
                @else
                    <div class="h-[140px] flex items-center justify-center text-blue-100/70 text-sm text-center px-4">
                        Belum ada order untuk ditampilkan.
                    </div>
                @endif
            </div>

            {{-- Target --}}
            <div class="flex flex-col gap-4 lg:col-span-1">
                <div class="bg-blue-700/40 backdrop-blur rounded-xl p-5">
                    <p class="text-blue-100 text-sm font-medium">Target Bulanan</p>
                    <p class="text-white text-xl font-semibold mt-1">{{ $approvedThisMonth }} / {{ $monthlyTarget }}</p>
                    <div class="mt-2 h-2 rounded-full bg-blue-900/40 overflow-hidden">
                        <div class="h-full bg-white rounded-full"
                            style="width: {{ $monthlyTarget > 0 ? min(100, round($approvedThisMonth / $monthlyTarget * 100)) : 0 }}%">
                        </div>
                    </div>
                </div>
                <div class="bg-blue-700/40 backdrop-blur rounded-xl p-5">
                    <p class="text-blue-100 text-sm font-medium">Target Perusahaan</p>
                    <p class="text-white text-xl font-semibold mt-1">{{ $approvedThisQuarter }} / {{ $companyTarget }}</p>
                    <div class="mt-2 h-2 rounded-full bg-blue-900/40 overflow-hidden">
                        <div class="h-full bg-emerald-300 rounded-full"
                            style="width: {{ $companyTarget > 0 ? min(100, round($approvedThisQuarter / $companyTarget * 100)) : 0 }}%">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Ringkasan angka --}}
    <div class="px-6 -mt-4">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-4">
                <p class="text-xs text-slate-400">Total Order</p>
                <p class="text-xl font-semibold text-slate-800 mt-1">{{ $totalOrders }}</p>
            </div>
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-4">
                <p class="text-xs text-slate-400">Order Hari Ini</p>
                <p class="text-xl font-semibold text-slate-800 mt-1">{{ $ordersToday }}</p>
            </div>
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-4">
                <p class="text-xs text-slate-400">Order Bulan Ini</p>
                <p class="text-xl font-semibold text-slate-800 mt-1">{{ $ordersThisMonth }}</p>
            </div>
        </div>
    </div>

    {{-- Tabel order & top performer --}}
    <div class="px-6 py-8 grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2">
            <h2 class="text-lg font-semibold text-slate-800 mb-3">Order Terbaru</h2>
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                @if ($recentOrders->isEmpty())
                    <div class="p-8 text-center text-sm text-slate-400">
                        Belum ada order. Order yang dibuat akan muncul di sini.
                    </div>
                @else
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs text-slate-400 border-b border-slate-100">
                                <th class="px-5 py-3 font-medium">No. Order</th>
                                <th class="px-5 py-3 font-medium">Customer</th>
                                <th class="px-5 py-3 font-medium">Kendaraan</th>
                                <th class="px-5 py-3 font-medium">Status</th>
                                <th class="px-5 py-3 font-medium text-right">Harga</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentOrders as $order)
                                <tr class="border-b border-slate-50 last:border-0">
                                    <td class="px-5 py-3 font-medium text-blue-600">
                                        <a href="{{ route('orders.show', $order) }}" class="hover:underline">{{ $order->order_number }}</a>
                                    </td>
                                    <td class="px-5 py-3 text-slate-600">{{ $order->customer->name ?? '-' }}</td>
                                    <td class="px-5 py-3 text-slate-600">{{ $order->vehicle->full_name ?? '-' }}</td>
                                    <td class="px-5 py-3">
                                        <span class="text-xs px-2 py-1 rounded-full bg-slate-100 text-slate-600">
                                            {{ $order->status }}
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
        </div>

        <div>
            <h2 class="text-lg font-semibold text-slate-800 mb-3">Top Performers</h2>
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                @if ($topPerformers->isEmpty())
                    <div class="p-8 text-center text-sm text-slate-400">
                        Belum ada order approve bulan ini.
                    </div>
                @else
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs text-slate-400 border-b border-slate-100">
                                <th class="px-5 py-3 font-medium">Sales</th>
                                <th class="px-5 py-3 font-medium text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($topPerformers as $performer)
                                <tr class="border-b border-slate-50 last:border-0">
                                    <td class="px-5 py-3 text-slate-700">{{ $performer->sales->name ?? '-' }}</td>
                                    <td class="px-5 py-3 text-right text-slate-700">
                                        Rp{{ number_format($performer->total_amount, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>

    @if ($monthlyChart->sum('total') > 0 || $statusChart->sum('total') > 0)
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
        <script>
            const chartOptions = {
                plugins: { legend: { display: false } },
                scales: {
                    x: { ticks: { color: '#dbeafe' }, grid: { display: false } },
                    y: { ticks: { color: '#dbeafe' }, grid: { color: 'rgba(255,255,255,0.1)' } },
                },
            };

            @if ($monthlyChart->sum('total') > 0)
                new Chart(document.getElementById('chartMonthly'), {
                    type: 'line',
                    data: {
                        labels: @json($monthlyChart->pluck('label')),
                        datasets: [{
                            data: @json($monthlyChart->pluck('total')),
                            borderColor: '#ffffff',
                            backgroundColor: 'rgba(255,255,255,0.15)',
                            fill: true,
                            tension: 0.35,
                        }],
                    },
                    options: chartOptions,
                });
            @endif

            @if ($statusChart->sum('total') > 0)
                new Chart(document.getElementById('chartStatus'), {
                    type: 'bar',
                    data: {
                        labels: @json($statusChart->pluck('label')),
                        datasets: [{
                            data: @json($statusChart->pluck('total')),
                            backgroundColor: '#ffffff',
                            borderRadius: 4,
                        }],
                    },
                    options: chartOptions,
                });
            @endif
        </script>
    @endif
@endsection
