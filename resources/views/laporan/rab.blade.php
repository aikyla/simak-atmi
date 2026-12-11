@extends('layouts.app')

@section('title', 'Laporan RAB - SIMAK ATMI')

@section('content')
@php
    $formatPeriodAmount = fn ($amount) => $amount < 0
        ? '(Rp'.number_format(abs($amount), 0, ',', '.').')'
        : 'Rp'.number_format($amount, 0, ',', '.');
    $formatCompactAmount = function ($amount) use ($formatPeriodAmount) {
        $amount = (float) $amount;
        $magnitude = abs($amount);
        $units = [
            ['scale' => 1_000, 'suffix' => 'rb'],
            ['scale' => 1_000_000, 'suffix' => 'jt'],
            ['scale' => 1_000_000_000, 'suffix' => 'm'],
            ['scale' => 1_000_000_000_000, 'suffix' => 't'],
            ['scale' => 1_000_000_000_000_000, 'suffix' => 'kuadriliun'],
        ];

        foreach ($units as $index => $unit) {
            if ($magnitude < $unit['scale']) {
                continue;
            }

            $scaled = round($magnitude / $unit['scale'], 1);
            if ($scaled >= 1000 && isset($units[$index + 1])) {
                continue;
            }

            $formatted = rtrim(rtrim(number_format($scaled, 1, ',', '.'), '0'), ',');
            $formatted = ($amount < 0 ? '(Rp' : 'Rp').$formatted.$unit['suffix'];

            return $amount < 0 ? $formatted.')' : $formatted;
        }

        return $formatPeriodAmount($amount);
    };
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
        display: flex; gap: 12px; margin-bottom: 20px; align-items: flex-end; flex-wrap: wrap;
    }
    .filter-field { display: flex; flex-direction: column; gap: 6px; }
    .filter-label { color: #374151; font-size: 12px; font-weight: 700; }
    .period-filter-control { display: flex; align-items: flex-end; gap: 12px; flex-wrap: wrap; }
    .periode-select {
        width: 190px; background: #074768; color: #FFF; border: 0; padding: 10px 38px 10px 16px;
        border-radius: 10px; font-size: 13.5px; font-weight: 700; outline: none; cursor: pointer;
        appearance: none; background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='white'%3e%3cpath d='M7 10l5 5 5-5z'/%3e%3c/svg%3e");
        background-repeat: no-repeat; background-position: right 12px center; background-size: 20px;
    }
    .date-picker { position: relative; display: block; }
    .date-picker-button { display: flex; align-items: center; justify-content: space-between; gap: 10px; height: 42px; box-sizing: border-box; padding-right: 14px; background-image: none; text-align: left; }
    .date-picker-button:focus-visible { outline: 2px solid #60A5FA; outline-offset: 2px; }
    .date-picker-button span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .date-picker-input { position: absolute; inset: 0; width: 100%; height: 100%; opacity: 0; pointer-events: none; }
    .btn-filter {
        height: 42px; box-sizing: border-box; background: #074768; color: #FFF; border: 0; padding: 10px 18px; border-radius: 10px;
        font-size: 13.5px; font-weight: 700; cursor: pointer;
    }
    .filter-bar > .btn-filter { align-self: flex-end; }
    .filter-error { flex-basis: 100%; color: #B91C1C; font-size: 12px; }
    .report-period { color: #374151; font-size: 13px; margin: 4px 0 18px; }
    .report-period strong { color: #111827; }
    .report-view-navigation {
        display: inline-flex;
        width: max-content;
        max-width: 100%;
        flex-wrap: nowrap;
        gap: 4px;
        margin-bottom: 16px;
        padding: 4px;
        border: 1px solid #CBD5E1;
        border-radius: 999px;
        background: #F1F5F9;
        overflow-x: auto;
        overscroll-behavior-x: contain;
    }
    .report-view-tab {
        flex: 0 0 auto;
        white-space: nowrap;
        padding: 8px 18px;
        border: 0;
        border-radius: 999px;
        color: #475569;
        background: transparent;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
    }
    .report-view-tab[aria-pressed="true"] {
        color: #FFF;
        background: #074768;
        box-shadow: 0 1px 3px rgba(0, 0, 0, .16);
    }
    .report-view-tab:focus-visible { outline: 2px solid #60A5FA; outline-offset: 2px; }
    .report-view-panel[hidden] { display: none; }
    .metrics-grid-4 {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 18px;
    }
    .metric-item-card {
        display: flex;
        min-width: 0;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 18px 14px;
        border: 1px solid #E5E7EB;
        border-radius: 14px;
        box-shadow: 2px 4px 8px rgba(0, 0, 0, .05);
        text-align: center;
        transition: transform .2s ease;
    }
    .metric-item-card:hover { transform: translateY(-2px); }
    .metric-card-green { background: #ECFDF5; }
    .metric-card-red { background: #FEF2F2; }
    .metric-card-blue { background: #EFF6FF; }
    .metric-card-amber { background: #FFFBEB; }
    .metric-label { display: block; min-height: 32px; margin-bottom: 8px; font-size: 11px; font-weight: 600; line-height: 16px; }
    .metric-label-green { color: #065F46; }
    .metric-label-red { color: #991B1B; }
    .metric-label-blue { color: #1E40AF; }
    .metric-label-amber { color: #92400E; }
    .metric-val {
        max-width: 100%;
        font-size: clamp(15px, 1.5vw, 24px);
        font-weight: 800;
        letter-spacing: -.5px;
        line-height: 1.25;
        white-space: nowrap;
    }
    .text-val-green { color: #047857; }
    .text-val-red { color: #B91C1C; }
    .text-val-blue { color: #1D4ED8; }
    .text-val-amber { color: #B45309; }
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
    .rab-detail-screen-table tbody tr:not(.category-header-row) td:nth-child(2),
    .rab-detail-screen-table tbody tr:not(.category-header-row) td:nth-child(4),
    .rab-detail-screen-table tbody tr:not(.category-header-row) td:nth-child(6),
    .rab-detail-screen-table tbody tr:not(.category-header-row) td:nth-child(8) {
        background: #F3E8FF;
        color: #1F2937;
    }
    .rab-detail-screen-table tbody tr:not(.category-header-row) td:nth-child(3),
    .rab-detail-screen-table tbody tr:not(.category-header-row) td:nth-child(5),
    .rab-detail-screen-table tbody tr:not(.category-header-row) td:nth-child(7),
    .rab-detail-screen-table tbody tr:not(.category-header-row) td:nth-child(9) {
        background: #D8B4FE;
        color: #1F2937;
    }
    .rab-print-table .print-week-value { color: #1F2937; padding: 2px 3px; }
    .rab-print-table .print-week-value:first-child { background: #F3E8FF; }
    .rab-print-table .print-week-value + .print-week-value { background: #D8B4FE; }
    @media (max-width: 1000px) {
        .metrics-grid-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 760px) {
        .page-title { font-size: 27px; }
        .laporan-card { padding: 18px; }
        .header-section { display: flex; flex-direction: column; gap: 10px; }
        .btn-action-row { justify-content: flex-start; flex-wrap: wrap; }
        .filter-bar { align-items: stretch; }
        .filter-field, .periode-select, .date-picker { width: 100%; }
        .date-picker-button { width: 100%; }
    }
    @media (max-width: 640px) {
        .metrics-grid-4 { grid-template-columns: 1fr; }
        .report-view-navigation { width: 100%; gap: 2px; padding: 3px; border-radius: 999px; }
        .report-view-tab { padding: 7px 8px; font-size: 12px; }
    }
    @media print {
        @page { size: landscape; margin: 12mm; }
        html, body { width: auto !important; min-height: 0 !important; height: auto !important; overflow: visible !important; background: #FFF !important; }
        .rab-table th { background: #FBAA19 !important; color: #111827 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .rab-table .category-header-row td { background: #E5E7EB !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .rab-table .total-row td { background: #CBD5E1 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .rab-table .saldo-akhir-row td { background: #FBAA19 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .rab-detail-screen-table tbody tr:not(.category-header-row) td:nth-child(2),
        .rab-detail-screen-table tbody tr:not(.category-header-row) td:nth-child(4),
        .rab-detail-screen-table tbody tr:not(.category-header-row) td:nth-child(6),
        .rab-detail-screen-table tbody tr:not(.category-header-row) td:nth-child(8) { background: #F3E8FF !important; }
        .rab-detail-screen-table tbody tr:not(.category-header-row) td:nth-child(3),
        .rab-detail-screen-table tbody tr:not(.category-header-row) td:nth-child(5),
        .rab-detail-screen-table tbody tr:not(.category-header-row) td:nth-child(7),
        .rab-detail-screen-table tbody tr:not(.category-header-row) td:nth-child(9) { background: #D8B4FE !important; }
        .rab-print-table .print-week-value:first-child { background: #F3E8FF !important; }
        .rab-print-table .print-week-value + .print-week-value { background: #D8B4FE !important; }
        .topbar, .sidebar, .hamburger-btn, .btn-action-row, .filter-bar, .report-view-navigation, .metrics-grid-4 { display: none !important; }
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
        .report-view-panel[hidden] { display: block !important; }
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
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_akhir' => $tanggalAkhir,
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
            'tanggalMulai' => $tanggalMulai,
            'tanggalAkhir' => $tanggalAkhir,
        ])
        <button type="submit" class="btn-filter"><i class="fa-solid fa-filter"></i> Tampilkan</button>
        @if ($errors->has('tanggal_mulai') || $errors->has('tanggal_akhir'))
            <div class="filter-error">{{ $errors->first('tanggal_mulai') ?: $errors->first('tanggal_akhir') }}</div>
        @endif
    </form>

    <p class="report-period"><strong>Periode laporan:</strong> {{ $period['period'] }}</p>

    <nav class="report-view-navigation" aria-label="Pilih tampilan Rekap RAB" data-report-view-control>
        <button type="button" class="report-view-tab" id="rab-summary-tab" aria-controls="rab-summary-panel" aria-pressed="true" data-report-view-tab="rab-summary-panel">Ringkasan</button>
        @foreach($monthlyReports as $monthReport)
            @php
                $monthPanelId = sprintf('rab-month-%d-%02d', $monthReport['year'], $monthReport['month']);
            @endphp
            <button type="button" class="report-view-tab" id="{{ $monthPanelId }}-tab" aria-controls="{{ $monthPanelId }}" aria-pressed="false" data-report-view-tab="{{ $monthPanelId }}">{{ $monthReport['label'] }}</button>
        @endforeach
    </nav>

    <div class="metrics-grid-4">
        <div class="metric-item-card metric-card-blue">
            <span class="metric-label metric-label-blue">RAB Penerimaan</span>
            <div class="metric-val text-val-blue" title="{{ $formatPeriodAmount($periodTotals['income_budget']) }}" aria-label="{{ $formatPeriodAmount($periodTotals['income_budget']) }}">{{ $formatCompactAmount($periodTotals['income_budget']) }}</div>
        </div>
        <div class="metric-item-card metric-card-green">
            <span class="metric-label metric-label-green">Realisasi Penerimaan</span>
            <div class="metric-val text-val-green" title="{{ $formatPeriodAmount($periodTotals['income_actual']) }}" aria-label="{{ $formatPeriodAmount($periodTotals['income_actual']) }}">{{ $formatCompactAmount($periodTotals['income_actual']) }}</div>
        </div>
        <div class="metric-item-card metric-card-amber">
            <span class="metric-label metric-label-amber">RAB Pengeluaran</span>
            <div class="metric-val text-val-amber" title="{{ $formatPeriodAmount($periodTotals['expense_budget']) }}" aria-label="{{ $formatPeriodAmount($periodTotals['expense_budget']) }}">{{ $formatCompactAmount($periodTotals['expense_budget']) }}</div>
        </div>
        <div class="metric-item-card metric-card-red">
            <span class="metric-label metric-label-red">Realisasi Pengeluaran</span>
            <div class="metric-val text-val-red" title="{{ $formatPeriodAmount($periodTotals['expense_actual']) }}" aria-label="{{ $formatPeriodAmount($periodTotals['expense_actual']) }}">{{ $formatCompactAmount($periodTotals['expense_actual']) }}</div>
        </div>
    </div>

    <div class="table-container report-view-panel" id="rab-summary-panel" aria-labelledby="rab-summary-tab" data-report-view-panel="rab-summary-panel">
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
                        $actualStart = \App\Support\FinancialReportPeriod::formatDate($monthReport['start']);
                        $actualEnd = \App\Support\FinancialReportPeriod::formatDate($monthReport['end']);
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
    @foreach($monthlyReports as $monthReport)
        @include('laporan.partials.rab-month', ['monthReport' => $monthReport])
    @endforeach
</div>
<script>
    (() => {
        document.querySelectorAll('[data-report-view-control]').forEach(control => {
            const tabs = control.querySelectorAll('[data-report-view-tab]');
            const panels = control.parentElement.querySelectorAll('[data-report-view-panel]');

            tabs.forEach(tab => {
                tab.addEventListener('click', () => {
                    const selectedView = tab.dataset.reportViewTab;

                    tabs.forEach(option => {
                        option.setAttribute('aria-pressed', String(option === tab));
                    });
                    panels.forEach(panel => {
                        panel.hidden = panel.dataset.reportViewPanel !== selectedView;
                    });
                });
            });
        });
    })();
</script>
@include('laporan.partials.print-link-free')
@endsection
