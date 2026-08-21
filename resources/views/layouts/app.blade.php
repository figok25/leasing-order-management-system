<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') - LOMS</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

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
<body class="min-h-screen bg-slate-100 text-slate-800">
    <nav class="bg-white border-b border-slate-200 px-6">
        <div class="flex items-center justify-between h-16">
            <div class="flex items-center gap-8">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2 font-semibold text-slate-800">
                    <span class="w-7 h-7 rounded-lg bg-blue-600 text-white flex items-center justify-center text-sm">L</span>
                    LOMS
                </a>

                <div class="hidden md:flex items-center gap-6 text-sm font-medium">
                    <a href="{{ route('dashboard') }}"
                        class="{{ request()->routeIs('dashboard') ? 'text-blue-600' : 'text-slate-500 hover:text-slate-800' }}">
                        Dashboard
                    </a>
                    <a href="{{ route('orders.index') }}"
                        class="{{ request()->routeIs('orders.*') ? 'text-blue-600' : 'text-slate-500 hover:text-slate-800' }}">
                        Order
                    </a>
                    <a href="{{ route('customers.index') }}"
                        class="{{ request()->routeIs('customers.*') ? 'text-blue-600' : 'text-slate-500 hover:text-slate-800' }}">
                        Customer
                    </a>
                    <a href="{{ route('vehicles.index') }}"
                        class="{{ request()->routeIs('vehicles.*') ? 'text-blue-600' : 'text-slate-500 hover:text-slate-800' }}">
                        Kendaraan
                    </a>
                    <a href="{{ route('leasings.index') }}"
                        class="{{ request()->routeIs('leasings.*') ? 'text-blue-600' : 'text-slate-500 hover:text-slate-800' }}">
                        Leasing
                    </a>
                    @if (in_array(auth()->user()->role, ['admin', 'supervisor']))
                        <a href="{{ route('reports.orders') }}"
                            class="{{ request()->routeIs('reports.*') ? 'text-blue-600' : 'text-slate-500 hover:text-slate-800' }}">
                            Laporan
                        </a>
                    @endif
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('audit-logs.index') }}"
                            class="{{ request()->routeIs('audit-logs.*') ? 'text-blue-600' : 'text-slate-500 hover:text-slate-800' }}">
                            Log Aktivitas
                        </a>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-4">
                <div class="text-right hidden sm:block">
                    <div class="text-sm font-medium text-slate-700 leading-tight">{{ auth()->user()->name }}</div>
                    <div class="text-xs text-slate-400 uppercase leading-tight">{{ auth()->user()->role }}</div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                        class="text-sm text-slate-500 hover:text-red-600 border border-slate-200 rounded-lg px-3 py-1.5">
                        Logout
                    </button>
                </form>
            </div>
        </div>
    </nav>

    <main>
        @yield('content')
    </main>
</body>
</html>
