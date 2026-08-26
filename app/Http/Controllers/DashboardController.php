<?php

namespace App\Http\Controllers;

use App\Models\Leasing;
use App\Models\LeasingSubmission;
use App\Models\Order;
use App\Models\OrderTimeline;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    // Palet status selaras dengan brand LOMS: navy (proses), gold (menunggu),
    // plum (survey), forest green (approve), brick red (reject), stone (netral).
    private const STATUS_COLORS = [
        'draft' => '#a29a83',
        'incomplete_documents' => '#b27d26',
        'ready_to_submit' => '#b27d26',
        'submitted' => '#285c87',
        'survey' => '#5d3d6e',
        'pending' => '#b27d26',
        'approved' => '#226534',
        'rejected' => '#96391e',
        'cancelled' => '#a29a83',
    ];

    public function index(): View
    {
        $statusLabels = Order::statusLabels();

        $totalOrders = Order::count();
        $ordersToday = Order::whereDate('order_date', today())->count();
        $ordersThisMonth = Order::whereMonth('order_date', now()->month)
            ->whereYear('order_date', now()->year)
            ->count();

        // Stat cards utama + persentase perubahan dari minggu lalu.
        $statCards = collect([
            ['key' => null, 'label' => 'Total Order', 'icon' => 'cart', 'color' => 'blue'],
            ['key' => 'pending', 'label' => 'Pending', 'icon' => 'check-list', 'color' => 'emerald'],
            ['key' => 'survey', 'label' => 'Survey', 'icon' => 'users', 'color' => 'amber'],
            ['key' => 'approved', 'label' => 'Approve', 'icon' => 'check-circle', 'color' => 'violet'],
            ['key' => 'rejected', 'label' => 'Reject', 'icon' => 'x-circle', 'color' => 'red'],
        ])->map(function ($card) {
            $base = Order::query()->when($card['key'], fn ($q) => $q->where('status', $card['key']));

            $card['total'] = (clone $base)->count();
            $thisWeek = (clone $base)->where('order_date', '>=', now()->subDays(7))->count();
            $lastWeek = (clone $base)->whereBetween('order_date', [now()->subDays(14), now()->subDays(7)])->count();
            $card['change'] = $lastWeek > 0
                ? round((($thisWeek - $lastWeek) / $lastWeek) * 100)
                : ($thisWeek > 0 ? 100 : 0);

            return $card;
        });

        // Grafik order periode: total order vs approve, 6 bulan terakhir.
        $months = collect(range(5, 0))->map(fn ($i) => [
            'key' => now()->subMonths($i)->format('Y-m'),
            'label' => now()->subMonths($i)->translatedFormat('M'),
        ]);

        $monthlyOrders = Order::selectRaw("DATE_FORMAT(order_date, '%Y-%m') as ym, count(*) as total")
            ->where('order_date', '>=', now()->subMonths(5)->startOfMonth())
            ->groupBy('ym')->pluck('total', 'ym');

        $monthlyApproved = Order::selectRaw("DATE_FORMAT(order_date, '%Y-%m') as ym, count(*) as total")
            ->where('status', 'approved')
            ->where('order_date', '>=', now()->subMonths(5)->startOfMonth())
            ->groupBy('ym')->pluck('total', 'ym');

        $periodChart = $months->map(fn ($m) => [
            'label' => $m['label'],
            'order' => (int) ($monthlyOrders[$m['key']] ?? 0),
            'approve' => (int) ($monthlyApproved[$m['key']] ?? 0),
        ])->values();

        // Donut status pengajuan: hanya status yang benar-benar ada datanya.
        $statusCounts = Order::select('status', DB::raw('count(*) as total'))
            ->groupBy('status')->pluck('total', 'status');

        $statusDonut = $statusCounts->filter(fn ($count) => $count > 0)
            ->map(fn ($count, $status) => [
                'label' => $statusLabels[$status] ?? $status,
                'total' => (int) $count,
                'percent' => $totalOrders > 0 ? round($count / $totalOrders * 100) : 0,
                'color' => self::STATUS_COLORS[$status] ?? '#94a3b8',
            ])->sortByDesc('total')->values();

        // Top leasing berdasarkan jumlah pengajuan approve.
        $topLeasing = LeasingSubmission::select('leasing_id', DB::raw('count(*) as total'))
            ->where('status', 'approved')
            ->groupBy('leasing_id')
            ->orderByDesc('total')
            ->with('leasing')
            ->take(5)
            ->get()
            ->filter(fn ($row) => $row->leasing)
            ->values();
        $topLeasingMax = $topLeasing->max('total') ?: 1;

        $recentOrders = Order::with(['customer', 'vehicle'])
            ->latest('order_date')
            ->take(5)
            ->get();

        // Aktivitas terkini: riwayat timeline order lintas semua order, terbaru dulu.
        $recentActivity = OrderTimeline::with(['user', 'order'])
            ->latest('created_at')
            ->take(5)
            ->get();

        $topPerformers = Order::select('sales_id', DB::raw('count(*) as total_orders'), DB::raw('sum(price) as total_amount'))
            ->where('status', 'approved')
            ->groupBy('sales_id')
            ->orderByDesc('total_amount')
            ->with('sales')
            ->take(5)
            ->get();

        return view('dashboard', compact(
            'statCards',
            'periodChart',
            'statusDonut',
            'topLeasing',
            'topLeasingMax',
            'recentOrders',
            'recentActivity',
            'topPerformers',
            'totalOrders',
            'ordersToday',
            'ordersThisMonth',
            'statusLabels',
        ));
    }
}
