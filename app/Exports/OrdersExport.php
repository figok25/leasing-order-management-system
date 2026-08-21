<?php

namespace App\Exports;

use App\Models\Order;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class OrdersExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
{
    public function __construct(private Collection $orders)
    {
    }

    public function collection(): Collection
    {
        return $this->orders;
    }

    public function headings(): array
    {
        return [
            'No. Order', 'Tanggal', 'Customer', 'Kendaraan', 'Sales',
            'Leasing Tujuan', 'Status', 'Harga', 'DP', 'Tenor (bulan)', 'Estimasi Angsuran',
        ];
    }

    /**
     * @param  Order  $order
     */
    public function map($order): array
    {
        return [
            $order->order_number,
            $order->order_date->format('d/m/Y'),
            $order->customer->name ?? '-',
            $order->vehicle->full_name ?? '-',
            $order->sales->name ?? '-',
            $order->targetLeasing->name ?? '-',
            Order::statusLabels()[$order->status] ?? $order->status,
            (float) $order->price,
            (float) $order->down_payment,
            $order->tenor,
            (float) $order->installment_estimate,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
