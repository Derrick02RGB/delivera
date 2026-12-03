<?php

namespace App\Http\Controllers;

use App\Services\DashboardStatsService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly DashboardStatsService $stats,
    ) {}

    public function index(Request $request): View
    {
        $startDate = $request->input('start_date', now()->subDays(30)->toDateString());
        $endDate = $request->input('end_date', now()->toDateString());
        $status = $request->input('status');

        $report = $this->stats->getReportData($startDate, $endDate, $status);

        $breakdown = collect($report['daily_breakdown']);
        $chartSeries = [
            'labels' => $breakdown->map(fn ($d) => \Carbon\Carbon::parse($d['date'])->translatedFormat('d M'))->values()->all(),
            'totals' => $breakdown->pluck('count')->values()->all(),
            'delivered' => $breakdown->pluck('delivered')->values()->all(),
        ];

        return view('shared.reports', [
            'report' => $report,
            'statusFilter' => $status,
            'chartSeries' => $chartSeries,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $startDate = $request->input('start_date', now()->subDays(30)->toDateString());
        $endDate = $request->input('end_date', now()->toDateString());
        $status = $request->input('status');

        $report = $this->stats->getReportData($startDate, $endDate, $status);
        $filename = 'laporan-delivera-'.$report['start_date'].'-sd-'.$report['end_date'].'.csv';

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM for clean Excel rendering on Windows
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Kode Pesanan',
                'Tanggal Pesanan',
                'Pelanggan',
                'Alamat Tujuan',
                'Ringkasan Barang',
                'Total Nilai (Rp)',
                'Status Pesanan',
                'ID Pengiriman',
                'Jadwal Kirim',
                'Supir',
                'Kendaraan',
                'Status Pengiriman',
            ]);

            foreach ($report['orders'] as $order) {
                fputcsv($out, [
                    $order->order_code,
                    $order->order_date?->format('Y-m-d'),
                    $order->customer?->company_name ?? '-',
                    $order->delivery_address,
                    $order->item_summary,
                    (float) $order->total_amount,
                    $order->status_label,
                    $order->delivery?->delivery_code ?? '-',
                    $order->delivery?->delivery_date?->format('Y-m-d') ?? '-',
                    $order->delivery?->driver?->user?->name ?? '-',
                    $order->delivery?->vehicle ? $order->delivery->vehicle->vehicle_type.' '.$order->delivery->vehicle->vehicle_number : '-',
                    $order->delivery?->status_label ?? '-',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
