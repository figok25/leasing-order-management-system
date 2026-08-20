<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalOrders = Order::count();
        $ordersToday = Order::whereDate('order_date', today())->count();
        $ordersThisMonth = Order::whereMonth('order_date', now()->month)
            ->whereYear('order_date', now()->year)
            ->count();

        $statusLabels = [
            'draft' => 'Draft',
            'incomplete_documents' => 'Dok. Tidak Lengkap',
            'ready_to_submit' => 'Siap Diajukan',
            'submitted' => 'Diajukan',
            'survey' => 'Survey',
            'pending' => 'Pending',
            'approved' => 'Approve',
            'rejected' => 'Reject',
            'cancelled' => 'Cancel',
        ];

        $statusCounts = Order::select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusChart = collect($statusLabels)->map(fn ($label, $key) => [
            'label' => $label,
            'total' => (int) ($statusCounts[$key] ?? 0),
        ])->values();

        $months = collect(range(5, 0))->map(fn ($i) => [
            'key' => now()->subMonths($i)->format('Y-m'),
            'label' => now()->subMonths($i)->translatedFormat('M'),
        ]);

        $monthlyCounts = Order::selectRaw("DATE_FORMAT(order_date, '%Y-%m') as ym, count(*) as total")
            ->where('order_date', '>=', now()->subMonths(5)->startOfMonth())
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $monthlyChart = $months->map(fn ($m) => [
            'label' => $m['label'],
            'total' => (int) ($monthlyCounts[$m['key']] ?? 0),
        ])->values();

        $recentOrders = Order::with(['customer', 'vehicle'])
            ->latest('order_date')
            ->take(5)
            ->get();

        $topPerformers = Order::select('sales_id', DB::raw('count(*) as total_orders'), DB::raw('sum(price) as total_amount'))
            ->where('status', 'approved')
            ->groupBy('sales_id')
            ->orderByDesc('total_amount')
            ->with('sales')
            ->take(5)
            ->get();

        $monthlyTarget = 20;
        $approvedThisMonth = Order::where('status', 'approved')
            ->whereMonth('updated_at', now()->month)
            ->whereYear('updated_at', now()->year)
            ->count();

        $companyTarget = 60;
        $approvedThisQuarter = Order::where('status', 'approved')
            ->where('updated_at', '>=', now()->startOfQuarter())
            ->count();

        return view('dashboard', compact(
            'totalOrders',
            'ordersToday',
            'ordersThisMonth',
            'statusChart',
            'monthlyChart',
            'recentOrders',
            'topPerformers',
            'monthlyTarget',
            'approvedThisMonth',
            'companyTarget',
            'approvedThisQuarter',
        ));
    }
}
