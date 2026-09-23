@extends('layouts.app')

@section('title', 'Laporan Neraca - SIMAK ATMI')

@section('content')
<style>
    /* PAGE HEADER CONTAINER */
    .header-section {
        margin-bottom: 24px;
    }

    .page-title {
        font-size: 32px;
        font-weight: 800;
        color: #000000;
        margin-bottom: 12px;
    }

    /* CONTAINER TOMBOL CETAK & EKSPOR */
    .btn-action-row {
        display: flex;
        justify-content: flex-end;
        gap: 12px;
        align-items: center;
    }

    .btn-cetak-pdf {
        background-color: #A32121;
        color: #FFFFFF;
        border: none;
        padding: 10px 20px;
        border-radius: 10px;
        font-size: 14px;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: opacity 0.2s;
    }

    .btn-ekspor-excel {
        background-color: #007B42;
        color: #FFFFFF;
        border: none;
        padding: 10px 20px;
        border-radius: 10px;
        font-size: 14px;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: opacity 0.2s;
    }

    .btn-cetak-pdf:hover, .btn-ekspor-excel:hover { opacity: 0.9; }

    /* CARD CONTAINER UTAMA */
    .laporan-card {
        background: #FFFFFF;
        border: 1px solid #D1D5DB;
        border-radius: 16px;
        padding: 28px;
        box-shadow: 2px 4px 10px 2px rgba(0, 0, 0, 0.12);
    }

    /* DROPDOWN PERIODE */
    .periode-select-wrapper {
        margin-bottom: 20px;
        width: 220px;
    }

    .periode-select {
        width: 100%;
        background-color: #074768;
        color: #FFFFFF;
        border: none;
        padding: 10px 16px;
        border-radius: 10px;
        font-size: 13.5px;
        font-weight: 700;
        outline: none;
        cursor: pointer;
        appearance: none;
        background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='white'%3e%3cpath d='M7 10l5 5 5-5z'/%3e%3c/svg%3e");
        background-repeat: no-repeat;
        background-position: right 12px center;
        background-size: 20px;
    }

    /* 4 METRIKS GRID */
    .metrics-grid-4 {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 16px;
        margin-bottom: 28px;
    }

    .metric-item-card {
        border-radius: 14px;
        padding: 18px 14px;
        border: 1px solid #E5E7EB;
        box-shadow: 2px 4px 8px rgba(0, 0, 0, 0.05);
        text-align: center;
        transition: transform 0.2s ease;
    }

    .metric-item-card:hover {
        transform: translateY(-2px);
    }

    .metric-card-green { background-color: #ECFDF5; }
    .metric-card-red   { background-color: #FEF2F2; }
    .metric-card-blue  { background-color: #EFF6FF; }
    .metric-card-amber { background-color: #FFFBEB; }

    .metric-label {
        font-size: 11px;
        font-weight: 600;
        margin-bottom: 8px;
        display: block;
    }

    .metric-label-green { color: #065F46; }
    .metric-label-red   { color: #991B1B; }
    .metric-label-blue  { color: #1E40AF; }
    .metric-label-amber { color: #92400E; }

    .metric-val {
        font-size: 24px;
        font-weight: 800;
        letter-spacing: -0.5px;
    }

    .text-val-green { color: #047857; }
    .text-val-red   { color: #B91C1C; }
    .text-val-blue  { color: #1D4ED8; }
    .text-val-amber { color: #B45309; }


    /* BADGE BALANCE CHECK */
    .balance-badge {
        color: #059669;
        font-size: 20px;
        font-weight: 800;
        letter-spacing: 0.5px;
    }

    /* TABEL LAPORAN NERACA */
    .table-container {
        width: 100%;
        overflow-x: auto;
    }

    .laporan-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13.5px;
    }

    .laporan-table th {
        border: 1.5px solid #000000;
        padding: 12px 14px;
        text-align: center;
        font-weight: 700;
        color: #000000;
        background-color: #FFFFFF;
    }

    .laporan-table td {
        border: 1.5px solid #000000;
        padding: 8px 14px;
        color: #1F2937;
    }

    /* STYLING HIERARKI BARIS */
    .row-header-1 {
        font-weight: 800;
        background-color: #F9FAFB;
        text-transform: uppercase;
    }

    .row-header-2 {
        font-weight: 700;
        padding-left: 24px !important;
    }

    .row-header-3 {
        font-weight: 700;
        padding-left: 38px !important;
    }

    .row-header-4 {
        font-weight: 600;
        padding-left: 52px !important;
    }

    .row-detail {
        padding-left: 66px !important;
    }

    .row-total-sub {
        font-weight: 800;
        background-color: #FFFFFF;
    }

    .row-total-main {
        font-weight: 800;
        background-color: #EFEFEF;
        font-size: 14px;
    }
</style>

<!-- HEADER PAGE & TOMBOL CETAK -->
<div class="header-section">
    <h1 class="page-title">Laporan Neraca</h1>
    <div class="btn-action-row">
        <button class="btn-cetak-pdf">
            <i class="fa-solid fa-file-pdf"></i> Cetak PDF
        </button>
        <button class="btn-ekspor-excel">
            <i class="fa-solid fa-file-excel"></i> Eksport Excel
        </button>
    </div>
</div>

<!-- CARD CONTAINER UTAMA -->
<div class="laporan-card">
    <!-- DROPDOWN PERIODE -->
    <div class="periode-select-wrapper">
        <select class="periode-select">
            <option value="2026-08-31" selected>31 Agustus 2026</option>
            <option value="2026-09-30">30 September 2026</option>
            <option value="2026-10-31">1 Oktober 2026</option>
        </select>
    </div>

    <!-- 4 METRIKS CARDS -->
    <div class="metrics-grid-4">
        <div class="metric-item-card metric-card-green">
            <span class="metric-label metric-label-green">Total Aset</span>
            <div class="metric-val text-val-green">Rp99 M</div>
        </div>
        <div class="metric-item-card metric-card-red">
            <span class="metric-label metric-label-red">Total Liabilities</span>
            <div class="metric-val text-val-red">Rp99 M</div>
        </div>
        <div class="metric-item-card metric-card-blue">
            <span class="metric-label metric-label-blue">Total Equities</span>
            <div class="metric-val text-val-blue">Rp99 M</div>
        </div>
        <div class="metric-item-card metric-card-amber">
            <span class="metric-label metric-label-amber">Balance Check</span>
            <div class="metric-val text-val-amber">BALANCED</div>
        </div>
    </div>

    <!-- TABEL LAPORAN NERACA -->
    <div class="table-container">
        <table class="laporan-table">
            <thead>
                <tr>
                    <th>Chart of Accounts</th>
                    <th style="width: 220px;">Saldo</th>
                </tr>
            </thead>
            <tbody>
                <!-- ASET  -->
                <tr class="row-header-1">
                    <td>ASET (ASSETS)</td>
                    <td></td>
                </tr>

                <!-- ASET LANCAR -->
                <tr class="row-header-2">
                    <td>ASET LANCAR (CURRENT ASSETS)</td>
                    <td></td>
                </tr>
                <tr class="row-header-3">
                    <td>Kas dan Bank (Cash and Bank)</td>
                    <td></td>
                </tr>
                <tr class="row-header-4">
                    <td>KAS</td>
                    <td></td>
                </tr>
                <tr class="row-header-4" style="padding-left: 60px !important;">
                    <td>KAS YKA</td>
                    <td></td>
                </tr>
                <tr class="row-detail">
                    <td>Kas Besar YKA</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>
                <tr class="row-detail">
                    <td>Advance Kas Besar YKA</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>
                <tr class="row-detail">
                    <td>Bank Intransit YKA</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>

                <tr class="row-header-4">
                    <td>BANK</td>
                    <td></td>
                </tr>
                <tr class="row-detail">
                    <td>BCA Yayasan (8730357878)</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>
                <tr class="row-detail">
                    <td>BCA Yayasan 2 (0947547333)</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>
                <tr class="row-detail">
                    <td>BCA Rawamangun (0946535111)</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>

                <tr class="row-total-sub">
                    <td style="padding-left: 38px;">Total Kas dan Bank</td>
                    <td style="text-align: right; font-weight: 800;">Rp0</td>
                </tr>

                <!-- PIUTANG & PERSEDIAAN -->
                <tr class="row-header-3">
                    <td>Piutang Usaha (Account Receivable)</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>
                <tr class="row-header-3">
                    <td>Persediaan (Inventory)</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>
                <tr class="row-header-3">
                    <td>Aset Lancar Lainnya (Other Current Assets)</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>

                <tr class="row-total-main">
                    <td>TOTAL ASET LANCAR (Total Current Assets)</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>

                <!-- ASET TETAP -->
                <tr class="row-header-2">
                    <td>ASET TETAP (FIXED ASSETS)</td>
                    <td></td>
                </tr>
                <tr class="row-detail">
                    <td>Nilai Perolehan Aktiva Tetap</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>
                <tr class="row-detail">
                    <td>Akumulasi Penyusutan Aktiva Tetap</td>
                    <td style="text-align: right;">(Rp0)</td>
                </tr>
                <tr class="row-total-main">
                    <td>TOTAL ASET TETAP (Total Fixed Assets)</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>

                <tr class="row-total-main" style="background-color: #FBAA19; color: #FFFFFF;">
                    <td>TOTAL ASET (TOTAL ASSETS)</td>
                    <td style="text-align: right; font-weight: 800;">Rp0</td>
                </tr>

                <!-- LIABILITAS DAN EKUITAS -->
                <tr class="row-header-1">
                    <td>LIABILITAS DAN EKUITAS (LIABILITIES & EQUITIES)</td>
                    <td></td>
                </tr>

                <!-- LIABILITAS -->
                <tr class="row-header-2">
                    <td>LIABILITAS (LIABILITIES)</td>
                    <td></td>
                </tr>
                <tr class="row-header-3">
                    <td>Kewajiban Jangka Pendek (Current Liabilities)</td>
                    <td></td>
                </tr>
                <tr class="row-detail">
                    <td>Hutang Usaha (Account Payables)</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>
                <tr class="row-detail">
                    <td>Hutang Biaya & Pajak</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>
                <tr class="row-header-3">
                    <td>Kewajiban Jangka Panjang (Long Term Liabilities)</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>
                <tr class="row-total-main">
                    <td>TOTAL LIABILITAS (TOTAL LIABILITIES)</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>

                <!-- EKUITAS -->
                <tr class="row-header-2">
                    <td>EKUITAS (EQUITIES)</td>
                    <td></td>
                </tr>
                <tr class="row-detail">
                    <td>Aset Bersih Tidak Terikat</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>
                <tr class="row-detail">
                    <td>Aset Bersih Terikat Temporer</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>
                <tr class="row-detail">
                    <td>Laba / (Rugi) Periode Berjalan</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>
                <tr class="row-total-main">
                    <td>TOTAL EKUITAS (TOTAL EQUITIES)</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>

                <tr class="row-total-main" style="background-color: #FBAA19; color: #FFFFFF;">
                    <td>TOTAL LIABILITAS DAN EKUITAS</td>
                    <td style="text-align: right; font-weight: 800;">Rp0</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
@endsection