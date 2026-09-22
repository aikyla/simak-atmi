@extends('layouts.app')

@section('title', 'Laporan RAB - SIMAK ATMI')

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

    /* FILTER BAR (DROPDOWN PERIODE & FILTER COA) */
    .filter-bar {
        display: flex;
        gap: 16px;
        margin-bottom: 24px;
        align-items: center;
        flex-wrap: wrap;
    }

    .periode-select {
        background-color: #074768;
        color: #FFFFFF;
        border: none;
        padding: 10px 16px;
        border-radius: 10px;
        font-size: 13.5px;
        font-weight: 700;
        outline: none;
        cursor: pointer;
        width: 220px;
        appearance: none;
        background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='white'%3e%3cpath d='M7 10l5 5 5-5z'/%3e%3c/svg%3e");
        background-repeat: no-repeat;
        background-position: right 12px center;
        background-size: 20px;
    }

    .btn-filter-coa {
        background-color: #074768;
        color: #FFFFFF;
        border: none;
        padding: 10px 20px;
        border-radius: 10px;
        font-size: 13.5px;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 10px;
    }

    /* TABEL LAPORAN RAB */
    .table-container {
        width: 100%;
        overflow-x: auto;
    }

    .rab-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }

    .rab-table th {
        border: 1.5px solid #000000;
        padding: 10px;
        text-align: center;
        font-weight: 700;
        color: #000000;
        background-color: #FFFFFF;
    }

    .rab-table td {
        border: 1.5px solid #000000;
        padding: 8px 10px;
        color: #1F2937;
    }

    /* KATEGORI HEADER & TOTAL ROWS */
    .category-header-row {
        background-color: #F9FAFB;
        font-weight: 800;
        color: #000000;
    }

    .total-row {
        font-weight: 800;
        background-color: #FFFFFF;
    }

    .saldo-akhir-row {
        font-weight: 800;
        background-color: #EFEFEF;
    }
</style>

<!-- HEADER PAGE & TOMBOL CETAK -->
<div class="header-section">
    <h1 class="page-title">Laporan RAB</h1>
    <div class="btn-action-row">
        <button class="btn-cetak-pdf">
            <i class="fa-solid fa-file-pdf"></i> Cetak PDF
        </button>
        <button class="btn-ekspor-excel">
            <i class="fa-solid fa-file-excel"></i> Ekspor Excel
        </button>
    </div>
</div>

<!-- CARD CONTAINER UTAMA -->
<div class="laporan-card">
    <!-- FILTER PERIODE & FILTER COA -->
    <div class="filter-bar">
        <select class="periode-select">
            <option value="2026-08" selected>Agustus 2026</option>
            <option value="2026-09">September 2026</option>
            <option value="2026-10">Oktober 2026</option>
        </select>

        <button class="btn-filter-coa">
            Filter COA <i class="fa-solid fa-filter" style="font-size: 12px;"></i>
        </button>
    </div>

    <!-- TABEL LAPORAN RAB (PLANING VS REAL) -->
    <div class="table-container">
        <table class="rab-table">
            <thead>
                <tr>
                    <th rowspan="2" style="min-width: 260px; text-align: center; vertical-align: middle;">COA</th>
                    <th colspan="2">Minggu 1</th>
                    <th colspan="2">Minggu 2</th>
                    <th colspan="2">Minggu 3</th>
                    <th colspan="2">Minggu 4</th>
                </tr>
                <tr>
                    <th style="width: 110px;">Planing</th>
                    <th style="width: 110px;">Real</th>
                    <th style="width: 110px;">Planing</th>
                    <th style="width: 110px;">Real</th>
                    <th style="width: 110px;">Planing</th>
                    <th style="width: 110px;">Real</th>
                    <th style="width: 110px;">Planing</th>
                    <th style="width: 110px;">Real</th>
                </tr>
            </thead>
            <tbody>
                <!-- PENERIMAAN UANG TUNAI -->
                <tr class="category-header-row">
                    <td colspan="9">Penerimaan Uang Tunai (Cash-In)</td>
                </tr>
                <tr>
                    <td style="padding-left: 24px;">Tuition Mahasiswa</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>
                <tr>
                    <td style="padding-left: 24px;">DPP Cama 2026/2027</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>
                <tr>
                    <td style="padding-left: 24px;">Bunga Bank</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>

                <!-- REKAP TOTAL PENERIMAAN -->
                <tr class="total-row">
                    <td>TOTAL PENERIMAAN UANG TUNAI</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>

                <!-- PENGELUARAN UANG TUNAI (CASH-OUT) -->
                <tr class="category-header-row">
                    <td colspan="9">Pengeluaran Uang Tunai (Cash-Out)</td>
                </tr>
                <tr>
                    <td style="padding-left: 24px;">Pembayaran Hutang Dagang</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>
                <tr>
                    <td style="padding-left: 24px;">Biaya Lain-Lain</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>

                <!-- REKAP TOTAL PENGELUARAN -->
                <tr class="total-row">
                    <td>TOTAL PENGELUARAN UANG TUNAI</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>

                <!-- SALDO AKHIR -->
                <tr class="saldo-akhir-row">
                    <td>SALDO AKHIR</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                    <td style="text-align: right;">Rp0</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
@endsection