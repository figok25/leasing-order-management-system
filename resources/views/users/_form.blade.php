@csrf

<div class="grid grid-cols-1 md:grid-cols-2 gap-5">
    <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Nama <span class="text-red-500">*</span></label>
        <input type="text" name="name" value="{{ old('name', $user->name ?? '') }}" required
            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
        @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Email <span class="text-red-500">*</span></label>
        <input type="email" name="email" value="{{ old('email', $user->email ?? '') }}" required
            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
        @error('email') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">No. HP</label>
        <input type="text" name="phone" value="{{ old('phone', $user->phone ?? '') }}"
            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
    </div>

    <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Role <span class="text-red-500">*</span></label>
        @if (isset($user) && $user->id === auth()->id())
            <input type="text" value="Admin" disabled
                class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-500">
            <input type="hidden" name="role" value="admin">
            <p class="text-xs text-slate-400 mt-1">Anda tidak bisa mengubah role akun sendiri.</p>
        @else
            <select name="role" required
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                @foreach (['admin' => 'Admin', 'sales' => 'Sales', 'supervisor' => 'Supervisor'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('role', $user->role ?? 'sales') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('role') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
        @endif
    </div>

    <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">
            Password @if (!isset($user)) <span class="text-red-500">*</span> @endif
        </label>
        <input type="password" name="password" {{ isset($user) ? '' : 'required' }}
            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
        @if (isset($user))
            <p class="text-xs text-slate-400 mt-1">Kosongkan kalau tidak ingin mengubah password.</p>
        @endif
        @error('password') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>

    <div class="flex items-end">
        @if (isset($user) && $user->id === auth()->id())
            <label class="flex items-center gap-2 text-sm text-slate-400">
                <input type="checkbox" checked disabled class="rounded border-slate-300">
                Aktif (akun sendiri selalu aktif)
            </label>
            <input type="hidden" name="is_active" value="1">
        @else
            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="is_active" value="1"
                    @checked(old('is_active', $user->is_active ?? true))
                    class="rounded border-slate-300">
                Aktif
            </label>
        @endif
    </div>
</div>

<div class="mt-6 flex items-center gap-3">
    <button type="submit"
        class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg px-5 py-2.5 transition">
        Simpan
    </button>
    <a href="{{ route('users.index') }}" class="text-sm text-slate-500 hover:text-slate-700">Batal</a>
</div>
