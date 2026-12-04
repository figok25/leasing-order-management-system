@extends('layouts.app')

@section('title', 'Log Aktivitas')

@section('content')
    <div class="px-6 py-8">
        <div class="mb-6">
            <h1 class="text-lg font-semibold text-slate-800">Log Aktivitas</h1>
            <p class="text-sm text-slate-500">Riwayat siapa mengubah apa dan kapan, di seluruh aplikasi.</p>
        </div>

        {{-- Filter --}}
        @if ($errors->any())
            <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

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
                    <label class="block text-xs font-medium text-slate-600 mb-1">User</label>
                    <select name="user_id"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Semua User</option>
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}" @selected(request('user_id') == $user->id)>{{ $user->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Modul</label>
                    <select name="model_type"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Semua Modul</option>
                        @foreach ($modelOptions as $value => $label)
                            <option value="{{ $value }}" @selected(request('model_type') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Aksi</label>
                    <select name="action"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Semua Aksi</option>
                        <option value="created" @selected(request('action') === 'created')>Dibuat</option>
                        <option value="updated" @selected(request('action') === 'updated')>Diubah</option>
                        <option value="deleted" @selected(request('action') === 'deleted')>Dihapus</option>
                    </select>
                </div>
            </div>
            <div class="mt-4 flex items-center gap-3">
                <button type="submit"
                    class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg px-4 py-2.5 transition">
                    Terapkan Filter
                </button>
                <a href="{{ route('audit-logs.index') }}" class="text-sm text-slate-500 hover:text-slate-700">Reset</a>
            </div>
        </form>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            @if ($logs->isEmpty())
                <div class="p-10 text-center text-sm text-slate-400">
                    Tidak ada log yang cocok dengan filter.
                </div>
            @else
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs text-slate-400 border-b border-slate-100">
                            <th class="px-5 py-3 font-medium">Waktu</th>
                            <th class="px-5 py-3 font-medium">User</th>
                            <th class="px-5 py-3 font-medium">Aksi</th>
                            <th class="px-5 py-3 font-medium">Modul</th>
                            <th class="px-5 py-3 font-medium">Perubahan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr class="border-b border-slate-50 last:border-0 align-top">
                                <td class="px-5 py-3 text-slate-500 text-xs whitespace-nowrap">
                                    {{ $log->created_at->format('d/m/Y H:i') }}
                                </td>
                                <td class="px-5 py-3 text-slate-700">{{ $log->user->name ?? '-' }}</td>
                                <td class="px-5 py-3">
                                    @php
                                        $actionColor = match ($log->action) {
                                            'created' => 'bg-emerald-100 text-emerald-700',
                                            'deleted' => 'bg-red-100 text-red-700',
                                            default => 'bg-amber-100 text-amber-700',
                                        };
                                        $actionLabel = match ($log->action) {
                                            'created' => 'Dibuat',
                                            'deleted' => 'Dihapus',
                                            default => 'Diubah',
                                        };
                                    @endphp
                                    <span class="text-xs px-2 py-1 rounded-full {{ $actionColor }}">{{ $actionLabel }}</span>
                                </td>
                                <td class="px-5 py-3 text-slate-700">
                                    {{ class_basename($log->model_type) }}
                                    <span class="text-slate-400 text-xs">#{{ $log->model_id }}</span>
                                </td>
                                <td class="px-5 py-3 text-slate-500 text-xs">
                                    @if ($log->action === 'deleted' || empty($log->changes))
                                        <span class="text-slate-400">—</span>
                                    @else
                                        @php
                                            $entries = collect($log->changes)
                                                ->except(['id', 'created_at'])
                                                ->map(fn ($value, $key) => $key.': '.(is_array($value) ? json_encode($value) : (string) $value))
                                                ->take(4);
                                        @endphp
                                        {{ $entries->implode(' • ') }}
                                        @if (count($log->changes) > 5)
                                            <span class="text-slate-400">+{{ count($log->changes) - 5 }} lainnya</span>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        <div class="mt-4">
            {{ $logs->links() }}
        </div>
    </div>
@endsection
