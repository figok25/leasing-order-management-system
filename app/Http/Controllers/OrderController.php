<?php

namespace App\Http\Controllers;

use App\Http\Controllers\DocumentController;
use App\Models\Customer;
use App\Models\Leasing;
use App\Models\LeasingSubmission;
use App\Models\Order;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = Order::query()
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

    public function edit(Order $order): View
    {
        $this->ensureCanModify($order);

        return view('orders.edit', $this->formData($order) + ['order' => $order]);
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        $this->ensureCanModify($order);

        $data = $this->validateData($request, includeStatus: true);
        $statusChanged = $data['status'] !== $order->status;

        $order->update($data);

        if ($statusChanged) {
            $order->timelines()->create([
                'status' => $data['status'],
                'description' => 'Status order diubah menjadi '.(Order::statusLabels()[$data['status']] ?? $data['status']).'.',
                'user_id' => auth()->id(),
                'created_at' => now(),
            ]);
        }

        return redirect()->route('orders.index')->with('status', 'Order berhasil diperbarui.');
    }

    public function destroy(Order $order): RedirectResponse
    {
        $order->delete();

        return redirect()->route('orders.index')->with('status', 'Order berhasil dihapus.');
    }

    /**
     * Sales hanya boleh mengubah order miliknya sendiri. Tanpa ini, validateData()
     * menimpa sales_id dengan ID pengedit sehingga order berpindah pemilik.
     */
    private function ensureCanModify(Order $order): void
    {
        $user = auth()->user();

        if ($user->isSales() && (int) $order->sales_id !== (int) $user->id) {
            abort(403, 'Anda hanya dapat mengubah order milik Anda sendiri.');
        }
    }

    private function formData(?Order $order = null): array
    {
        return [
            'customers' => Customer::orderBy('name')->get(),
            'vehicles' => Vehicle::where('status', 'available')
                ->when($order?->vehicle_id, fn ($q) => $q->orWhere('id', $order->vehicle_id))
                ->orderBy('brand')->get(),
            'leasings' => Leasing::where('is_active', true)->orderBy('name')->get(),
            'salesUsers' => User::where('role', 'sales')->orderBy('name')->get(),
            'statusLabels' => Order::statusLabels(),
        ];
    }

    private function validateData(Request $request, bool $includeStatus = false): array
    {
        $rules = [
            'order_date' => ['required', 'date'],
            'sales_id' => ['required', 'exists:users,id'],
            'customer_id' => ['required', 'exists:customers,id'],
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'target_leasing_id' => ['nullable', 'exists:leasings,id'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'down_payment' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'tenor' => ['required', 'integer', 'min:1', 'max:60'],
            'installment_estimate' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
        ];

        if ($includeStatus) {
            $rules['status'] = ['required', 'in:'.implode(',', array_keys(Order::statusLabels()))];
        }

        $data = $request->validate($rules);

        // Sales biasa tidak boleh membuat/mengubah order atas nama sales lain.
        if (auth()->user()->isSales()) {
            $data['sales_id'] = auth()->id();
        }

        return $data;
    }
}
