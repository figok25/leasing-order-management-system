@extends('layouts.app')

@section('title', 'Dashboard')

@php
    $iconPaths = [
        'cart' => 'M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 1.98-4.804 2.545-7.454a1.125 1.125 0 00-1.11-1.336H5.106M7.5 14.25L5.106 5.272M6 18.75a.75.75 0 11-1.5 0 .75.75 0 011.5 0zM18 18.75a.75.75 0 11-1.5 0 .75.75 0 011.5 0z',
        'check-list' => 'M9 12.75L11.25 15 15 9.75m-3-7.5a8.25 8.25 0 100 16.5 8.25 8.25 0 000-16.5z',
        'users' => 'M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z',
        'check-circle' => 'M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        'x-circle' => 'M9.75 9.75l4.5 4.5m0-4.5l-4.5 4.5M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        'plus' => 'M12 4.5v15m7.5-7.5h-15',
        'file' => 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m6 12l3-3m0 0l-3-3m3 3h-9',
        'edit' => 'M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L6.832 19.82a4.5 4.5 0 01-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 011.13-1.897L16.863 4.487z',
    ];
    $colorMap = [
        'blue' => ['bg' => 'bg-blue-50', 'text' => 'text-blue-600'],
        'emerald' => ['bg' => 'bg-emerald-50', 'text' => 'text-emerald-600'],
        'amber' => ['bg' => 'bg-amber-50', 'text' => 'text-amber-600'],
        'violet' => ['bg' => 'bg-violet-50', 'text' => 'text-violet-600'],
        'red' => ['bg' => 'bg-red-50', 'text' => 'text-red-600'],
        'slate' => ['bg' => 'bg-slate-100', 'text' => 'text-slate-500'],
    ];
@endphp

@section('content')
    <div class="px-4 sm:px-6 py-8">
        {{-- Header --}}
        <div class="flex flex-wrap items-start justify-between gap-3 mb-6">
            <div>
                <p class="text-slate-500 text-sm">Selamat datang kembali,</p>
                <h1 class="text-2xl font-semibold text-slate-800">{{ auth()->user()->name }}!</h1>
                <p class="text-sm text-slate-500 mt-1">Berikut ringkasan aktivitas sistem hari ini.</p>
            </div>
            <div class="flex items-center gap-2">
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('audit-logs.index') }}"
                        class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg px-4 py-2.5 transition">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        View Logs
                    </a>
                @endif
                <a href="{{ route('orders.create') }}"
                    class="bg-slate-800 hover:bg-slate-900 text-white text-sm font-medium rounded-lg px-4 py-2.5 transition">
                    + Order Baru
                </a>
            </div>
        </div>

        {{-- Stat cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
            @foreach ($statCards as $card)
                @php $c = $colorMap[$card['color']]; @endphp
                <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-4">
                    <div class="w-10 h-10 rounded-lg {{ $c['bg'] }} {{ $c['text'] }} flex items-center justify-center mb-3">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconPaths[$card['icon']] }}" />
                        </svg>
                    </div>
                    <p class="text-2xl font-semibold text-slate-800">{{ $card['total'] }}</p>
                    <p class="text-xs text-slate-500">{{ $card['label'] }}</p>
                    <p class="text-xs mt-1 {{ $card['change'] >= 0 ? 'text-emerald-600' : 'text-red-500' }}">
                        {{ $card['change'] >= 0 ? '▲' : '▼' }} {{ abs($card['change']) }}% dari minggu lalu
                    </p>
                </div>
            @endforeach
        </div>

        {{-- Chart row --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
            <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm p-5">
                <p class="text-sm font-semibold text-slate-700 mb-4">Grafik Order Periode</p>
                @if ($periodChart->sum('order') > 0)
                    <div class="h-[260px]">
                        <canvas id="chartPeriod"></canvas>
                    </div>
                @else
                    <div class="h-[220px] flex items-center justify-center text-slate-400 text-sm text-center px-4">
                        Belum ada order tercatat.<br>Grafik akan muncul setelah order pertama dibuat.
                    </div>
                @endif
            </div>

            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
                <p class="text-sm font-semibold text-slate-700 mb-4">Status Pengajuan</p>
                @if ($statusDonut->isNotEmpty())
                    <div class="h-[190px]">
                        <canvas id="chartStatusDonut"></canvas>
                    </div>
                    <div class="mt-4 space-y-2">
                        @foreach ($statusDonut as $slice)
                            <div class="flex items-center justify-between text-xs">
                                <span class="flex items-center gap-2 text-slate-600">
                                    <span class="w-2.5 h-2.5 rounded-full" style="background-color: {{ $slice['color'] }}"></span>
                                    {{ $slice['label'] }}
                                </span>
                                <span class="text-slate-500">{{ $slice['total'] }} ({{ $slice['percent'] }}%)</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="h-[220px] flex items-center justify-center text-slate-400 text-sm text-center px-4">
                        Belum ada order untuk ditampilkan.
                    </div>
                @endif
            </div>
        </div>

        {{-- Bottom row --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Top Leasing --}}
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 flex flex-col">
                <p class="text-sm font-semibold text-slate-700 mb-4">Top Leasing (Approve Terbanyak)</p>
                <div class="space-y-3 flex-1">
                    @forelse ($topLeasing as $i => $row)
                        <div class="flex items-center gap-3 text-sm">
                            <span class="text-slate-400 w-4 shrink-0">{{ $i + 1 }}.</span>
                            <span class="text-slate-600 w-28 shrink-0 truncate">{{ $row->leasing->name }}</span>
                            <div class="flex-1 h-2 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full bg-blue-500 rounded-full" style="width: {{ round($row->total / $topLeasingMax * 100) }}%"></div>
                            </div>
                            <span class="text-slate-500 text-xs w-6 text-right shrink-0">{{ $row->total }}</span>
                        </div>
                    @empty
                        <p class="text-sm text-slate-400">Belum ada pengajuan yang approve.</p>
                    @endforelse
                </div>
                <a href="{{ route('leasings.index') }}" class="text-xs text-blue-600 hover:underline mt-4 inline-flex items-center gap-1">
                    Lihat semua leasing
                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" /></svg>
                </a>
            </div>

            {{-- Order Terbaru --}}
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 flex flex-col">
                <p class="text-sm font-semibold text-slate-700 mb-4">Order Terbaru</p>
                <div class="space-y-3 flex-1">
                    @forelse ($recentOrders as $order)
                        <div class="flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <a href="{{ route('orders.show', $order) }}" class="text-sm font-medium text-blue-600 hover:underline">{{ $order->order_number }}</a>
                                <p class="text-xs text-slate-500 truncate">{{ $order->customer->name ?? '-' }}</p>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="text-xs px-2 py-1 rounded-full bg-slate-100 text-slate-600">{{ $statusLabels[$order->status] ?? $order->status }}</span>
                                <p class="text-[11px] text-slate-400 mt-1">{{ $order->created_at->diffForHumans() }}</p>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-400">Belum ada order.</p>
                    @endforelse
                </div>
                <a href="{{ route('orders.index') }}" class="text-xs text-blue-600 hover:underline mt-4 inline-flex items-center gap-1">
                    Lihat semua order
                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" /></svg>
                </a>
            </div>

            {{-- Aktivitas Terkini --}}
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 flex flex-col">
                <p class="text-sm font-semibold text-slate-700 mb-4">Aktivitas Terkini</p>
                <div class="space-y-4 flex-1">
                    @forelse ($recentActivity as $activity)
                        @php
                            $desc = $activity->description ?? '';
                            [$actIcon, $actColor] = match (true) {
                                str_contains($desc, 'dibuat') => ['plus', 'emerald'],
                                str_contains($desc, 'Approve') => ['check-circle', 'emerald'],
                                str_contains($desc, 'Reject') => ['x-circle', 'red'],
                                str_contains($desc, 'Diajukan') => ['file', 'blue'],
                                default => ['edit', 'amber'],
                            };
                            $c = $colorMap[$actColor];
                        @endphp
                        <div class="flex items-start gap-3">
                            <span class="w-8 h-8 rounded-full {{ $c['bg'] }} {{ $c['text'] }} flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconPaths[$actIcon] }}" />
                                </svg>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm text-slate-700">{{ $desc }}</p>
                                <p class="text-xs text-slate-400">
                                    {{ $activity->order->order_number ?? '' }} oleh {{ $activity->user->name ?? 'Sistem' }}
                                    · {{ $activity->created_at->diffForHumans() }}
                                </p>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-400">Belum ada aktivitas.</p>
                    @endforelse
                </div>
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('audit-logs.index') }}" class="text-xs text-blue-600 hover:underline mt-4 inline-flex items-center gap-1">
                        Lihat semua aktivitas
                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" /></svg>
                    </a>
                @endif
            </div>
        </div>

        <div class="flex items-center justify-between text-xs text-slate-400 mt-8">
            <span>© {{ now()->year }} LOMS - Leasing Order Management System</span>
            <span>Version 1.0.0</span>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
    <script>
        @if ($periodChart->sum('order') > 0)
            new Chart(document.getElementById('chartPeriod'), {
                type: 'line',
                data: {
                    labels: @json($periodChart->pluck('label')),
                    datasets: [
                        {
                            label: 'Order',
                            data: @json($periodChart->pluck('order')),
                            borderColor: '#285c87',
                            backgroundColor: 'rgba(40,92,135,0.10)',
                            fill: true,
                            tension: 0.35,
                        },
                        {
                            label: 'Approve',
                            data: @json($periodChart->pluck('approve')),
                            borderColor: '#b27d26',
                            backgroundColor: 'rgba(178,125,38,0.12)',
                            fill: true,
                            tension: 0.35,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'top', align: 'end', labels: { boxWidth: 10, usePointStyle: true } } },
                    scales: {
                        x: { grid: { display: false } },
                        y: { grid: { color: '#f1f5f9' }, beginAtZero: true },
                    },
                },
            });
        @endif

        @if ($statusDonut->isNotEmpty())
            new Chart(document.getElementById('chartStatusDonut'), {
                type: 'doughnut',
                data: {
                    labels: @json($statusDonut->pluck('label')),
                    datasets: [{
                        data: @json($statusDonut->pluck('total')),
                        backgroundColor: @json($statusDonut->pluck('color')),
                        borderWidth: 0,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '68%',
                    plugins: { legend: { display: false } },
                },
            });
        @endif
    </script>
@endsection
