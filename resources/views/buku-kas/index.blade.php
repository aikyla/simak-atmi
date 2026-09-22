@extends('layouts.app')

@section('title', 'Buku Kas & Bank - SIMAK ATMI')

@section('content')
<style>
    /* PAGE HEADER */
    .header-section {
        margin-bottom: 20px;
    }

    .page-title {
        font-size: 32px;
        font-weight: 800;
        color: #000000;
        margin-bottom: 16px;
    }

    /* 🟢 TAB PILIHAN KAS & BANK (BORDER TIPIS + DROP SHADOW) */
    .sumber-dana-grid {
        display: flex;
        gap: 12px;
        margin-bottom: 24px;
        flex-wrap: wrap;
    }

    .btn-sumber-dana {
        background: #FFFFFF;
        border: 1px solid #D1D5DB;
        border-radius: 12px;
        padding: 10px 24px;
        font-size: 13.5px;
        font-weight: 700;
        color: #374151;
        cursor: pointer;
        box-shadow: 2px 4px 8px rgba(0, 0, 0, 0.08);
        transition: all 0.2s ease;
        flex: 1;
        min-width: 120px;
        text-align: center;
    }

    .btn-sumber-dana:hover {
        border-color: #074768;
    }

    /* STATUS AKTIF (#074768) */
    .btn-sumber-dana.active {
        background-color: #074768;
        color: #FFFFFF;
        border-color: #074768;
        box-shadow: 2px 4px 10px rgba(7, 71, 104, 0.3);
    }

    /* CARD CONTAINER UTAMA */
    .buku-card {
        background: #FFFFFF;
        border: 1px solid #D1D5DB;
        border-radius: 16px;
        padding: 28px;
        box-shadow: 2px 4px 10px 2px rgba(0, 0, 0, 0.12);
    }

    /* ROW TOMBOL CETAK & EKSPOR */
    .action-export-row {
        display: flex;
        justify-content: flex-end;
        gap: 12px;
        margin-bottom: 20px;
    }

    /* TOMBOL CETAK PDF (#A32121) */
    .btn-cetak-pdf {
        background-color: #A32121;
        color: #FFFFFF;
        border: none;
        padding: 10px 20px;
        border-radius: 10px;
        font-size: 13.5px;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: opacity 0.2s;
    }

    /* TOMBOL EKSPOR EXCEL (#007B42) */
    .btn-ekspor-excel {
        background-color: #007B42;
        color: #FFFFFF;
        border: none;
        padding: 10px 20px;
        border-radius: 10px;
        font-size: 13.5px;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: opacity 0.2s;
    }

    .btn-cetak-pdf:hover, .btn-ekspor-excel:hover { opacity: 0.9; }

    /* FILTER BAR (PERIODE & SEARCH) */
    .filter-bar {
        display: flex;
        gap: 16px;
        margin-bottom: 24px;
        align-items: center;
        flex-wrap: wrap;
    }

    .periode-select {
        background-color: #09354C;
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

    .search-box {
        position: relative;
        flex: 1;
        max-width: 320px;
    }

    .search-box i {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        color: #9CA3AF;
        font-size: 14px;
    }

    .search-input {
        width: 100%;
        padding: 10px 14px 10px 38px;
        background-color: #EFEFEF;
        border: 1px solid #E5E7EB;
        border-radius: 10px;
        font-size: 13px;
        color: #1F2937;
        outline: none;
    }

    /* INFORMASI REKENING */
    .info-rekening-box {
        margin-bottom: 24px;
    }

    .info-rekening-title {
        font-size: 15px;
        font-weight: 800;
        color: #000000;
        margin-bottom: 10px;
        text-transform: uppercase;
    }

    .info-table {
        font-size: 13.5px;
        color: #1F2937;
        border-collapse: collapse;
    }

    .info-table td {
        padding: 3px 0;
    }

    .info-table td.label {
        width: 150px;
        font-weight: 600;
    }

    /* TABEL BUKU KAS & BANK */
    .table-container {
        width: 100%;
        overflow-x: auto;
        margin-bottom: 20px;
    }

    .buku-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13.5px;
    }

    .buku-table th {
        border: 1.5px solid #000000;
        padding: 12px 10px;
        text-align: center;
        font-weight: 700;
        color: #000000;
        background-color: #FFFFFF;
    }

    .buku-table td {
        border: 1.5px solid #000000;
        padding: 10px 12px;
        color: #1F2937;
    }

    /* PAGINASI NAVIGASI */
    .pagination-container {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding-top: 10px;
        font-size: 13px;
        color: #4B5563;
    }

    .pagination-controls {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .btn-page {
        background-color: #E5E7EB;
        border: none;
        width: 32px;
        height: 32px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        color: #374151;
        font-size: 12px;
    }
    .btn-page:hover { background-color: #D1D5DB; }

    .page-number {
        font-weight: 700;
        padding: 0 8px;
        color: #000000;
    }
</style>

<!-- HEADER PAGE -->
<div class="header-section">
    <h1 class="page-title">Buku Kas & Bank</h1>

    <!-- 🟢 OPSI BUKU KAS & 5 BUKU BANK -->
    <div class="sumber-dana-grid">
        <button class="btn-sumber-dana active" onclick="switchSumberDana(this, 'Buku Kas')">Buku Kas</button>
        <button class="btn-sumber-dana" onclick="switchSumberDana(this, 'Bank BCA Yayasan')">Bank 1</button>
        <button class="btn-sumber-dana" onclick="switchSumberDana(this, 'Bank BCA Yayasan 2')">Bank 2</button>
        <button class="btn-sumber-dana" onclick="switchSumberDana(this, 'Bank BCA Rawamangun')">Bank 3</button>
        <button class="btn-sumber-dana" onclick="switchSumberDana(this, 'Bank Mandiri ATMI')">Bank 4</button>
        <button class="btn-sumber-dana" onclick="switchSumberDana(this, 'Bank BNI ATMI')">Bank 5</button>
    </div>
</div>

    <!-- TOMBOL CETAK PDF & EKSPOR EXCEL -->
    <div class="action-export-row">
        <button class="btn-cetak-pdf"><i class="fa-solid fa-file-pdf"></i> Cetak PDF</button>
        <button class="btn-ekspor-excel"><i class="fa-solid fa-file-excel"></i> Ekspor Excel</button>
    </div>

<!-- CARD CONTAINING DATA BUKU KAS / BANK -->
<div class="buku-card">
    <!-- FILTER BAR -->
    <div class="filter-bar">
        <select class="periode-select">
            <option value="2026-09" selected>September 2026</option>
            <option value="2026-08">Agustus 2026</option>
            <option value="2026-07">Juli 2026</option>
        </select>

        <div class="search-box">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" class="search-input" placeholder="Cari deskripsi/no. ref">
        </div>
    </div>

    <!-- INFORMASI REKENING -->
    <div class="info-rekening-box">
        <h3 class="info-rekening-title">INFORMASI REKENING</h3>
        <table class="info-table">
            <tr>
                <td class="label">Rekening</td>
                <td style="width: 15px;">:</td>
                <td id="infoRekeningNama" style="font-weight: 700;">Buku Kas Utama</td>
            </tr>
            <tr>
                <td class="label">Saldo Awal</td>
                <td>:</td>
                <td>Rp 50.000.000</td>
            </tr>
            <tr>
                <td class="label">Total Uang Masuk</td>
                <td>:</td>
                <td style="color: #059669; font-weight: 600;">Rp 120.000.000</td>
            </tr>
            <tr>
                <td class="label">Total Uang Keluar</td>
                <td>:</td>
                <td style="color: #DC2626; font-weight: 600;">Rp 45.000.000</td>
            </tr>
            <tr>
                <td class="label">Saldo saat ini</td>
                <td>:</td>
                <td style="font-weight: 800; font-size: 15px; color: #000000;">Rp 125.000.000</td>
            </tr>
        </table>
    </div>

    <!-- TABEL DATA BUKU KAS & BANK -->
    <div class="table-container">
        <table class="buku-table">
            <thead>
                <tr>
                    <th style="width: 150px;">Tanggal</th>
                    <th style="width: 120px;">Kode COA</th>
                    <th>Deskripsi Transaksi</th>
                    <th style="width: 140px;">Debit</th>
                    <th style="width: 140px;">Kredit</th>
                    <th style="width: 150px;">Saldo</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td style="text-align: center;">01 September 2026</td>
                    <td style="text-align: center; font-weight: 600;">4.101.100</td>
                    <td>Pembayaran SPP Mahasiswa TA 2026/2027</td>
                    <td style="text-align: right;">Rp 25.000.000</td>
                    <td style="text-align: center;">-</td>
                    <td style="text-align: right; font-weight: 700;">Rp 75.000.000</td>
                </tr>
                <tr>
                    <td style="text-align: center;">05 September 2026</td>
                    <td style="text-align: center; font-weight: 600;">5.100.110</td>
                    <td>Pembayaran Hutang Dagang ATMI Cikarang</td>
                    <td style="text-align: center;">-</td>
                    <td style="text-align: right;">Rp 15.000.000</td>
                    <td style="text-align: right; font-weight: 700;">Rp 60.000.000</td>
                </tr>
                <tr>
                    <td style="text-align: center;">12 September 2026</td>
                    <td style="text-align: center; font-weight: 600;">4.200.100</td>
                    <td>Penerimaan Invoice Training Center</td>
                    <td style="text-align: right;">Rp 95.000.000</td>
                    <td style="text-align: center;">-</td>
                    <td style="text-align: right; font-weight: 700;">Rp 155.000.000</td>
                </tr>
                <tr>
                    <td style="text-align: center;">18 September 2026</td>
                    <td style="text-align: center; font-weight: 600;">5.200.150</td>
                    <td>Pembayaran Gaji Karyawan Bulan September</td>
                    <td style="text-align: center;">-</td>
                    <td style="text-align: right;">Rp 30.000.000</td>
                    <td style="text-align: right; font-weight: 700;">Rp 125.000.000</td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- PAGINASI TABLE -->
    <div class="pagination-container">
        <div>Menampilkan 1 - 4 dari 4 halaman</div>
        <div class="pagination-controls">
            <button class="btn-page"><i class="fa-solid fa-chevron-left"></i></button>
            <span class="page-number">1</span>
            <button class="btn-page"><i class="fa-solid fa-chevron-right"></i></button>
        </div>
    </div>
</div>

<script>
    function switchSumberDana(element, name) {
        // Remove class active dari semua button
        document.querySelectorAll('.btn-sumber-dana').forEach(btn => btn.classList.remove('active'));
        
        // Tambahkan active ke button yang diklik
        element.classList.add('active');

        // Update nama rekening pada informasi
        document.getElementById('infoRekeningNama').innerText = name;
    }
</script>
@endsection