@extends('layouts.app')

@section('title', 'Laporan Laba Rugi - SIMAK ATMI')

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

    /* TABEL LAPORAN LABA RUGI */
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

    /* HIGHLIGHT ROW STYLES */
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
        font-weight: 600;
        padding-left: 40px !important;
    }

    .row-detail {
        padding-left: 56px !important;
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
    <h1 class="page-title">Laporan Laba Rugi</h1>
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
            <option value="2026-09" selected>September 2026</option>
            <option value="2026-08">Agustus 2026</option>
            <option value="2026-07">Juli 2026</option>
        </select>
    </div>

    <!-- 4 METRIKS CARDS -->
    <div class="metrics-grid-4">
        <!-- Total Pendapatan -->
        <div class="metric-item-card metric-card-green">
            <span class="metric-label metric-label-green">Total Pendapatan</span>
            <div class="metric-val text-val-green">Rp99 M</div>
        </div>

        <!-- Total Beban Operasi -->
        <div class="metric-item-card metric-card-red">
            <span class="metric-label metric-label-red">Total Beban Operasi</span>
            <div class="metric-val text-val-red">Rp99 M</div>
        </div>

        <!-- Net Pendapatan/Beban Lain-Lain -->
        <div class="metric-item-card metric-card-blue">
            <span class="metric-label metric-label-blue">Net Pendapatan/Beban Lain-Lain</span>
            <div class="metric-val text-val-blue">Rp99 M</div>
        </div>

        <!-- Laba Bersih -->
        <div class="metric-item-card metric-card-amber">
            <span class="metric-label metric-label-amber">Laba Bersih (Setelah Pajak)</span>
            <div class="metric-val text-val-amber">Rp99 M</div>
        </div>
    </div>

    <!-- TABEL LAPORAN LABA RUGI -->
    <div class="table-container">
        <table class="laporan-table">
            <thead>
                <tr>
                    <th>Chart of Accounts</th>
                    <th style="width: 200px;">Nominal</th>
                </tr>
            </thead>
            <tbody>
                <!-- OPERATING REVENUE -->
                <tr class="row-header-1">
                    <td>PENDAPATAN OPERASIONAL (OPERATING REVENUE)</td>
                    <td></td>
                </tr>
                <tr class="row-header-2">
                    <td>PENDAPATAN RUTIN</td>
                    <td></td>
                </tr>
                <tr class="row-detail">
                    <td>Sumbangan Alumni</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>
                <tr class="row-detail">
                    <td>Sumbangan Kegiatan</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>
                <tr class="row-header-2">
                    <td>PENDAPATAN PENDIDIKAN</td>
                    <td></td>
                </tr>
                <tr class="row-header-3">
                    <td>PENDAPATAN RUTIN PENDIDIKAN</td>
                    <td></td>
                </tr>
                <tr class="row-detail">
                    <td>Uang Pangkal</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>
                <tr class="row-detail">
                    <td>Uang Kuliah</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>
                <tr class="row-total-sub">
                    <td style="font-weight: 800;">TOTAL PENDAPATAN OPERASIONAL</td>
                    <td style="text-align: right; font-weight: 800;">Rp0</td>
                </tr>

                <!-- COST OF GOODS SOLD -->
                <tr class="row-header-1">
                    <td>HARGA POKOK PENJUALAN / PENDIDIKAN (COST OF GOODS SOLD)</td>
                    <td></td>
                </tr>
                <tr class="row-detail">
                    <td>Biaya Laboratorium & Praktek</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>
                <tr class="row-detail">
                    <td>Biaya Tenaga Kerja Pendidikan</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>
                <tr class="row-total-sub">
                    <td style="font-weight: 800;">TOTAL HARGA POKOK</td>
                    <td style="text-align: right; font-weight: 800;">Rp0</td>
                </tr>

                <!-- GROSS PROFIT -->
                <tr class="row-total-main">
                    <td>LABA / (RUGI) KOTOR (GROSS PROFIT)</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>

                <!-- OPERATING EXPENSES -->
                <tr class="row-header-1">
                    <td>BEBAN OPERASIONAL (OPERATING EXPENSES)</td>
                    <td></td>
                </tr>
                <tr class="row-header-2">
                    <td>BIAYA KANTOR YKA & YAYASAN</td>
                    <td></td>
                </tr>
                <tr class="row-detail">
                    <td>Biaya Operasional Kantor YKA</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>
                <tr class="row-header-2">
                    <td>BIAYA ADMINISTRASI & UMUM</td>
                    <td></td>
                </tr>
                <tr class="row-detail">
                    <td>Biaya Gaji Kantor Tetap</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>
                <tr class="row-detail">
                    <td>Biaya Utilities (Listrik, Air, Internet)</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>
                <tr class="row-total-sub">
                    <td style="font-weight: 800;">TOTAL BEBAN OPERASIONAL</td>
                    <td style="text-align: right; font-weight: 800;">Rp0</td>
                </tr>

                <!-- LABA USAHA/OPERASIONAL -->
                <tr class="row-total-main">
                    <td>LABA / (RUGI) OPERASIONAL (INCOME FROM OPERATION)</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>

                <!-- OTHER INCOME & EXPENSES -->
                <tr class="row-header-1">
                    <td>PENDAPATAN NON OPERASIONAL (Other Income)</td>
                    <td></td>
                </tr>
                <tr class="row-detail">
                    <td>Pendapatan Penjualan Aktiva</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>
                <tr class="row-detail">
                    <td>Sumbangan Pihak Ketiga</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>
                <tr class="row-total-sub">
                    <td style="font-weight: 800;">TOTAL PENDAPATAN NON OPERASIONAL</td>
                    <td style="text-align: right; font-weight: 800;">Rp0</td>
                </tr>

                <tr class="row-header-1">
                    <td>BEBAN NON OPERASIONAL (Other Expenses)</td>
                    <td></td>
                </tr>
                <tr class="row-detail">
                    <td>Biaya Bunga Pinjaman</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>
                <tr class="row-detail">
                    <td>Biaya Administrasi Bank</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>
                <tr class="row-total-sub">
                    <td style="font-weight: 800;">TOTAL BEBAN NON OPERASIONAL</td>
                    <td style="text-align: right; font-weight: 800;">Rp0</td>
                </tr>

                <!-- REKAP AKHIR -->
                <tr class="row-total-main">
                    <td>TOTAL PENDAPATAN & BEBAN NON OPERASIONAL (NET)</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>
                <tr class="row-total-main">
                    <td>LABA / (RUGI) BERSIH SEBELUM PAJAK (EBT)</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>
                <tr class="row-detail">
                    <td style="font-weight: 700;">Pajak Penghasilan (PPh)</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>
                <tr class="row-total-main" style="background-color: #FBAA19; color: #FFFFFF;">
                    <td>LABA / (RUGI) BERSIH SETELAH PAJAK</td>
                    <td style="text-align: right; font-weight: 800;">Rp0</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
@endsection