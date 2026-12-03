{{-- Tab "Aktif | Dihapus" untuk daftar yang memakai soft delete. --}}
<div class="mb-4 inline-flex rounded-lg border border-slate-200 bg-white p-1 text-sm">
    <a href="{{ route($route) }}"
        class="px-3 py-1.5 rounded-md {{ $trashed ? 'text-slate-500 hover:text-slate-700' : 'bg-blue-600 text-white' }}">Aktif</a>
    <a href="{{ route($route, ['trashed' => 1]) }}"
        class="px-3 py-1.5 rounded-md {{ $trashed ? 'bg-blue-600 text-white' : 'text-slate-500 hover:text-slate-700' }}">Dihapus</a>
</div>
