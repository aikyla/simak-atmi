@extends('layouts.app')

@section('title', 'Laporan RAB - SIMAK ATMI')

@section('content')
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
    .rab-table { width: 100%; min-width: 1040px; border-collapse: collapse; font-size: 13px; }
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
        .header-section { margin: 0 0 12px !important; }
        .page-title { font-size: 20px !important; margin: 0 !important; }
        .laporan-card { border: 0 !important; border-radius: 0 !important; padding: 0 !important; box-shadow: none !important; }
        .table-container { overflow: visible !important; }
        .rab-table { min-width: 0 !important; font-size: 9px !important; }
        .rab-table th, .rab-table td { padding: 4px 5px !important; }
        .amount-link { color: #1F2937 !important; text-decoration: none !important; }
        .saldo-akhir-row .amount-link { color: #166534 !important; }
        .saldo-akhir-row .amount-negative { color: #DC2626 !important; font-weight: 800 !important; }
        .table-note { font-size: 8px !important; }
    }
</style>

<div class="header-section">
    <h1 class="page-title">Laporan RAB</h1>
    <div class="btn-action-row">
        <button type="button" class="btn-action btn-cetak-pdf" onclick="window.print()">
            <i class="fa-solid fa-file-pdf"></i> Cetak PDF
        </button>
        <a class="btn-action btn-ekspor-excel" href="{{ route('laporan.rab.export', ['tahun' => $tahun, 'bulan' => $bulan]) }}">
            <i class="fa-solid fa-file-excel"></i> Ekspor Excel
        </a>
    </div>
</div>

<div class="laporan-card">
    <form class="filter-bar" action="{{ route('laporan.rab') }}" method="GET">
        <label class="filter-field">
            <span class="filter-label">Bulan</span>
            <select class="periode-select" name="bulan">
                @foreach([
                    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                ] as $monthNumber => $label)
                    <option value="{{ $monthNumber }}" @selected($bulan === $monthNumber)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="filter-field">
            <span class="filter-label">Tahun</span>
            <select class="periode-select" name="tahun">
                @foreach($years as $year)
                    <option value="{{ $year }}" @selected($tahun === $year)>{{ $year }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="btn-filter"><i class="fa-solid fa-filter"></i> Tampilkan</button>
    </form>

    <p class="report-period"><strong>Periode laporan:</strong> {{ $monthName }} {{ $tahun }}</p>

    <div class="table-container">
        <div style="width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch;">
        <table class="rab-table">
            <thead>
                <tr>
                    <th rowspan="2" style="min-width: 260px; vertical-align: middle;">COA / Pos Anggaran</th>
                    @for($week = 1; $week <= 4; $week++)
                        <th colspan="2">Minggu {{ $week }} ({{ $weekRanges[$week - 1][0] }}-{{ $weekRanges[$week - 1][1] }})</th>
                    @endfor
                    <th rowspan="2" style="vertical-align: middle;">Total Pagu</th>
                    <th rowspan="2" style="vertical-align: middle;">Total Realisasi</th>
                    <th rowspan="2" style="vertical-align: middle;">Sisa Anggaran</th>
                    <th rowspan="2" style="vertical-align: middle;">Persentase Realisasi</th>
                </tr>
                <tr>
                    @for($week = 1; $week <= 4; $week++)
                        <th style="width: 120px;">Rencana</th>
                        <th style="width: 120px;">Realisasi</th>
                    @endfor
                </tr>
            </thead>
            <tbody>
                @foreach([
                    'CASH_IN' => 'Penerimaan Uang Tunai (Cash-In)',
                    'CASH_OUT' => 'Pengeluaran Uang Tunai (Cash-Out)'
                ] as $category => $categoryLabel)
                    <tr class="category-header-row">
                        <td colspan="13">{{ $categoryLabel }}</td>
                    </tr>
                    @forelse($items[$category] as $item)
                        <tr>
                            <td>
                                <span class="coa-code">{{ $item['kode_akun'] }}{{ $item['nama_akun'] ? ' - '.$item['nama_akun'] : '' }}</span>
                                {{ $item['nama_deskripsi'] }}
                            </td>
                            @for($week = 0; $week < 4; $week++)
                                <td class="amount-cell">
                                    <a class="amount-link" title="Buka anggaran {{ $item['nama_deskripsi'] }} · Minggu {{ $week + 1 }}"
                                       href="{{ route('anggaran.index', ['tahun' => $tahun, 'bulan' => $bulan]) }}">
                                        Rp{{ number_format($item['plan'][$week], 0, ',', '.') }}
                                    </a>
                                </td>
                                <td class="amount-cell">
                                    <a class="amount-link" title="Lihat transaksi {{ $item['nama_deskripsi'] }} · Minggu {{ $week + 1 }}"
                                       href="{{ route('laporan.rab.detail', ['tahun' => $tahun, 'bulan' => $bulan, 'id_deskripsi' => $item['id_deskripsi'], 'minggu' => $week + 1]) }}">
                                        Rp{{ number_format($item['actual'][$week], 0, ',', '.') }}
                                    </a>
                                </td>
                            @endfor
                            <td class="amount-cell">Rp{{ number_format($item['budget_total'], 0, ',', '.') }}</td>
                            <td class="amount-cell">Rp{{ number_format($item['realization_total'], 0, ',', '.') }}</td>
                            <td class="amount-cell{{ $item['remaining_budget'] < 0 ? ' amount-negative' : '' }}">
                                @if($item['remaining_budget'] < 0)
                                    (Rp{{ number_format(abs($item['remaining_budget']), 0, ',', '.') }})
                                @else
                                    Rp{{ number_format($item['remaining_budget'], 0, ',', '.') }}
                                @endif
                            </td>
                            <td class="amount-cell">{{ number_format($item['realization_percentage'], 2, ',', '.') }}%</td>
                        </tr>
                    @empty
                        <tr><td colspan="13" class="empty-row">Belum ada pos anggaran untuk kategori ini.</td></tr>
                    @endforelse
                    <tr class="total-row">
                        <td>{{ $category === 'CASH_IN' ? 'TOTAL PENERIMAAN UANG TUNAI' : 'TOTAL PENGELUARAN UANG TUNAI' }}</td>
                        @for($week = 0; $week < 4; $week++)
                            <td class="amount-cell">
                                <a class="amount-link" href="{{ route('anggaran.index', ['tahun' => $tahun, 'bulan' => $bulan]) }}">
                                    Rp{{ number_format($totals[$category]['plan'][$week], 0, ',', '.') }}
                                </a>
                            </td>
                            <td class="amount-cell">
                                <a class="amount-link" href="{{ route('laporan.rab.detail', ['tahun' => $tahun, 'bulan' => $bulan, 'kategori' => $category, 'minggu' => $week + 1]) }}">
                                    Rp{{ number_format($totals[$category]['actual'][$week], 0, ',', '.') }}
                                </a>
                            </td>
                        @endfor
                        <td class="amount-cell">Rp{{ number_format($totals[$category]['budget_total'], 0, ',', '.') }}</td>
                        <td class="amount-cell">Rp{{ number_format($totals[$category]['realization_total'], 0, ',', '.') }}</td>
                        <td class="amount-cell{{ $totals[$category]['remaining_budget'] < 0 ? ' amount-negative' : '' }}">
                            @if($totals[$category]['remaining_budget'] < 0)
                                (Rp{{ number_format(abs($totals[$category]['remaining_budget']), 0, ',', '.') }})
                            @else
                                Rp{{ number_format($totals[$category]['remaining_budget'], 0, ',', '.') }}
                            @endif
                        </td>
                        <td class="amount-cell">{{ number_format($totals[$category]['realization_percentage'], 2, ',', '.') }}%</td>
                    </tr>
                @endforeach
                <tr class="saldo-akhir-row">
                    <td>SALDO AKHIR (KUMULATIF)</td>
                    @for($week = 0; $week < 4; $week++)
                        <td class="amount-cell">
                            <a class="amount-link{{ $endingBalance['plan'][$week] < 0 ? ' amount-negative' : '' }}" href="{{ route('anggaran.index', ['tahun' => $tahun, 'bulan' => $bulan]) }}">
                                @if($endingBalance['plan'][$week] < 0)
                                    (Rp{{ number_format(abs($endingBalance['plan'][$week]), 0, ',', '.') }})
                                @else
                                    Rp{{ number_format($endingBalance['plan'][$week], 0, ',', '.') }}
                                @endif
                            </a>
                        </td>
                        <td class="amount-cell">
                            <a class="amount-link{{ $endingBalance['actual'][$week] < 0 ? ' amount-negative' : '' }}" href="{{ route('laporan.rab.detail', ['tahun' => $tahun, 'bulan' => $bulan, 'minggu' => $week + 1]) }}">
                                @if($endingBalance['actual'][$week] < 0)
                                    (Rp{{ number_format(abs($endingBalance['actual'][$week]), 0, ',', '.') }})
                                @else
                                    Rp{{ number_format($endingBalance['actual'][$week], 0, ',', '.') }}
                                @endif
                            </a>
                        </td>
                    @endfor
                </tr>
            </tbody>
        </table>
        </div>
    </div>
    <p class="table-note">Batas minggu: tanggal 1-9, 10-16, 17-23, dan 24 sampai akhir bulan. Saldo akhir adalah saldo berjalan dari penerimaan dikurangi pengeluaran pada periode laporan.</p>
</div>
@endsection
