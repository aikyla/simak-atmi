@extends('layouts.app')

@section('title', 'Laporan Neraca - SIMAK ATMI')

@section('content')
<style>
    .header-section { margin-bottom: 24px; }
    .page-title { margin-bottom: 12px; color: #000; font-size: 32px; font-weight: 800; }
    .btn-action-row { display: flex; justify-content: flex-end; gap: 12px; align-items: center; flex-wrap: wrap; }
    .btn-cetak-pdf,
    .btn-ekspor-excel,
    .btn-filter {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 10px 20px;
        border: 0;
        border-radius: 10px;
        color: #fff;
        font-size: 14px;
        font-weight: 700;
        text-decoration: none;
        cursor: pointer;
        transition: opacity .2s;
    }
    .btn-cetak-pdf { background: #A32121; }
    .btn-ekspor-excel { background: #007B42; }
    .btn-filter { background: #074768; }
    .btn-cetak-pdf:hover,
    .btn-ekspor-excel:hover,
    .btn-filter:hover { opacity: .9; }

    .laporan-card {
        padding: 28px;
        border: 1px solid #D1D5DB;
        border-radius: 16px;
        background: #fff;
        box-shadow: 2px 4px 10px 2px rgba(0, 0, 0, .12);
    }
    .filter-bar { display: flex; align-items: flex-end; gap: 14px; flex-wrap: wrap; margin-bottom: 22px; }
    .filter-field { display: grid; gap: 6px; }
    .filter-field label { color: #374151; font-size: 12px; font-weight: 700; }
    .periode-select {
        width: 190px;
        padding: 10px 38px 10px 14px;
        border: 0;
        border-radius: 10px;
        outline: none;
        appearance: none;
        background-color: #074768;
        background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='white'%3e%3cpath d='M7 10l5 5 5-5z'/%3e%3c/svg%3e");
        background-position: right 12px center;
        background-repeat: no-repeat;
        background-size: 20px;
        color: #fff;
        cursor: pointer;
        font-size: 14px;
        font-weight: 700;
    }
    .date-select { padding-right: 14px; background-image: none !important; appearance: none; color-scheme: light; }
    input[type="date"].date-select::-webkit-calendar-picker-indicator { cursor: pointer; filter: brightness(0) invert(1); opacity: 1; }
    input[type="date"].date-select::-webkit-inner-spin-button,
    input[type="date"].date-select::-webkit-clear-button { display: none; }
    .period-label { margin: -6px 0 18px; color: #4B5563; font-size: 13px; }
    .print-period { display: none; margin-top: 4px; color: #4B5563; font-size: 12px; }
    .filter-error { flex-basis: 100%; color: #B91C1C; font-size: 12px; }

    .metrics-grid-4 { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; margin-bottom: 28px; }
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
    .metric-val { max-width: 100%; overflow: visible; font-size: clamp(15px, 1.5vw, 24px); font-weight: 800; letter-spacing: -.5px; line-height: 1.25; overflow-wrap: anywhere; white-space: normal; }
    .text-val-green { color: #047857; }
    .text-val-red { color: #B91C1C; }
    .text-val-blue { color: #1D4ED8; }
    .text-val-amber { color: #B45309; }
    .amount-negative { color: #B91C1C !important; }
    .amount-link { color: inherit; text-decoration: underline dotted; text-underline-offset: 3px; }
    .amount-link:hover { color: #074768; }

    .table-container { width: 100%; overflow-x: auto; }
    .laporan-table { width: 100%; border-collapse: collapse; font-size: 13px; }
    .print-only-table-body { display: none; }
    .laporan-table th,
    .laporan-table td { border: 1px solid #111827; padding: 8px 12px; color: #1F2937; }
    .laporan-table th { background: #FBAA19; color: #111827; font-weight: 700; text-align: center; }
    .laporan-table th:last-child,
    .laporan-table td:last-child { width: 220px; text-align: right; white-space: nowrap; }
    .row-section { background: #D1D5DB; font-weight: 800; text-transform: uppercase; }
    .row-group { background: #F3F4F6; font-weight: 700; }
    .row-subtotal,
    .row-total { background: #E5E7EB; font-weight: 800; }
    .row-final { background: #FBAA19; font-size: 13px; font-weight: 800; }
    .pagination-summary { margin-top: 16px; color: #4B5563; font-size: 13px; }
    .pagination-links { display: flex; justify-content: center; gap: 6px; flex-wrap: wrap; margin-top: 12px; }
    .pagination-links a,
    .pagination-links span {
        display: inline-flex;
        min-width: 36px;
        min-height: 36px;
        align-items: center;
        justify-content: center;
        padding: 6px 10px;
        border: 1px solid #D1D5DB;
        border-radius: 8px;
        color: #074768;
        font-size: 13px;
        text-decoration: none;
    }
    .pagination-links .active { border-color: #074768; background: #074768; color: #fff; }
    .pagination-links .disabled { color: #9CA3AF; }

    @media (max-width: 1000px) {
        .metrics-grid-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 640px) {
        .laporan-card { padding: 18px 14px; }
        .metrics-grid-4 { grid-template-columns: 1fr; }
        .periode-select { width: 100%; }
        .filter-field { flex: 1 1 140px; }
        .btn-filter { width: 100%; }
    }
    @media print {
        @page { size: landscape; margin: 12mm; }
        html, body { width: auto !important; height: auto !important; min-height: 0 !important; overflow: visible !important; background: #fff !important; }
        .topbar, .sidebar, .filter-bar, .btn-action-row, .period-label, .metrics-grid-4, .pagination-summary, .pagination-links {
            display: none !important;
        }
        .app-body { display: block !important; width: auto !important; height: auto !important; padding: 0 !important; overflow: visible !important; }
        .main-content { width: auto !important; height: auto !important; padding: 0 !important; overflow: visible !important; }
        .header-section { margin-bottom: 12px; }
        .page-title { font-size: 22px; }
        .print-period { display: block; }
        .laporan-card { padding: 0; border: 0; border-radius: 0; box-shadow: none; }
        .table-container { overflow: visible; }
        .laporan-table { font-size: 9px; }
        .laporan-table th, .laporan-table td { padding: 4px 6px; }
        .laporan-table tr { break-inside: avoid; }
        .laporan-table thead { display: table-header-group; }
        .screen-only-table-body { display: none !important; }
        .print-only-table-body { display: table-row-group !important; }
        * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
    }
</style>

@php
    $formatAccountingAmount = fn ($amount) => $amount < 0
        ? '(Rp'.number_format(abs($amount), 0, ',', '.').')'
        : 'Rp'.number_format($amount, 0, ',', '.');
    $formatCompactAmount = function ($amount) use ($formatAccountingAmount) {
        $absoluteAmount = abs($amount);
        $units = [
            1000000000000 => 'T',
            1000000000 => 'M',
            1000000 => 'jt',
            1000 => 'rb',
        ];

        foreach ($units as $threshold => $unit) {
            if ($absoluteAmount >= $threshold) {
                $shortAmount = number_format($absoluteAmount / $threshold, 1, ',', '.');
                $shortAmount = rtrim(rtrim($shortAmount, '0'), ',');

                return ($amount < 0 ? '(Rp' : 'Rp').$shortAmount.' '.$unit.($amount < 0 ? ')' : '');
            }
        }

        return $formatAccountingAmount($amount);
    };
@endphp

<div class="header-section">
    <div>
        <h1 class="page-title">Laporan Neraca</h1>
        <p class="print-period">Periode laporan: {{ $period }} (saldo s.d. {{ \Carbon\Carbon::parse($tanggalAkhir)->format('d/m/Y') }})</p>
    </div>
    <div class="btn-action-row">
        <button type="button" class="btn-cetak-pdf" onclick="window.print()">
            <i class="fa-solid fa-file-pdf" aria-hidden="true"></i> Cetak PDF
        </button>
        <a class="btn-ekspor-excel" href="{{ route('laporan.neraca.export', [
            'bulan' => $month,
            'tahun' => $year,
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_akhir' => $tanggalAkhir,
        ]) }}">
            <i class="fa-solid fa-file-excel" aria-hidden="true"></i> Ekspor Excel
        </a>
    </div>
</div>

<div class="laporan-card">
    <form class="filter-bar" method="GET" action="{{ route('laporan.neraca') }}">
        <div class="filter-field">
            <label for="bulan">Bulan</label>
            <select class="periode-select" name="bulan" id="bulan">
                @foreach ($months as $monthNumber => $monthName)
                    <option value="{{ $monthNumber }}" @selected($month === $monthNumber)>{{ $monthName }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-field">
            <label for="tahun">Tahun</label>
            <select class="periode-select" name="tahun" id="tahun">
                @foreach ($years as $yearOption)
                    <option value="{{ $yearOption }}" @selected($year === $yearOption)>{{ $yearOption }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-field">
            <label for="tanggal_mulai">Tanggal mulai</label>
            <input class="periode-select date-select" type="date" name="tanggal_mulai" id="tanggal_mulai" value="{{ $tanggalMulai }}">
        </div>
        <div class="filter-field">
            <label for="tanggal_akhir">Tanggal akhir</label>
            <input class="periode-select date-select" type="date" name="tanggal_akhir" id="tanggal_akhir" value="{{ $tanggalAkhir }}">
        </div>
        <button type="submit" class="btn-filter"><i class="fa-solid fa-filter" aria-hidden="true"></i> Tampilkan</button>
        @if ($errors->has('tanggal_mulai') || $errors->has('tanggal_akhir'))
            <div class="filter-error">{{ $errors->first('tanggal_mulai') ?: $errors->first('tanggal_akhir') }}</div>
        @endif
    </form>

    <p class="period-label">
        Periode laporan: <strong>{{ $period }}</strong>
        <span>(saldo kumulatif s.d. {{ \Carbon\Carbon::parse($tanggalAkhir)->format('d/m/Y') }})</span>
    </p>

    <div class="metrics-grid-4">
        <div class="metric-item-card metric-card-green">
            <span class="metric-label metric-label-green">Total Aset</span>
            <div class="metric-val {{ $totals['assets'] < 0 ? 'amount-negative' : 'text-val-green' }}" title="{{ $formatAccountingAmount($totals['assets']) }}" aria-label="{{ $formatAccountingAmount($totals['assets']) }}">{{ $formatCompactAmount($totals['assets']) }}</div>
        </div>
        <div class="metric-item-card metric-card-red">
            <span class="metric-label metric-label-red">Total Liabilities</span>
            <div class="metric-val {{ $totals['liabilities'] < 0 ? 'amount-negative' : 'text-val-red' }}" title="{{ $formatAccountingAmount($totals['liabilities']) }}" aria-label="{{ $formatAccountingAmount($totals['liabilities']) }}">{{ $formatCompactAmount($totals['liabilities']) }}</div>
        </div>
        <div class="metric-item-card metric-card-blue">
            <span class="metric-label metric-label-blue">Total Equities</span>
            <div class="metric-val {{ $totals['equities'] < 0 ? 'amount-negative' : 'text-val-blue' }}" title="{{ $formatAccountingAmount($totals['equities']) }}" aria-label="{{ $formatAccountingAmount($totals['equities']) }}">{{ $formatCompactAmount($totals['equities']) }}</div>
        </div>
        <div class="metric-item-card metric-card-amber">
            <span class="metric-label metric-label-amber">Balance Check</span>
            <div class="metric-val {{ $totals['is_balanced'] ? 'text-val-green' : 'text-val-red' }}" title="{{ $totals['is_balanced'] ? 'BALANCED' : 'NOT BALANCED: '.$formatAccountingAmount(abs($totals['balance_difference'])) }}">
                {{ $totals['is_balanced'] ? 'BALANCED' : 'NOT BALANCED' }}
                @unless ($totals['is_balanced'])
                    <small style="display: block; font-size: .75em; white-space: normal;">Selisih: {{ $formatAccountingAmount(abs($totals['balance_difference'])) }}</small>
                @endunless
            </div>
        </div>
    </div>

    <div class="table-container">
        <div style="width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch;">
        <table class="laporan-table">
            <thead>
                <tr>
                    <th>Chart of Accounts</th>
                    <th>Saldo</th>
                </tr>
            </thead>
            <tbody class="screen-only-table-body">
                @foreach ($rows as $row)
                    <tr class="{{ match ($row['type']) {
                        'section' => 'row-section',
                        'group' => 'row-group',
                        'subtotal' => 'row-subtotal',
                        'total' => 'row-total',
                        'final' => 'row-final',
                        default => 'row-detail',
                    } }}">
                        <td style="padding-left: {{ 12 + ($row['depth'] * 18) }}px">{{ $row['label'] }}</td>
                        <td>
                            @if ($row['amount'] !== null)
                                @if (isset($row['account_id']))
                                    <a class="amount-link {{ $row['amount'] < 0 ? 'amount-negative' : '' }}"
                                       href="{{ route('buku-kas.index', [
                                           'coa_id' => $row['account_id'],
                                           'start_date' => $tanggalMulai,
                                           'end_date' => $tanggalAkhir,
                                       ]) }}"
                                       title="Lihat buku besar akun {{ $row['label'] }}">
                                        {{ $formatAccountingAmount($row['amount']) }}
                                    </a>
                                @else
                                    <span class="{{ $row['amount'] < 0 ? 'amount-negative' : '' }}">{{ $formatAccountingAmount($row['amount']) }}</span>
                                @endif
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tbody class="print-only-table-body">
                @foreach ($allRows as $row)
                    <tr class="{{ match ($row['type']) {
                        'section' => 'row-section',
                        'group' => 'row-group',
                        'subtotal' => 'row-subtotal',
                        'total' => 'row-total',
                        'final' => 'row-final',
                        default => 'row-detail',
                    } }}">
                        <td style="padding-left: {{ 12 + ($row['depth'] * 18) }}px">{{ $row['label'] }}</td>
                        <td>
                            @if ($row['amount'] !== null)
                                @if (isset($row['account_id']))
                                    <a class="amount-link {{ $row['amount'] < 0 ? 'amount-negative' : '' }}"
                                       href="{{ route('buku-kas.index', [
                                           'coa_id' => $row['account_id'],
                                           'start_date' => $tanggalMulai,
                                           'end_date' => $tanggalAkhir,
                                       ]) }}">
                                        {{ $formatAccountingAmount($row['amount']) }}
                                    </a>
                                @else
                                    <span class="{{ $row['amount'] < 0 ? 'amount-negative' : '' }}">{{ $formatAccountingAmount($row['amount']) }}</span>
                                @endif
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>
    </div>
    <p class="pagination-summary">
        Menampilkan {{ $rows->firstItem() ?? 0 }}–{{ $rows->lastItem() ?? 0 }} dari {{ $rows->total() }} baris laporan
    </p>
    @if ($rows->lastPage() > 1)
        <nav class="pagination-links" aria-label="Paginasi laporan">
            @if ($rows->onFirstPage())
                <span class="disabled" aria-disabled="true">Sebelumnya</span>
            @else
                <a href="{{ $rows->previousPageUrl() }}" rel="prev">Sebelumnya</a>
            @endif
            @foreach ($rows->getUrlRange(1, $rows->lastPage()) as $page => $url)
                @if ($page === $rows->currentPage())
                    <span class="active" aria-current="page">{{ $page }}</span>
                @else
                    <a href="{{ $url }}">{{ $page }}</a>
                @endif
            @endforeach
            @if ($rows->hasMorePages())
                <a href="{{ $rows->nextPageUrl() }}" rel="next">Berikutnya</a>
            @else
                <span class="disabled" aria-disabled="true">Berikutnya</span>
            @endif
        </nav>
    @endif
</div>
<script>
    (() => {
        const monthSelect = document.getElementById('bulan');
        const yearSelect = document.getElementById('tahun');
        const startDate = document.getElementById('tanggal_mulai');
        const endDate = document.getElementById('tanggal_akhir');

        const updateDateRange = () => {
            const year = Number(yearSelect.value);
            const month = Number(monthSelect.value);
            const monthStart = `${year}-${String(month).padStart(2, '0')}-01`;
            const monthEnd = new Date(year, month, 0).getDate();
            const monthLast = `${year}-${String(month).padStart(2, '0')}-${String(monthEnd).padStart(2, '0')}`;

            startDate.min = monthStart;
            startDate.max = monthLast;
            endDate.min = monthStart;
            endDate.max = monthLast;
            startDate.value = monthStart;
            endDate.value = monthLast;
        };

        monthSelect.addEventListener('change', updateDateRange);
        yearSelect.addEventListener('change', updateDateRange);
    })();
</script>
@endsection
