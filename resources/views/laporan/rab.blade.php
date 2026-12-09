@extends('layouts.app')

@section('title', 'Laporan RAB - SIMAK ATMI')

@section('content')
@php
    $formatPeriodAmount = fn ($amount) => $amount < 0
        ? '(Rp'.number_format(abs($amount), 0, ',', '.').')'
        : 'Rp'.number_format($amount, 0, ',', '.');
@endphp
<style>
    .header-section { margin-bottom: 24px; }
    .page-title { font-size: 32px; font-weight: 800; color: #000; margin-bottom: 12px; }
    .btn-action-row { display: flex; justify-content: flex-end; gap: 12px; align-items: center; }
    .btn-action {
        color: #FFF; border: 0; padding: 10px 20px; border-radius: 10px; font-size: 14px;
        font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;
        text-decoration: none; transition: opacity .2s;
    }
    .btn-action:hover { opacity: .9; }
    .btn-cetak-pdf { background: #A32121; }
    .btn-ekspor-excel { background: #007B42; }
    .laporan-card {
        background: #FFF; border: 1px solid #D1D5DB; border-radius: 16px; padding: 28px;
        box-shadow: 2px 4px 10px 2px rgba(0, 0, 0, .12);
    }
    .filter-bar {
        display: flex; gap: 12px; margin-bottom: 20px; align-items: end; flex-wrap: wrap;
    }
    .filter-field { display: flex; flex-direction: column; gap: 6px; }
    .filter-label { color: #374151; font-size: 12px; font-weight: 700; }
    .period-filter-control { display: grid; gap: 8px; }
    .period-mode-options { display: flex; gap: 14px; flex-wrap: wrap; }
    .period-mode-options label { display: inline-flex; gap: 6px; align-items: center; color: #374151; font-size: 12px; font-weight: 600; }
    .period-inputs { display: flex; gap: 12px; flex-wrap: wrap; border: 0; margin: 0; padding: 0; min-width: 0; }
    .period-inputs[disabled] { display: none; }
    .periode-select {
        width: 190px; background: #074768; color: #FFF; border: 0; padding: 10px 38px 10px 16px;
        border-radius: 10px; font-size: 13.5px; font-weight: 700; outline: none; cursor: pointer;
        appearance: none; background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='white'%3e%3cpath d='M7 10l5 5 5-5z'/%3e%3c/svg%3e");
        background-repeat: no-repeat; background-position: right 12px center; background-size: 20px;
    }
    .btn-filter {
        background: #074768; color: #FFF; border: 0; padding: 10px 18px; border-radius: 10px;
        font-size: 13.5px; font-weight: 700; cursor: pointer;
    }
    .report-period { color: #374151; font-size: 13px; margin: 4px 0 18px; }
    .report-period strong { color: #111827; }
    .table-container { width: 100%; overflow-x: auto; }
    .scrollable-table-container { cursor: grab; }
    .scrollable-table-container.is-dragging { cursor: grabbing; user-select: none; }
    .rab-table { width: 100%; min-width: 1040px; border-collapse: collapse; font-size: 13px; }
    .rab-print-table { display: none; }
    .rab-table th { border: 1.5px solid #000; padding: 10px; text-align: center; font-weight: 700; color: #111827; background: #FBAA19; }
    .rab-table td { border: 1.5px solid #000; padding: 8px 10px; color: #1F2937; }
    .category-header-row { background: #E5E7EB; font-weight: 800; color: #000; }
    .category-header-row td { background: #E5E7EB; }
    .total-row { font-weight: 800; background: #CBD5E1; }
    .total-row td { background: #CBD5E1; }
    .saldo-akhir-row { font-weight: 800; background: #FBAA19; }
    .saldo-akhir-row td { background: #FBAA19; }
    .saldo-akhir-row .amount-link { color: #166534; }
    .saldo-akhir-row .amount-negative { color: #DC2626; font-weight: 800; }
    .coa-code { display: block; color: #6B7280; font-size: 11px; margin-bottom: 2px; }
    .amount-cell { text-align: right; white-space: nowrap; }
    .amount-link { color: #074768; font-weight: 700; text-decoration: underline dotted; text-underline-offset: 3px; }
    .amount-link:hover { color: #0B78A5; text-decoration: underline; }
    .empty-row { text-align: center; color: #6B7280 !important; font-style: italic; }
    .table-note { color: #6B7280; font-size: 11px; margin-top: 10px; }
    @media (max-width: 760px) {
        .page-title { font-size: 27px; }
        .laporan-card { padding: 18px; }
        .header-section { display: flex; flex-direction: column; gap: 10px; }
        .btn-action-row { justify-content: flex-start; flex-wrap: wrap; }
        .filter-bar { align-items: stretch; }
        .filter-field, .periode-select { width: 100%; }
    }
    @media print {
        @page { size: landscape; margin: 12mm; }
        html, body { width: auto !important; min-height: 0 !important; height: auto !important; overflow: visible !important; background: #FFF !important; }
        .rab-table th { background: #FBAA19 !important; color: #111827 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .rab-table .category-header-row td { background: #E5E7EB !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .rab-table .total-row td { background: #CBD5E1 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .rab-table .saldo-akhir-row td { background: #FBAA19 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .topbar, .sidebar, .hamburger-btn, .btn-action-row, .filter-bar { display: none !important; }
        .app-body, .main-content { display: block !important; width: auto !important; height: auto !important; min-height: 0 !important; overflow: visible !important; padding: 0 !important; }
        .header-section { display: none !important; }
        .laporan-card { border: 0 !important; border-radius: 0 !important; padding: 0 !important; box-shadow: none !important; }
        .table-container { overflow: visible !important; }
        .rab-table {
            width: 100% !important;
            min-width: 0 !important;
            max-width: 100% !important;
            table-layout: fixed !important;
            font-size: 7pt !important;
        }
        .rab-table th, .rab-table td { padding: 3px 4px !important; overflow-wrap: anywhere; }
        .rab-summary-table th:first-child, .rab-summary-table td:first-child { width: 18%; }
        .rab-summary-table th:nth-child(2), .rab-summary-table td:nth-child(2) { width: 16%; }
        .rab-summary-table th:nth-child(n+3), .rab-summary-table td:nth-child(n+3) { width: 11%; }
        .rab-detail-screen-table { display: none !important; }
        .rab-print-table { display: table !important; }
        .rab-print-table th:first-child, .rab-print-table td:first-child { width: 24%; }
        .rab-print-table th:nth-child(n+2):nth-child(-n+5),
        .rab-print-table td:nth-child(n+2):nth-child(-n+5) { width: 12%; }
        .rab-print-table th:nth-child(n+6), .rab-print-table td:nth-child(n+6) { width: 9.3%; }
        .rab-print-table .print-week-value { display: block; white-space: nowrap; }
        .rab-print-table .print-week-value + .print-week-value { margin-top: 2px; }
        .amount-link { color: #1F2937 !important; text-decoration: none !important; }
        .saldo-akhir-row .amount-link { color: #166534 !important; }
        .saldo-akhir-row .amount-negative { color: #DC2626 !important; font-weight: 800 !important; }
        .table-note { font-size: 8px !important; }
        .monthly-rab-detail { break-before: page; }
        .monthly-rab-detail:first-of-type { break-before: auto; }
        .monthly-rab-heading { break-after: avoid; }
    }
</style>

<div class="header-section">
    <h1 class="page-title">Laporan RAB</h1>
    <div class="btn-action-row">
        <button type="button" class="btn-action btn-cetak-pdf" onclick="window.print()">
            <i class="fa-solid fa-file-pdf"></i> Cetak PDF
        </button>
        <a class="btn-action btn-ekspor-excel" href="{{ route('laporan.rab.export', [
            'periode_mode' => $periodMode,
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_akhir' => $tanggalAkhir,
            'bulan_mulai' => $bulanMulai,
            'bulan_akhir' => $bulanAkhir,
            'lini' => $liniUsaha,
        ]) }}">
            <i class="fa-solid fa-file-excel"></i> Ekspor Excel
        </a>
    </div>
</div>

<div class="laporan-card">
    <div class="print-document-title">
        Laporan Rekap RAB
        <p>Periode: {{ $period['period'] }}</p>
    </div>
    <form class="filter-bar" action="{{ route('laporan.rab') }}" method="GET">
        <input type="hidden" name="lini" value="{{ $liniUsaha }}">
        @include('laporan.partials.period-filter', [
            'periodMode' => $periodMode,
            'tanggalMulai' => $tanggalMulai,
            'tanggalAkhir' => $tanggalAkhir,
            'bulanMulai' => $bulanMulai,
            'bulanAkhir' => $bulanAkhir,
        ])
        <button type="submit" class="btn-filter"><i class="fa-solid fa-filter"></i> Tampilkan</button>
    </form>

    <p class="report-period"><strong>Periode laporan:</strong> {{ $period['period'] }}</p>

    <div class="table-container">
        <table class="rab-table rab-summary-table">
            <thead>
                <tr>
                    <th>Bulan</th>
                    <th>Rentang Realisasi</th>
                    <th>RAB Penerimaan</th>
                    <th>Realisasi Penerimaan</th>
                    <th>RAB Pengeluaran</th>
                    <th>Realisasi Pengeluaran</th>
                    <th>Saldo Anggaran</th>
                    <th>Saldo Realisasi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($monthlyReports as $monthReport)
                    @php
                        $summary = $monthReport['data']['lineSummary'];
                        $actualStart = \Carbon\Carbon::parse($monthReport['start'])->format('d/m/Y');
                        $actualEnd = \Carbon\Carbon::parse($monthReport['end'])->format('d/m/Y');
                    @endphp
                    <tr>
                        <td>{{ $monthReport['label'] }}</td>
                        <td>{{ $actualStart === $actualEnd ? $actualStart : $actualStart.'–'.$actualEnd }}</td>
                        <td class="amount-cell">{{ $formatPeriodAmount($summary['income_budget']) }}</td>
                        <td class="amount-cell">{{ $formatPeriodAmount($summary['income_actual']) }}</td>
                        <td class="amount-cell">{{ $formatPeriodAmount($summary['expense_budget']) }}</td>
                        <td class="amount-cell">{{ $formatPeriodAmount($summary['expense_actual']) }}</td>
                        <td class="amount-cell">{{ $formatPeriodAmount($summary['budget_balance']) }}</td>
                        <td class="amount-cell">{{ $formatPeriodAmount($summary['actual_balance']) }}</td>
                    </tr>
                @endforeach
                <tr class="total-row">
                    <td colspan="2">TOTAL AKUMULASI PERIODE</td>
                    <td class="amount-cell">{{ $formatPeriodAmount($periodTotals['income_budget']) }}</td>
                    <td class="amount-cell">{{ $formatPeriodAmount($periodTotals['income_actual']) }}</td>
                    <td class="amount-cell">{{ $formatPeriodAmount($periodTotals['expense_budget']) }}</td>
                    <td class="amount-cell">{{ $formatPeriodAmount($periodTotals['expense_actual']) }}</td>
                    <td class="amount-cell">{{ $formatPeriodAmount($periodTotals['budget_balance']) }}</td>
                    <td class="amount-cell">{{ $formatPeriodAmount($periodTotals['actual_balance']) }}</td>
                </tr>
            </tbody>
        </table>
    </div>
    <p class="table-note">Untuk rentang parsial, realisasi mengikuti tanggal terpilih. RAB tetap dijumlahkan penuh per bulan dan tidak diprorata. Di bawah ini tersedia rincian mingguan tiap bulan.</p>
    @foreach($monthlyReports as $monthReport)
        @include('laporan.partials.rab-month', ['monthReport' => $monthReport])
    @endforeach
</div>
@endsection
