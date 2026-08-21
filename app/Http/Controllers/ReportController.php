<?php

namespace App\Http\Controllers;

use App\Models\Leasing;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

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

    public function exportCsv(Request $request): Response
    {
        $orders = $this->filteredQuery($request)->latest('order_date')->get();

        $filename = 'laporan-order-'.now()->format('Ymd-His').'.csv';

        $callback = function () use ($orders) {
            $handle = fopen('php://output', 'w');
            // BOM supaya Excel baca UTF-8 dengan benar (karakter "—" dkk).
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'No. Order', 'Tanggal', 'Customer', 'Kendaraan', 'Sales',
                'Leasing Tujuan', 'Status', 'Harga', 'DP', 'Tenor (bulan)', 'Estimasi Angsuran',
            ]);

            foreach ($orders as $order) {
                fputcsv($handle, [
                    $order->order_number,
                    $order->order_date->format('d/m/Y'),
                    $order->customer->name ?? '-',
                    $order->vehicle->full_name ?? '-',
                    $order->sales->name ?? '-',
                    $order->targetLeasing->name ?? '-',
                    Order::statusLabels()[$order->status] ?? $order->status,
                    $order->price,
                    $order->down_payment,
                    $order->tenor,
                    $order->installment_estimate,
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function print(Request $request): View
    {
        $orders = $this->filteredQuery($request)->latest('order_date')->get();

        return view('reports.print', [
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
        ]);
    }

    private function filteredQuery(Request $request)
    {
        return Order::query()
            ->with(['customer', 'vehicle', 'sales', 'targetLeasing'])
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('order_date', '>=', $request->date('date_from')))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('order_date', '<=', $request->date('date_to')))
            ->when($request->filled('sales_id'), fn ($q) => $q->where('sales_id', $request->integer('sales_id')))
            ->when($request->filled('target_leasing_id'), fn ($q) => $q->where('target_leasing_id', $request->integer('target_leasing_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')));
    }
}
