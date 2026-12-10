@extends('layouts.app')

@section('title', 'Detail Transaksi RAB - SIMAK ATMI')

@section('content')
<style>
    .detail-header { display: flex; justify-content: space-between; align-items: center; gap: 16px; margin-bottom: 24px; flex-wrap: wrap; }
    .detail-title { font-size: 28px; font-weight: 800; color: #111827; }
    .detail-actions { display: flex; gap: 10px; }
    .detail-button { display: inline-flex; align-items: center; gap: 8px; padding: 10px 16px; border: 0; border-radius: 9px; background: #074768; color: #FFF; font-size: 13px; font-weight: 700; text-decoration: none; cursor: pointer; }
    .detail-button:not(.secondary) { background: #A32121; }
    .detail-button.secondary { background: #E5E7EB; color: #1F2937; }
    .detail-card { background: #FFF; border: 1px solid #D1D5DB; border-radius: 16px; padding: 26px; box-shadow: 2px 4px 10px 2px rgba(0, 0, 0, .12); }
    .detail-period { color: #374151; font-size: 14px; line-height: 1.8; margin-bottom: 18px; }
    .detail-period strong { color: #111827; }
    .table-container { overflow-x: auto; }
    .detail-table { width: 100%; min-width: 760px; border-collapse: collapse; font-size: 13px; }
    .detail-table th, .detail-table td { border: 1.5px solid #000; padding: 10px 12px; }
    .detail-table th { background: #FBAA19; color: #111827; font-weight: 700; text-align: center; }
    .detail-table td.amount { text-align: right; white-space: nowrap; }
    .detail-total { font-weight: 800; background: #FBAA19; color: #111827; }
    .detail-empty { text-align: center; color: #6B7280; padding: 28px !important; }
    @media print {
        @page { size: landscape; margin: 12mm; }
        html, body { height: auto !important; overflow: visible !important; background: #FFF !important; }
        .topbar, .sidebar, .hamburger-btn, .detail-actions { display: none !important; }
        .app-body, .main-content { display: block !important; height: auto !important; overflow: visible !important; padding: 0 !important; }
        .detail-card { border: 0; box-shadow: none; padding: 0; }
        .detail-table th,
        .detail-total {
            background-color: #FBAA19 !important;
            color: #111827 !important;
            font-weight: 700 !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        table { width: 100% !important; table-layout: fixed; font-size: 10px !important; }
        th, td { word-wrap: break-word; overflow-wrap: anywhere; padding: 4px !important; }
        body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
</style>

<div class="detail-header">
    <h1 class="detail-title">Rincian Realisasi RAB</h1>
    <div class="detail-actions">
        <a class="detail-button secondary" href="{{ route('laporan.rab', ['tahun' => $tahun, 'bulan' => $bulan, 'lini' => $liniUsaha]) }}">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Laporan
        </a>
        <button type="button" class="detail-button" onclick="window.print()">
            <i class="fa-solid fa-file-pdf"></i> Cetak PDF
        </button>
    </div>
</div>

<div class="detail-card">
    <div class="detail-period">
        <div><strong>Periode laporan:</strong> {{ $monthName }} {{ $tahun }}{{ $weekName ? ' · '.$weekName : '' }}</div>
        <div><strong>Lini usaha:</strong> {{ $liniUsaha === 'ALL' ? 'Semua Lini Usaha' : $businessLines[$liniUsaha] }}</div>
        @if($budgetItem)
            <div><strong>Pos RAB:</strong> {{ $budgetItem->nama_deskripsi }} ({{ $budgetItem->coa?->kode_akun ?? '-' }})</div>
        @elseif(isset($filters['kategori']))
            <div><strong>Kategori:</strong> {{ $filters['kategori'] === 'CASH_IN' ? 'Penerimaan Uang Tunai' : 'Pengeluaran Uang Tunai' }}</div>
        @else
            <div><strong>Rincian:</strong> Seluruh transaksi yang terkait dengan pos RAB</div>
        @endif
    </div>

    <div class="table-container">
        <div class="scrollable-table-container" style="width: 100%; cursor: grab; overflow-x: auto; -webkit-overflow-scrolling: touch;">
        <table class="detail-table">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>No. Transaksi</th>
                    <th>Pos RAB</th>
                    <th>Deskripsi Transaksi</th>
                    <th>Sumber Dana</th>
                    <th>Nominal</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transactions as $row)
                    @php($transaction = $row['transaction'])
                    <tr>
                        <td>{{ \App\Support\FinancialReportPeriod::formatDate($transaction->tgl_transaksi) }}</td>
                        <td>TRX-{{ str_pad((string) $transaction->id_transaksi, 6, '0', STR_PAD_LEFT) }}</td>
                        <td>{{ $row['budget_item']?->nama_deskripsi ?? $transaction->budgetItem?->nama_deskripsi ?? '-' }}</td>
                        <td>{{ $transaction->deskripsi }}</td>
                        <td>{{ $transaction->sourceAccount?->kode_akun ?? '-' }} - {{ $transaction->sourceAccount?->nama_akun ?? ucfirst($transaction->sumber_dana) }}</td>
                        <td class="amount">Rp{{ number_format($row['amount'], 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="detail-empty">Tidak ada transaksi untuk filter laporan ini.</td></tr>
                @endforelse
            </tbody>
            @if($transactions->isNotEmpty())
                <tfoot>
                    <tr class="detail-total">
                        <td colspan="5">TOTAL REALISASI</td>
                        <td class="amount">Rp{{ number_format($transactions->sum('amount'), 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>
        </div>
    </div>
</div>
@endsection
