<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Order - LOMS</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Helvetica, Arial, sans-serif; color: #1e293b; font-size: 11px; }
        h1 { font-size: 16px; margin: 0 0 4px; }
        .subtitle { color: #64748b; font-size: 10px; margin-bottom: 12px; }
        .filters { font-size: 10px; color: #64748b; margin-bottom: 16px; }
        .filters span { margin-right: 14px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 6px; border-bottom: 1px solid #e2e8f0; }
        th { color: #475569; font-weight: bold; border-bottom: 2px solid #94a3b8; }
        td.right, th.right { text-align: right; }
        tfoot td { font-weight: bold; border-top: 2px solid #94a3b8; border-bottom: none; }
        .badge { font-size: 9px; padding: 2px 6px; border-radius: 8px; background: #f1f5f9; }
    </style>
</head>
<body>
    <h1>Laporan Order Leasing</h1>
    <p class="subtitle">Dicetak {{ now()->format('d/m/Y H:i') }}</p>

    @if (array_filter($filters))
        <div class="filters">
            @if ($filters['date_from']) <span>Dari: {{ \Carbon\Carbon::parse($filters['date_from'])->format('d/m/Y') }}</span> @endif
            @if ($filters['date_to']) <span>Sampai: {{ \Carbon\Carbon::parse($filters['date_to'])->format('d/m/Y') }}</span> @endif
            @if ($filters['sales']) <span>Sales: {{ $filters['sales'] }}</span> @endif
            @if ($filters['leasing']) <span>Leasing: {{ $filters['leasing'] }}</span> @endif
            @if ($filters['status']) <span>Status: {{ $filters['status'] }}</span> @endif
        </div>
    @endif

    <table>
        <thead>
            <tr>
                <th>No. Order</th>
                <th>Tanggal</th>
                <th>Customer</th>
                <th>Sales</th>
                <th>Leasing</th>
                <th>Status</th>
                <th class="right">Harga</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($orders as $order)
                <tr>
                    <td>{{ $order->order_number }}</td>
                    <td>{{ $order->order_date->format('d/m/Y') }}</td>
                    <td>{{ $order->customer->name ?? '-' }}</td>
                    <td>{{ $order->sales->name ?? '-' }}</td>
                    <td>{{ $order->targetLeasing->name ?? '-' }}</td>
                    <td><span class="badge">{{ $statusLabels[$order->status] ?? $order->status }}</span></td>
                    <td class="right">Rp{{ number_format($order->price, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align:center; color:#94a3b8; padding: 20px 0;">Tidak ada data.</td>
                </tr>
            @endforelse
        </tbody>
        @if ($orders->isNotEmpty())
            <tfoot>
                <tr>
                    <td colspan="6">Total ({{ $orders->count() }} order)</td>
                    <td class="right">Rp{{ number_format($totalValue, 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        @endif
    </table>
</body>
</html>
