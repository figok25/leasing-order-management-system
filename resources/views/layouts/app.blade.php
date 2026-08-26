<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') - LOMS</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @php
        $roleLabels = ['admin' => 'Administrator', 'supervisor' => 'Supervisor', 'sales' => 'Sales'];
        $currentRoleLabel = $roleLabels[auth()->user()->role] ?? ucfirst(auth()->user()->role);
    @endphp

    <script>
        /**
         * Binding input Rupiah generik: pasangan <input id="{name}_display"> (tampilan berformat)
         * dan <input type="hidden" id="{name}"> (nilai asli angka polos yang dikirim ke server).
         * Dipakai di semua form yang punya field nominal (harga, DP, penghasilan, dst).
         * Didefinisikan di <head> supaya siap dipanggil sebelum script di tiap form dieksekusi.
         */
        function bindRupiahField(name, onChange) {
            const display = document.getElementById(name + '_display');
            const hidden = document.getElementById(name);
            if (!display || !hidden) return null;

            function format(raw) {
                return raw ? new Intl.NumberFormat('id-ID').format(parseInt(raw, 10)) : '';
            }

            function setRaw(raw) {
                hidden.value = raw || '0';
                display.value = format(raw);
            }

            display.addEventListener('input', function () {
                const raw = display.value.replace(/\D/g, '');
                setRaw(raw);
                if (onChange) onChange();
            });

            return {
                setRaw,
                get raw() { return hidden.value; },
            };
        }
    </script>
</head>
<body class="min-h-screen bg-slate-50 text-slate-800">

    {{-- ============ SIDEBAR ============ --}}
    <aside id="sidebar"
        class="fixed inset-y-0 left-0 z-40 w-64 bg-white border-r border-slate-200 flex flex-col -translate-x-full transition-transform duration-200 lg:translate-x-0">

        {{-- Brand + identitas dealer --}}
        <div class="h-16 flex items-center gap-3 px-5 border-b border-slate-100 shrink-0">
            <span class="w-9 h-9 shrink-0 flex items-center justify-center">
                <svg class="w-8 h-8 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.25h5.478a2.25 2.25 0 012.121 1.507l1.104 3.113M14.25 18.75V7.5m0 11.25H9.75" />
                </svg>
            </span>
            <div class="sidebar-label leading-tight overflow-hidden">
                <p class="font-semibold text-slate-800 text-sm">LOMS</p>
                <p class="text-[11px] text-slate-400 leading-snug">Leasing Order<br>Management System</p>
            </div>
            <button type="button" onclick="closeSidebar()" class="ml-auto lg:hidden text-slate-400 hover:text-slate-600">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Identitas dealer aktif (dari Pengaturan) --}}
        <div class="sidebar-label px-5 py-3 border-b border-slate-100 flex items-center gap-2">
            <div class="w-7 h-7 rounded-md bg-slate-100 overflow-hidden flex items-center justify-center shrink-0">
                @if ($appSetting->logo_path)
                    <img src="{{ Storage::url($appSetting->logo_path) }}" alt="Logo" class="w-full h-full object-cover">
                @else
                    <span class="text-[10px] text-slate-400">{{ substr($appSetting->dealer_name, 0, 1) }}</span>
                @endif
            </div>
            <p class="text-xs text-slate-500 truncate">{{ $appSetting->dealer_name }}</p>
        </div>

        {{-- Nav --}}
        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-6 text-sm">
            <div>
                <p class="sidebar-label px-3 mb-2 text-[11px] font-semibold text-slate-400 uppercase tracking-wide">Main</p>
                <div class="space-y-1">
                    <a href="{{ route('dashboard') }}"
                        class="flex items-center gap-3 pl-[9px] pr-3 py-2 rounded-lg font-medium border-l-[3px] transition-colors {{ request()->routeIs('dashboard') ? 'bg-blue-50 text-blue-600 border-amber-500' : 'text-slate-600 hover:bg-slate-50 border-transparent' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                        </svg>
                        <span class="sidebar-label">Dashboard</span>
                    </a>
                    <a href="{{ route('orders.index') }}"
                        class="flex items-center gap-3 pl-[9px] pr-3 py-2 rounded-lg font-medium border-l-[3px] transition-colors {{ request()->routeIs('orders.*') ? 'bg-blue-50 text-blue-600 border-amber-500' : 'text-slate-600 hover:bg-slate-50 border-transparent' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 1.980-4.804 2.545-7.454a1.125 1.125 0 00-1.11-1.336H5.106M7.5 14.25L5.106 5.272M6 18.75a.75.75 0 11-1.5 0 .75.75 0 011.5 0zM18 18.75a.75.75 0 11-1.5 0 .75.75 0 011.5 0z" />
                        </svg>
                        <span class="sidebar-label">Order Leasing</span>
                    </a>
                </div>
            </div>

            <div>
                <p class="sidebar-label px-3 mb-2 text-[11px] font-semibold text-slate-400 uppercase tracking-wide">Master Data</p>
                <div class="space-y-1">
                    <a href="{{ route('customers.index') }}"
                        class="flex items-center gap-3 pl-[9px] pr-3 py-2 rounded-lg font-medium border-l-[3px] transition-colors {{ request()->routeIs('customers.*') ? 'bg-blue-50 text-blue-600 border-amber-500' : 'text-slate-600 hover:bg-slate-50 border-transparent' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                        </svg>
                        <span class="sidebar-label">Customer</span>
                    </a>
                    <a href="{{ route('vehicles.index') }}"
                        class="flex items-center gap-3 pl-[9px] pr-3 py-2 rounded-lg font-medium border-l-[3px] transition-colors {{ request()->routeIs('vehicles.*') ? 'bg-blue-50 text-blue-600 border-amber-500' : 'text-slate-600 hover:bg-slate-50 border-transparent' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.25h5.478a2.25 2.25 0 012.121 1.507l1.104 3.113M14.25 18.75V7.5m0 11.25H9.75" />
                        </svg>
                        <span class="sidebar-label">Kendaraan</span>
                    </a>
                    <a href="{{ route('leasings.index') }}"
                        class="flex items-center gap-3 pl-[9px] pr-3 py-2 rounded-lg font-medium border-l-[3px] transition-colors {{ request()->routeIs('leasings.*') ? 'bg-blue-50 text-blue-600 border-amber-500' : 'text-slate-600 hover:bg-slate-50 border-transparent' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21" />
                        </svg>
                        <span class="sidebar-label">Leasing</span>
                    </a>
                </div>
            </div>

            @if (in_array(auth()->user()->role, ['admin', 'supervisor']))
                <div>
                    <p class="sidebar-label px-3 mb-2 text-[11px] font-semibold text-slate-400 uppercase tracking-wide">Laporan</p>
                    <div class="space-y-1">
                        <a href="{{ route('reports.orders') }}"
                            class="flex items-center gap-3 pl-[9px] pr-3 py-2 rounded-lg font-medium border-l-[3px] transition-colors {{ request()->routeIs('reports.*') ? 'bg-blue-50 text-blue-600 border-amber-500' : 'text-slate-600 hover:bg-slate-50 border-transparent' }}">
                            <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                            </svg>
                            <span class="sidebar-label">Laporan Order</span>
                        </a>
                    </div>
                </div>
            @endif

            @if (auth()->user()->isAdmin())
                <div>
                    <p class="sidebar-label px-3 mb-2 text-[11px] font-semibold text-slate-400 uppercase tracking-wide">Pengaturan</p>
                    <div class="space-y-1">
                        <a href="{{ route('users.index') }}"
                            class="flex items-center gap-3 pl-[9px] pr-3 py-2 rounded-lg font-medium border-l-[3px] transition-colors {{ request()->routeIs('users.*') ? 'bg-blue-50 text-blue-600 border-amber-500' : 'text-slate-600 hover:bg-slate-50 border-transparent' }}">
                            <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" />
                            </svg>
                            <span class="sidebar-label">User Management</span>
                        </a>
                        <a href="{{ route('settings.edit') }}"
                            class="flex items-center gap-3 pl-[9px] pr-3 py-2 rounded-lg font-medium border-l-[3px] transition-colors {{ request()->routeIs('settings.*') ? 'bg-blue-50 text-blue-600 border-amber-500' : 'text-slate-600 hover:bg-slate-50 border-transparent' }}">
                            <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span class="sidebar-label">Pengaturan</span>
                        </a>
                        <a href="{{ route('audit-logs.index') }}"
                            class="flex items-center gap-3 pl-[9px] pr-3 py-2 rounded-lg font-medium border-l-[3px] transition-colors {{ request()->routeIs('audit-logs.*') ? 'bg-blue-50 text-blue-600 border-amber-500' : 'text-slate-600 hover:bg-slate-50 border-transparent' }}">
                            <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25zM6.75 12h.008v.008H6.75V12zm0 3h.008v.008H6.75V15zm0 3h.008v.008H6.75V18z" />
                            </svg>
                            <span class="sidebar-label">Log Aktivitas</span>
                        </a>
                    </div>
                </div>
            @endif
        </nav>

        {{-- Collapse toggle --}}
        <div class="border-t border-slate-100 p-3 shrink-0">
            <button type="button" onclick="toggleCollapse()"
                class="w-full flex items-center gap-3 px-3 py-2 rounded-lg text-slate-500 hover:bg-slate-50 text-sm">
                <svg id="collapseIcon" class="w-5 h-5 shrink-0 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18.75 19.5l-7.5-7.5 7.5-7.5m-6 15L5.25 12l7.5-7.5" />
                </svg>
                <span class="sidebar-label">Collapse</span>
            </button>
        </div>
    </aside>

    <div id="sidebarBackdrop" onclick="closeSidebar()" class="fixed inset-0 bg-slate-900/40 z-30 hidden lg:hidden"></div>

    {{-- ============ MAIN ============ --}}
    <div id="mainWrap" class="lg:pl-64 transition-[padding] duration-200">
        {{-- Top bar --}}
        <header class="h-16 bg-white border-b border-slate-200 px-4 sm:px-6 flex items-center justify-between sticky top-0 z-20">
            <button type="button" onclick="openSidebar()" class="lg:hidden text-slate-500 hover:text-slate-700">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5" />
                </svg>
            </button>

            <div class="hidden lg:block text-sm text-slate-400">@yield('title', 'Dashboard')</div>

            <div class="flex items-center gap-4 ml-auto">
                <button type="button" class="relative text-slate-400 hover:text-slate-600" title="Notifikasi">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                    </svg>
                    @if ($pendingOrdersCount > 0)
                        <span class="absolute -top-1.5 -right-1.5 min-w-[18px] h-[18px] px-1 rounded-full bg-red-500 text-white text-[10px] font-semibold flex items-center justify-center">
                            {{ $pendingOrdersCount > 99 ? '99+' : $pendingOrdersCount }}
                        </span>
                    @endif
                </button>

                <details class="relative">
                    <summary class="list-none cursor-pointer select-none flex items-center gap-2">
                        <img src="https://ui-avatars.com/api/?name={{ urlencode(auth()->user()->name) }}&background=1d4ed8&color=fff&bold=true"
                            alt="{{ auth()->user()->name }}"
                            class="w-9 h-9 rounded-full object-cover shrink-0">
                        <span class="hidden sm:block text-left leading-tight">
                            <span class="block text-sm font-medium text-slate-700">{{ auth()->user()->name }}</span>
                            <span class="block text-xs text-slate-400">{{ $currentRoleLabel }}</span>
                        </span>
                        <svg class="w-4 h-4 text-slate-400 hidden sm:block" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                        </svg>
                    </summary>
                    <div class="absolute right-0 mt-2 w-48 bg-white border border-slate-200 rounded-lg shadow-lg py-1 text-sm z-10">
                        <div class="px-4 py-2 border-b border-slate-100 sm:hidden">
                            <p class="font-medium text-slate-700">{{ auth()->user()->name }}</p>
                            <p class="text-xs text-slate-400">{{ $currentRoleLabel }}</p>
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full text-left px-4 py-2 text-red-600 hover:bg-slate-50">
                                Logout
                            </button>
                        </form>
                    </div>
                </details>
            </div>
        </header>

        <main>
            @yield('content')
        </main>
    </div>

    <script>
        const sidebar = document.getElementById('sidebar');
        const backdrop = document.getElementById('sidebarBackdrop');
        const mainWrap = document.getElementById('mainWrap');
        const collapseIcon = document.getElementById('collapseIcon');

        function openSidebar() {
            sidebar.classList.remove('-translate-x-full');
            backdrop.classList.remove('hidden');
        }

        function closeSidebar() {
            sidebar.classList.add('-translate-x-full');
            backdrop.classList.add('hidden');
        }

        function applyCollapsed(collapsed) {
            sidebar.classList.toggle('w-64', !collapsed);
            sidebar.classList.toggle('w-20', collapsed);
            mainWrap.classList.toggle('lg:pl-64', !collapsed);
            mainWrap.classList.toggle('lg:pl-20', collapsed);
            collapseIcon.style.transform = collapsed ? 'rotate(180deg)' : '';
            document.querySelectorAll('.sidebar-label').forEach((el) => el.classList.toggle('hidden', collapsed));
        }

        function toggleCollapse() {
            const collapsed = !sidebar.classList.contains('w-20');
            applyCollapsed(collapsed);
            localStorage.setItem('lomsSidebarCollapsed', collapsed ? '1' : '0');
        }

        // Sinkron ulang lebar sidebar mobile setiap resize ke breakpoint lg supaya tidak nyangkut tertutup di desktop.
        window.addEventListener('resize', function () {
            if (window.innerWidth >= 1024) {
                backdrop.classList.add('hidden');
            }
        });

        applyCollapsed(localStorage.getItem('lomsSidebarCollapsed') === '1');
    </script>
</body>
</html>
