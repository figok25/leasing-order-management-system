@extends('layouts.app')

@section('title', 'User')

@section('content')
    <div class="px-6 py-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-lg font-semibold text-slate-800">User</h1>
                <p class="text-sm text-slate-500">Kelola akun pengguna aplikasi (Admin, Sales, Supervisor).</p>
            </div>
            <a href="{{ route('users.create') }}"
                class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg px-4 py-2.5 transition">
                + Tambah User
            </a>
        </div>

        @if (session('status'))
            <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm px-4 py-3">
                {{ session('status') }}
            </div>
        @endif

        @include('partials.trash-tabs', ['route' => 'users.index', 'trashed' => $trashed])

        <form method="GET" class="mb-4 flex flex-wrap items-center gap-3">
            @if ($trashed)
                <input type="hidden" name="trashed" value="1">
            @endif
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama atau email..."
                class="w-full max-w-md rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">

            <select name="role" onchange="this.form.submit()"
                class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="">Semua Role</option>
                <option value="admin" @selected(request('role') === 'admin')>Admin</option>
                <option value="sales" @selected(request('role') === 'sales')>Sales</option>
                <option value="supervisor" @selected(request('role') === 'supervisor')>Supervisor</option>
            </select>
        </form>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            @if ($users->isEmpty())
                <div class="p-10 text-center text-sm text-slate-400">
                    Tidak ada user yang cocok.
                </div>
            @else
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs text-slate-400 border-b border-slate-100">
                            <th class="px-5 py-3 font-medium">Nama</th>
                            <th class="px-5 py-3 font-medium">Email</th>
                            <th class="px-5 py-3 font-medium">Telepon</th>
                            <th class="px-5 py-3 font-medium">Role</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                            <th class="px-5 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $user)
                            <tr class="border-b border-slate-50 last:border-0">
                                <td class="px-5 py-3 font-medium text-slate-700">
                                    {{ $user->name }}
                                    @if ($user->id === auth()->id())
                                        <span class="text-xs text-slate-400">(Anda)</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $user->email }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $user->phone ?? '-' }}</td>
                                <td class="px-5 py-3">
                                    <span class="text-xs px-2 py-1 rounded-full bg-slate-100 text-slate-600 uppercase">{{ $user->role }}</span>
                                </td>
                                <td class="px-5 py-3">
                                    @if ($user->is_active)
                                        <span class="text-xs px-2 py-1 rounded-full bg-emerald-100 text-emerald-700">Aktif</span>
                                    @else
                                        <span class="text-xs px-2 py-1 rounded-full bg-slate-200 text-slate-600">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end gap-3">
                                        @if ($trashed)
                                            <form method="POST" action="{{ route('users.restore', $user->id) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="text-emerald-600 hover:underline">Pulihkan</button>
                                            </form>
                                        @else
                                        <a href="{{ route('users.edit', $user) }}" class="text-blue-600 hover:underline">Ubah</a>
                                        @if ($user->id !== auth()->id())
                                            <form method="POST" action="{{ route('users.destroy', $user) }}"
                                                onsubmit="return confirm('Hapus user {{ $user->name }}?')">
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
            {{ $users->links() }}
        </div>
    </div>
@endsection
