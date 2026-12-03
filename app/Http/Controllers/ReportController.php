<?php

namespace App\Http\Controllers;

use App\Exports\OrdersExport;
use App\Models\Leasing;
use App\Models\Order;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $orders = $this->filteredQuery($request)
            ->latest('order_date')
            ->paginate(20)
            ->withQueryString();

        $summaryQuery = $this->filteredQuery($request);

        return view('reports.index', [
            'orders' => $orders,
            'totalOrders' => (clone $summaryQuery)->count(),
            'totalValue' => (clone $summaryQuery)->sum('price'),
            'approvedCount' => (clone $summaryQuery)->where('status', 'approved')->count(),
            'statusLabels' => Order::statusLabels(),
            'salesUsers' => User::where('role', 'sales')->orderBy('name')->get(),
            'leasings' => Leasing::orderBy('name')->get(),
        ]);
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $orders = $this->filteredQuery($request)->latest('order_date')->get();

        $filename = 'laporan-order-'.now()->format('Ymd-His').'.xlsx';

        return Excel::download(new OrdersExport($orders), $filename);
    }

    public function pdf(Request $request): Response
    {
        $orders = $this->filteredQuery($request)->latest('order_date')->get();

        $data = [
            'orders' => $orders,
            'totalValue' => $orders->sum('price'),
            'statusLabels' => Order::statusLabels(),
            'filters' => [
                'date_from' => $request->get('date_from'),
                'date_to' => $request->get('date_to'),
                'sales' => optional(User::find($request->get('sales_id')))->name,
                'leasing' => optional(Leasing::find($request->get('target_leasing_id')))->name,
                'status' => Order::statusLabels()[$request->get('status')] ?? null,
            ],
        ];

        $pdf = Pdf::loadView('reports.pdf', $data)->setPaper('a4', 'landscape');

        $filename = 'laporan-order-'.now()->format('Ymd-His').'.pdf';

        return $pdf->stream($filename);
    }

    private function filteredQuery(Request $request)
    {
        // Validasi filter dulu: tanggal/ID yang rusak harus jadi pesan validasi, bukan HTTP 500.
        $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'sales_id' => ['nullable', 'integer'],
            'target_leasing_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:'.implode(',', array_keys(Order::statusLabels()))],
        ]);

        return Order::query()
            ->with(['customer', 'vehicle', 'sales', 'targetLeasing'])
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('order_date', '>=', $request->date('date_from')))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('order_date', '<=', $request->date('date_to')))
            ->when($request->filled('sales_id'), fn ($q) => $q->where('sales_id', $request->integer('sales_id')))
            ->when($request->filled('target_leasing_id'), fn ($q) => $q->where('target_leasing_id', $request->integer('target_leasing_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')));
    }
}
