@extends('layouts.app')

@section('title', $order->order_number)

@section('content')
    <div class="px-4 sm:px-6 py-8 max-w-6xl">
        <div class="flex flex-wrap items-start justify-between gap-3 mb-6">
            <div>
                <div class="flex items-center gap-3">
                    <h1 class="text-lg font-semibold text-slate-800">{{ $order->order_number }}</h1>
                    <span class="text-xs px-2 py-1 rounded-full bg-slate-100 text-slate-600">
                        {{ $statusLabels[$order->status] ?? $order->status }}
                    </span>
                </div>
                <p class="text-sm text-slate-500">Dibuat {{ $order->order_date->format('d/m/Y') }}</p>
            </div>
            @php
                $canEdit = auth()->user()->can('update', $order);
            @endphp
            <div class="flex items-center gap-2">
                @can('cancelApproved', $order)
                    <form method="POST" action="{{ route('orders.cancel', $order) }}"
                        onsubmit="return confirm('Batalkan order yang sudah Approve? Kendaraan akan dilepas kembali dan order tidak bisa dibuka lagi.')">
                        @csrf
                        <button type="submit"
                            class="border border-red-300 text-red-600 hover:bg-red-50 text-sm font-medium rounded-lg px-4 py-2.5 transition">
                            Batalkan Order
                        </button>
                    </form>
                @endcan
                @if ($canEdit)
                    <a href="{{ route('orders.edit', $order) }}"
                        class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg px-4 py-2.5 transition">
                        Ubah Order
                    </a>
                @endif
            </div>
        </div>

        @if ($order->isFinal())
            <div class="mb-4 rounded-lg bg-slate-50 border border-slate-200 text-slate-600 text-sm px-4 py-3">
                Order berstatus <strong>{{ $statusLabels[$order->status] ?? $order->status }}</strong> dan terkunci:
                data, dokumen, dan pengajuan tidak bisa diubah. Follow up tetap bisa dicatat.
            </div>
        @endif

        @if (session('status'))
            <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm px-4 py-3">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3">
                {{ $errors->first() }}
            </div>
        @endif

        {{-- Info order --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 mb-6">
            <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-6 text-sm">
                <div>
                    <p class="text-xs text-slate-400 mb-1">Customer</p>
                    <p class="text-slate-700 font-medium">{{ $order->customer->name ?? '-' }}</p>
                    <p class="text-slate-400 text-xs">{{ $order->customer->customer_number ?? '' }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-400 mb-1">Kendaraan</p>
                    <p class="text-slate-700 font-medium">{{ $order->vehicle->full_name ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-400 mb-1">Sales</p>
                    <p class="text-slate-700 font-medium">{{ $order->sales->name ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-400 mb-1">Leasing Tujuan</p>
                    <p class="text-slate-700 font-medium">{{ $order->targetLeasing->name ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-400 mb-1">Harga</p>
                    <p class="text-slate-700 font-medium">Rp{{ number_format($order->price, 0, ',', '.') }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-400 mb-1">DP</p>
                    <p class="text-slate-700 font-medium">Rp{{ number_format($order->down_payment, 0, ',', '.') }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-400 mb-1">Tenor</p>
                    <p class="text-slate-700 font-medium">{{ $order->tenor }} bulan</p>
                </div>
                <div>
                    <p class="text-xs text-slate-400 mb-1">Angsuran</p>
                    <p class="text-slate-700 font-medium">
                        Rp{{ number_format($order->installment_estimate ?? 0, 0, ',', '.') }}
                    </p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Tab: Dokumen & Pengajuan Leasing --}}
            <div class="lg:col-span-2">
                <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                    {{-- Tab nav --}}
                    <div class="flex border-b border-slate-200">
                        <button type="button" onclick="showTab('dokumen')" id="tabBtn-dokumen"
                            class="tab-btn px-5 py-3 text-sm font-medium border-b-2 border-blue-600 text-blue-600">
                            Dokumen
                            <span class="ml-1 text-xs text-slate-400">({{ $order->documents->count() }})</span>
                        </button>
                        <button type="button" onclick="showTab('leasing')" id="tabBtn-leasing"
                            class="tab-btn px-5 py-3 text-sm font-medium border-b-2 border-transparent text-slate-500 hover:text-slate-700">
                            Pengajuan Leasing
                            <span class="ml-1 text-xs text-slate-400">({{ $order->leasingSubmissions->count() }})</span>
                        </button>
                    </div>

                    {{-- Panel: Dokumen --}}
                    <div id="tabPanel-dokumen" class="tab-panel">
                        @php
                            $checklist = $order->documentChecklist();
                        @endphp
                        @if ($checklist['total'] > 0)
                            <div class="p-5 border-b border-slate-100">
                                <div class="flex items-center justify-between mb-3">
                                    <p class="text-sm font-medium text-slate-700">Kelengkapan Dokumen Wajib</p>
                                    <span class="text-xs px-2 py-1 rounded-full {{ $checklist['complete'] ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                        {{ $checklist['verified'] }} dari {{ $checklist['total'] }} terverifikasi
                                    </span>
                                </div>
                                <ul class="grid sm:grid-cols-2 gap-2">
                                    @foreach ($checklist['items'] as $item)
                                        <li class="flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2 text-sm">
                                            <span class="text-slate-700">{{ $item['label'] }}</span>
                                            <span class="text-xs px-2 py-0.5 rounded-full {{ match ($item['state']) {
                                                'verified' => 'bg-emerald-100 text-emerald-700',
                                                'pending' => 'bg-amber-100 text-amber-700',
                                                'rejected' => 'bg-red-100 text-red-700',
                                                default => 'bg-slate-100 text-slate-500',
                                            } }}">{{ $item['state_label'] }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                                @unless ($checklist['complete'])
                                    <p class="text-xs text-slate-400 mt-3">
                                        Status "Siap Diajukan" dan pengajuan ke leasing baru bisa dilakukan setelah semua dokumen wajib diverifikasi.
                                    </p>
                                @endunless
                            </div>
                        @endif

                        @if ($canEdit)
                        <div class="p-5 border-b border-slate-100">
                            <form method="POST" action="{{ route('orders.documents.store', $order) }}" enctype="multipart/form-data"
                                class="flex flex-wrap items-end gap-3">
                                @csrf
                                <div class="flex-1 min-w-[160px]">
                                    <label class="block text-xs font-medium text-slate-600 mb-1">Jenis Dokumen</label>
                                    <select name="type" required
                                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        @foreach ($documentTypeLabels as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="flex-1 min-w-[200px]">
                                    <label class="block text-xs font-medium text-slate-600 mb-1">File (jpg/png/pdf, maks 5MB)</label>
                                    <input type="file" name="file" required accept=".jpg,.jpeg,.png,.pdf"
                                        class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-slate-100 file:text-slate-600 file:text-sm">
                                </div>
                                <button type="submit"
                                    class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg px-4 py-2.5 transition">
                                    Upload
                                </button>
                            </form>
                        </div>
                        @endif

                        @if ($order->documents->isEmpty())
                            <div class="p-8 text-center text-sm text-slate-400">
                                Belum ada dokumen diupload.
                            </div>
                        @else
                            <table class="w-full text-sm">
                                <thead>
                                    <tr class="text-left text-xs text-slate-400 border-b border-slate-100">
                                        <th class="px-5 py-3 font-medium">Jenis</th>
                                        <th class="px-5 py-3 font-medium">Diupload</th>
                                        <th class="px-5 py-3 font-medium">Status</th>
                                        <th class="px-5 py-3 font-medium text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($order->documents as $document)
                                        <tr class="border-b border-slate-50 last:border-0">
                                            <td class="px-5 py-3 text-slate-700">
                                                {{ $documentTypeLabels[$document->type] ?? $document->type }}
                                                @if ($document->label)
                                                    <span class="text-xs text-slate-400">({{ $document->label }})</span>
                                                @endif
                                            </td>
                                            <td class="px-5 py-3 text-slate-500 text-xs">
                                                {{ $document->uploader->name ?? '-' }}<br>
                                                {{ $document->created_at->format('d/m/Y H:i') }}
                                            </td>
                                            <td class="px-5 py-3">
                                                @php
                                                    $docStatusColor = match ($document->status) {
                                                        'verified' => 'bg-emerald-100 text-emerald-700',
                                                        'rejected' => 'bg-red-100 text-red-700',
                                                        default => 'bg-amber-100 text-amber-700',
                                                    };
                                                    $docStatusLabel = match ($document->status) {
                                                        'verified' => 'Terverifikasi',
                                                        'rejected' => 'Ditolak',
                                                        default => 'Pending',
                                                    };
                                                @endphp
                                                <span class="text-xs px-2 py-1 rounded-full {{ $docStatusColor }}">{{ $docStatusLabel }}</span>
                                            </td>
                                            <td class="px-5 py-3">
                                                <div class="flex items-center justify-end gap-2 flex-wrap">
                                                    <a href="{{ route('documents.file', $document) }}" target="_blank"
                                                        class="text-blue-600 hover:underline text-xs">Lihat</a>

                                                    @if ($canEdit && in_array(auth()->user()->role, ['admin', 'supervisor']) && $document->status === 'pending')
                                                        <form method="POST" action="{{ route('documents.update-status', $document) }}">
                                                            @csrf
                                                            @method('PATCH')
                                                            <input type="hidden" name="status" value="verified">
                                                            <button type="submit" class="text-emerald-600 hover:underline text-xs">Verifikasi</button>
                                                        </form>
                                                        <form method="POST" action="{{ route('documents.update-status', $document) }}">
                                                            @csrf
                                                            @method('PATCH')
                                                            <input type="hidden" name="status" value="rejected">
                                                            <button type="submit" class="text-red-600 hover:underline text-xs">Tolak</button>
                                                        </form>
                                                    @endif

                                                    @if ($canEdit && auth()->user()->isAdmin())
                                                        <form method="POST" action="{{ route('documents.destroy', $document) }}"
                                                            onsubmit="return confirm('Hapus dokumen ini?')">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="text-slate-400 hover:text-red-600 hover:underline text-xs">Hapus</button>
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

                    {{-- Panel: Pengajuan Leasing --}}
                    <div id="tabPanel-leasing" class="tab-panel hidden">
                        <div class="p-5 border-b border-slate-100">
                            @if (! $canEdit)
                                <p class="text-sm text-slate-400">Order terkunci: pengajuan baru tidak dapat ditambahkan.</p>
                            @elseif (! in_array($order->status, \App\Models\Order::SUBMITTABLE_STATUSES, true))
                                <p class="text-sm text-slate-400">
                                    Pengajuan ke leasing dibuka setelah status order menjadi "Siap Diajukan".
                                </p>
                            @elseif ($availableLeasings->isEmpty())
                                <p class="text-sm text-slate-400">
                                    Semua leasing aktif sudah diajukan untuk order ini.
                                </p>
                            @else
                                <form method="POST" action="{{ route('orders.leasing-submissions.store', $order) }}"
                                    class="flex flex-wrap items-end gap-3">
                                    @csrf
                                    <div class="flex-1 min-w-[200px]">
                                        <label class="block text-xs font-medium text-slate-600 mb-1">Ajukan ke Leasing</label>
                                        <select name="leasing_id" required
                                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                            <option value="">- Pilih Leasing -</option>
                                            @foreach ($availableLeasings as $leasing)
                                                <option value="{{ $leasing->id }}">{{ $leasing->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="flex-1 min-w-[200px]">
                                        <label class="block text-xs font-medium text-slate-600 mb-1">Catatan (opsional)</label>
                                        <input type="text" name="notes" placeholder="Contoh: sudah dikirim via WA PIC"
                                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    </div>
                                    <button type="submit"
                                        class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg px-4 py-2.5 transition">
                                        Ajukan
                                    </button>
                                </form>
                            @endif
                        </div>

                        @if ($order->leasingSubmissions->isEmpty())
                            <div class="p-8 text-center text-sm text-slate-400">
                                Belum diajukan ke leasing manapun. Pengajuan ke portal leasing tetap dilakukan manual —
                                gunakan form di atas untuk mencatat status hasil pengecekan.
                            </div>
                        @else
                            <table class="w-full text-sm">
                                <thead>
                                    <tr class="text-left text-xs text-slate-400 border-b border-slate-100">
                                        <th class="px-5 py-3 font-medium">Leasing</th>
                                        <th class="px-5 py-3 font-medium">Diajukan</th>
                                        <th class="px-5 py-3 font-medium">Catatan</th>
                                        <th class="px-5 py-3 font-medium">Status</th>
                                        <th class="px-5 py-3 font-medium text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($order->leasingSubmissions as $submission)
                                        <tr class="border-b border-slate-50 last:border-0">
                                            <td class="px-5 py-3 text-slate-700 font-medium">{{ $submission->leasing->name ?? '-' }}</td>
                                            <td class="px-5 py-3 text-slate-500 text-xs">
                                                {{ $submission->submitted_at?->format('d/m/Y H:i') ?? '-' }}
                                            </td>
                                            <td class="px-5 py-3 text-slate-500 text-xs">{{ $submission->notes ?? '-' }}</td>
                                            <td class="px-5 py-3">
                                                @php
                                                    $subStatusColor = match ($submission->status) {
                                                        'approved' => 'bg-emerald-100 text-emerald-700',
                                                        'rejected' => 'bg-red-100 text-red-700',
                                                        'survey', 'pending' => 'bg-amber-100 text-amber-700',
                                                        default => 'bg-slate-100 text-slate-600',
                                                    };
                                                @endphp
                                                <span class="text-xs px-2 py-1 rounded-full {{ $subStatusColor }}">
                                                    {{ $submissionStatusLabels[$submission->status] ?? $submission->status }}
                                                </span>
                                                @if ($submission->is_chosen)
                                                    <span class="ml-1 text-xs px-2 py-1 rounded-full bg-blue-100 text-blue-700">Dipilih konsumen</span>
                                                @endif
                                            </td>
                                            <td class="px-5 py-3">
                                                <div class="flex items-center justify-end gap-2">
                                                    @can('chooseLeasing', $order)
                                                        @if ($submission->status === 'approved' && ! $submission->is_chosen)
                                                            <form method="POST" action="{{ route('orders.choose-submission', $order) }}">
                                                                @csrf
                                                                @method('PATCH')
                                                                <input type="hidden" name="submission_id" value="{{ $submission->id }}">
                                                                <button type="submit" class="text-blue-600 hover:underline text-xs">Pilih leasing ini</button>
                                                            </form>
                                                        @endif
                                                    @endcan
                                                    @can('decide', $order)
                                                    <form method="POST" action="{{ route('leasing-submissions.update-status', $submission) }}" class="flex items-center gap-2">
                                                        @csrf
                                                        @method('PATCH')
                                                        <select name="status" onchange="this.form.submit()"
                                                            class="rounded-lg border border-slate-300 px-2 py-1.5 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500">
                                                            @foreach ($submissionStatusLabels as $value => $label)
                                                                @continue($value === 'draft')
                                                                <option value="{{ $value }}" @selected($submission->status === $value)>{{ $label }}</option>
                                                            @endforeach
                                                        </select>
                                                    </form>
                                                    @endcan
                                                    @if ($canEdit && auth()->user()->isAdmin() && ! $submission->is_chosen)
                                                        <form method="POST" action="{{ route('leasing-submissions.destroy', $submission) }}"
                                                            onsubmit="return confirm('Hapus pengajuan ke {{ $submission->leasing->name }}?')">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="text-slate-400 hover:text-red-600 hover:underline text-xs">Hapus</button>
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
                </div>
            </div>

            {{-- Sidebar kanan: Riwayat Status + Follow Up --}}
            <div class="lg:sticky lg:top-24 lg:self-start space-y-6">
                <div>
                    <h2 class="text-base font-semibold text-slate-800 mb-3">Riwayat Status</h2>
                    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 max-h-80 overflow-y-auto">
                        @if ($order->timelines->isEmpty())
                            <p class="text-sm text-slate-400">Belum ada riwayat.</p>
                        @else
                            <ol class="relative border-l border-slate-200 ml-2">
                                @foreach ($order->timelines as $timeline)
                                    <li class="mb-5 ml-4 last:mb-0">
                                        <div class="absolute w-2 h-2 bg-blue-500 rounded-full -left-1 mt-1.5"></div>
                                        <p class="text-sm text-slate-700">{{ $timeline->description ?? ($statusLabels[$timeline->status] ?? $timeline->status) }}</p>
                                        <p class="text-xs text-slate-400 mt-0.5">
                                            {{ $timeline->created_at->format('d/m/Y H:i') }}
                                            @if ($timeline->user)
                                                — {{ $timeline->user->name }}
                                            @endif
                                        </p>
                                    </li>
                                @endforeach
                            </ol>
                        @endif
                    </div>
                </div>

                <div>
                    <h2 class="text-base font-semibold text-slate-800 mb-3">Follow Up</h2>
                    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 mb-3">
                        <form method="POST" action="{{ route('orders.follow-ups.store', $order) }}" class="space-y-3">
                            @csrf
                            <div>
                                <textarea name="notes" rows="2" required placeholder="Catatan follow up..."
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                            </div>
                            <div>
                                <input type="date" name="next_follow_up_date"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            <button type="submit"
                                class="w-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg px-4 py-2 transition">
                                Catat Follow Up
                            </button>
                        </form>
                    </div>

                    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden max-h-80 overflow-y-auto">
                        @if ($order->followUps->isEmpty())
                            <div class="p-6 text-center text-sm text-slate-400">
                                Belum ada follow up.
                            </div>
                        @else
                            <ul class="divide-y divide-slate-50">
                                @foreach ($order->followUps as $followUp)
                                    @php
                                        $isOverdue = $followUp->status === 'open'
                                            && $followUp->next_follow_up_date
                                            && $followUp->next_follow_up_date->isPast();
                                    @endphp
                                    <li class="p-4 {{ $followUp->status === 'done' ? 'opacity-50' : '' }}">
                                        <p class="text-sm text-slate-700">{{ $followUp->notes }}</p>
                                        <div class="flex items-center justify-between mt-2">
                                            <div class="text-xs {{ $isOverdue ? 'text-red-600 font-medium' : 'text-slate-400' }}">
                                                @if ($followUp->next_follow_up_date)
                                                    {{ $followUp->next_follow_up_date->format('d/m/Y') }}
                                                    @if ($isOverdue) (terlewat) @endif
                                                @else
                                                    {{ $followUp->created_at->format('d/m/Y H:i') }}
                                                @endif
                                            </div>
                                            <div class="flex items-center gap-2">
                                                <form method="POST" action="{{ route('follow-ups.toggle', $followUp) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="text-xs {{ $followUp->status === 'open' ? 'text-emerald-600' : 'text-slate-400' }} hover:underline">
                                                        {{ $followUp->status === 'open' ? 'Selesai' : 'Buka' }}
                                                    </button>
                                                </form>
                                                @if (auth()->user()->isAdmin())
                                                    <form method="POST" action="{{ route('follow-ups.destroy', $followUp) }}"
                                                        onsubmit="return confirm('Hapus follow up ini?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="text-xs text-slate-400 hover:text-red-600 hover:underline">Hapus</button>
                                                    </form>
                                                @endif
                                            </div>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function showTab(name) {
            ['dokumen', 'leasing'].forEach((key) => {
                document.getElementById('tabPanel-' + key).classList.toggle('hidden', key !== name);
                const btn = document.getElementById('tabBtn-' + key);
                btn.classList.toggle('border-blue-600', key === name);
                btn.classList.toggle('text-blue-600', key === name);
                btn.classList.toggle('border-transparent', key !== name);
                btn.classList.toggle('text-slate-500', key !== name);
            });
        }
    </script>
@endsection
