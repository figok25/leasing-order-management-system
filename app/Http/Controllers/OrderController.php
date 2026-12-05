<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Leasing;
use App\Models\LeasingSubmission;
use App\Models\Order;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\OrderStatusService;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(private readonly OrderStatusService $statuses) {}

    public function index(Request $request): View
    {
        $orders = Order::query()
            ->visibleTo(auth()->user())
            ->with(['customer', 'vehicle', 'sales', 'targetLeasing'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $keyword = $request->string('q');
                $query->where(function ($q) use ($keyword) {
                    $q->where('order_number', 'like', "%{$keyword}%")
                        ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$keyword}%"));
                });
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->latest('order_date')
            ->paginate(15)
            ->withQueryString();

        return view('orders.index', [
            'orders' => $orders,
            'statusLabels' => Order::statusLabels(),
        ]);
    }

    public function create(): View
    {
        return view('orders.create', $this->formData());
    }

    public function show(Order $order): View
    {
        Gate::authorize('view', $order);

        $order->load([
            'customer',
            'vehicle',
            'sales',
            'targetLeasing',
            'documents.uploader',
            'timelines.user',
            'leasingSubmissions.leasing',
            'followUps' => fn ($query) => $query->with('user')->orderByRaw("status = 'done'")->orderBy('next_follow_up_date'),
        ]);

        $availableLeasings = Leasing::where('is_active', true)
            ->whereNotIn('id', $order->leasingSubmissions->pluck('leasing_id'))
            ->orderBy('name')
            ->get();

        return view('orders.show', [
            'order' => $order,
            'statusLabels' => Order::statusLabels(),
            'documentTypeLabels' => DocumentController::typeLabels(),
            'submissionStatusLabels' => LeasingSubmission::statusLabels(),
            'availableLeasings' => $availableLeasings,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateData($request);
        $data['order_number'] = Order::generateOrderNumber();
        $data['status'] = 'draft';

        $order = Order::create($data);

        $order->timelines()->create([
            'status' => 'draft',
            'description' => 'Order dibuat.',
            'user_id' => auth()->id(),
            'created_at' => now(),
        ]);

        return redirect()->route('orders.index')->with('status', 'Order berhasil dibuat.');
    }

    public function edit(Order $order): View|RedirectResponse
    {
        if ($locked = $this->guardEditable($order)) {
            return $locked;
        }

        return view('orders.edit', array_merge($this->formData($order), [
            'order' => $order,
            'statusLabels' => $this->statusOptions($order),
        ]));
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        if ($locked = $this->guardEditable($order)) {
            return $locked;
        }

        $data = $this->validateData($request, $order, includeStatus: true);
        $newStatus = $data['status'];
        unset($data['status']);

        // Satu transaksi: bila perubahan status ditolak (transisi/hak/kendaraan), data lain ikut dibatalkan.
        DB::transaction(function () use ($order, $data, $newStatus) {
            $order->update($data);
            $this->statuses->change($order, $newStatus, auth()->user());
        });

        return redirect()->route('orders.index')->with('status', 'Order berhasil diperbarui.');
    }

    public function destroy(Order $order): RedirectResponse
    {
        if ($order->status === 'approved') {
            return back()->withErrors(['order' => 'Order berstatus Approve harus dibatalkan terlebih dahulu sebelum dihapus.']);
        }

        $order->delete();

        return redirect()->route('orders.index')->with('status', 'Order berhasil dihapus.');
    }

    /** Menandai leasing pilihan konsumen untuk akad, di antara pengajuan yang sudah approve. */
    public function chooseSubmission(Request $request, Order $order): RedirectResponse
    {
        if ($order->status !== 'approved') {
            return back()->withErrors(['order' => 'Leasing hanya bisa dipilih setelah order berstatus Approve.']);
        }

        $data = $request->validate([
            'submission_id' => [
                'required',
                Rule::exists('leasing_submissions', 'id')->where('order_id', $order->id)->where('status', 'approved'),
            ],
        ], [
            'submission_id.exists' => 'Hanya pengajuan yang berstatus Approve pada order ini yang bisa dipilih.',
        ]);

        $chosen = DB::transaction(function () use ($order, $data) {
            $order->leasingSubmissions()->where('is_chosen', true)->where('id', '!=', $data['submission_id'])
                ->get()->each->update(['is_chosen' => false]);

            $submission = $order->leasingSubmissions()->with('leasing')->findOrFail($data['submission_id']);
            $submission->update(['is_chosen' => true]);

            $order->timelines()->create([
                'status' => $order->status,
                'description' => 'Konsumen memilih leasing '.($submission->leasing->name ?? '-').' untuk akad.',
                'user_id' => auth()->id(),
                'created_at' => now(),
            ]);

            return $submission;
        });

        return back()->with('status', 'Leasing '.($chosen->leasing->name ?? '').' ditandai sebagai pilihan konsumen.');
    }

    /** Membatalkan order yang sudah approve (admin): kendaraan dilepas kembali. */
    public function cancel(Order $order): RedirectResponse
    {
        $this->statuses->cancelApproved($order, auth()->user());

        return back()->with('status', 'Order dibatalkan dan kendaraan dilepas kembali.');
    }

    /**
     * Hak lihat dulu (403 untuk Sales pada order orang lain), lalu kunci order final.
     * Mengembalikan redirect berpesan bila order terkunci.
     */
    private function guardEditable(Order $order): ?RedirectResponse
    {
        Gate::authorize('view', $order);

        if ($order->isFinal()) {
            return redirect()->route('orders.show', $order)->withErrors([
                'order' => 'Order berstatus '.(Order::statusLabels()[$order->status] ?? $order->status).' sudah final dan tidak bisa diubah.',
            ]);
        }

        return null;
    }

    /** Pilihan status di form edit: status sekarang + transisi yang diizinkan untuk peran ini. */
    private function statusOptions(Order $order): array
    {
        $labels = Order::statusLabels();
        $allowed = array_merge([$order->status], Order::allowedTransitions()[$order->status] ?? []);

        if (auth()->user()->isSales()) {
            $allowed = array_diff($allowed, ['approved', 'rejected']);
        }

        return array_intersect_key($labels, array_flip($allowed));
    }

    /**
     * Aturan untuk kolom referensi (sales, customer, kendaraan, leasing).
     * Nilai baru harus memenuhi syarat (aktif, belum dihapus, dst.). Nilai yang sama dengan yang
     * sudah tersimpan di order tetap diterima, agar order lama tetap bisa diedit walau customer,
     * kendaraan, atau leasing-nya kemudian dihapus atau berubah status.
     */
    private function referenceRule(string $table, ?int $current, Closure $constraint, string $message): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($table, $current, $constraint, $message) {
            if ($current !== null && (int) $value === (int) $current) {
                return;
            }

            $query = DB::table($table)->where('id', $value);
            $constraint($query);

            if (! is_numeric($value) || ! $query->exists()) {
                $fail($message);
            }
        };
    }

    private function formData(?Order $order = null): array
    {
        return [
            'customers' => Customer::visibleTo(auth()->user())->orderBy('name')->get(),
            'vehicles' => Vehicle::where('status', 'available')
                ->when($order?->vehicle_id, fn ($q) => $q->orWhere('id', $order->vehicle_id))
                ->orderBy('brand')->get(),
            'leasings' => Leasing::where('is_active', true)->orderBy('name')->get(),
            'salesUsers' => User::where('role', 'sales')->orderBy('name')->get(),
            'statusLabels' => Order::statusLabels(),
        ];
    }

    private function validateData(Request $request, ?Order $order = null, bool $includeStatus = false): array
    {
        $rules = [
            'order_date' => ['required', 'date'],
            'sales_id' => ['required', $this->referenceRule(
                'users', $order?->sales_id,
                fn ($q) => $q->where('role', 'sales')->whereNull('deleted_at'),
                'Sales yang dipilih tidak valid (harus user dengan role Sales dan belum dihapus).'
            )],
            'customer_id' => ['required', $this->referenceRule(
                'customers', $order?->customer_id,
                fn ($q) => $q->whereNull('deleted_at')->when(auth()->user()->isSales(), function ($q2) {
                    $uid = auth()->id();
                    $q2->where(function ($w) use ($uid) {
                        $w->where('created_by', $uid)->orWhereExists(
                            fn ($s) => $s->select(DB::raw(1))->from('orders')
                                ->whereColumn('orders.customer_id', 'customers.id')
                                ->where('orders.sales_id', $uid)->whereNull('orders.deleted_at')
                        );
                    });
                }),
                'Customer tidak ditemukan, sudah dihapus, atau tidak dapat Anda akses.'
            )],
            'vehicle_id' => ['required', $this->referenceRule(
                'vehicles', $order?->vehicle_id,
                fn ($q) => $q->whereNull('deleted_at')->where('status', 'available'),
                'Kendaraan tidak tersedia (sudah dihapus, reserved, atau terjual).'
            )],
            'target_leasing_id' => ['nullable', $this->referenceRule(
                'leasings', $order?->target_leasing_id,
                fn ($q) => $q->whereNull('deleted_at')->where('is_active', true),
                'Leasing tidak ditemukan, nonaktif, atau sudah dihapus.'
            )],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'down_payment' => ['required', 'numeric', 'min:0', 'max:9999999999999', 'lte:price'],
            'tenor' => ['required', 'integer', 'min:1', 'max:60'],
            'installment_estimate' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
        ];

        if ($includeStatus) {
            $rules['status'] = ['required', 'in:'.implode(',', array_keys(Order::statusLabels()))];
        }

        $data = $request->validate($rules, [
            'down_payment.lte' => 'DP tidak boleh melebihi harga.',
        ]);

        // Sales biasa tidak boleh membuat/mengubah order atas nama sales lain.
        if (auth()->user()->isSales()) {
            $data['sales_id'] = auth()->id();
        }

        return $data;
    }
}
