@extends('layouts.app')

@section('title', 'Input Anggaran - SIMAK ATMI')

@section('content')
<style>
    /* HEADER SECTION */
    .header-section {
        margin-bottom: 24px;
    }

    .page-title {
        font-size: 32px;
        font-weight: 800;
        color: #000000;
        margin-bottom: 12px;
    }

    .btn-action-row {
        display: flex;
        justify-content: flex-end;
        gap: 12px;
        align-items: center;
    }

    /* TOMBOL IMPORT EXCEL (#21A366) */
    .btn-import-excel {
        background-color: #21A366;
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
    .btn-import-excel:hover { opacity: 0.9; }

    /* CARD CONTAINER UTAMA */
    .anggaran-card {
        background: #FFFFFF;
        border: 1px solid #D1D5DB;
        border-radius: 16px;
        padding: 24px;
        box-shadow: 2px 4px 10px 2px rgba(0, 0, 0, 0.12);
    }

    /* DROPDOWN PERIODE (#09354C) */
    .periode-select-wrapper {
        margin-bottom: 20px;
        width: 240px;
    }

    .periode-select {
        width: 100%;
        background-color: #09354C;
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

    /* TABEL ANGGARAN */
    .table-container {
        width: 100%;
        overflow-x: auto;
        margin-bottom: 24px;
    }

    .anggaran-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13.5px;
    }

    .anggaran-table th {
        border: 1.5px solid #000000;
        padding: 10px;
        text-align: center;
        font-weight: 700;
        color: #000000;
        background-color: #FFFFFF;
    }

    .anggaran-table th span.sub-header {
        display: block;
        font-size: 11px;
        font-weight: 500;
        color: #4B5563;
        margin-top: 2px;
    }

    .anggaran-table td {
        border: 1.5px solid #000000;
        padding: 8px 10px;
        color: #1F2937;
    }

    /* INPUT FIELD DI DALAM TABEL */
    .input-nominal {
        width: 100%;
        padding: 6px 8px;
        border: 1px solid #D1D5DB;
        border-radius: 6px;
        font-size: 13px;
        text-align: right;
        outline: none;
        transition: border-color 0.2s;
    }
    .input-nominal:focus {
        border-color: #09354C;
        background-color: #F9FAFB;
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
        background-color: #FFFFFF;
    }

    /* TOMBOL SIMPAN (#FBAA19) */
    .btn-save-container {
        display: flex;
        justify-content: flex-end;
    }

    .btn-simpan-anggaran {
        background-color: #FBAA19;
        color: #FFFFFF;
        border: none;
        padding: 12px 28px;
        border-radius: 10px;
        font-size: 14px;
        font-weight: 800;
        cursor: pointer;
        box-shadow: 0 4px 10px rgba(251, 170, 25, 0.3);
        transition: opacity 0.2s;
    }
    .btn-simpan-anggaran:hover { opacity: 0.9; }

    /* MODAL IMPORT EXCEL */
    .modal-overlay {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, 0.4);
        z-index: 3000;
        align-items: center;
        justify-content: center;
    }
    .modal-overlay.active { display: flex; }

    .modal-box {
        background: #FFFFFF;
        border-radius: 16px;
        padding: 30px;
        width: 100%;
        max-width: 480px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.2);
    }
</style>

<!-- HEADER PAGE & TOMBOL IMPORT -->
<div class="header-section">
    <h1 class="page-title">Input Anggaran</h1>
    <div class="btn-action-row">
        <button class="btn-import-excel" onclick="openImportModal()">
            <i class="fa-solid fa-file-excel"></i> Import Excel
        </button>
    </div>
</div>

<!-- CARD CONTAINING FORM ANGGARAN -->
<div class="anggaran-card">
    <!-- DROPDOWN PILIH PERIODE -->
    <div class="periode-select-wrapper">
        <select class="periode-select" id="periodeSelect">
            <option value="2026-08">Agustus 2026</option>
            <option value="2026-09" selected>September 2026</option>
            <option value="2026-10">Oktober 2026</option>
            <option value="2026-11">November 2026</option>
            <option value="2026-12">Desember 2026</option>
            <option value="2027-01">Januari 2027</option>
        </select>
    </div>

    <!-- TABEL ANGGARAN MINGGUAN -->
    <div class="table-container">
        <table class="anggaran-table">
            <thead>
                <tr>
                    <th style="min-width: 280px; text-align: center;">COA</th>
                    <th style="width: 160px;">Minggu 1<span class="sub-header">Planing</span></th>
                    <th style="width: 160px;">Minggu 2<span class="sub-header">Planing</span></th>
                    <th style="width: 160px;">Minggu 3<span class="sub-header">Planing</span></th>
                    <th style="width: 160px;">Minggu 4<span class="sub-header">Planing</span></th>
                </tr>
            </thead>
            <tbody>
                <!-- 🟢 1. PENERIMAAN UANG TUNAI (CASH-IN) -->
                <tr class="category-header-row">
                    <td colspan="5">Penerimaan Uang Tunai (Cash-In)</td>
                </tr>
                <tr>
                    <td style="padding-left: 24px;">Tuition Mahasiswa</td>
                    <td><input type="text" class="input-nominal" value="0" placeholder="0"></td>
                    <td><input type="text" class="input-nominal" value="0" placeholder="0"></td>
                    <td><input type="text" class="input-nominal" value="0" placeholder="0"></td>
                    <td><input type="text" class="input-nominal" value="0" placeholder="0"></td>
                </tr>
                <tr>
                    <td style="padding-left: 24px;">DPP Cama 2026/2027</td>
                    <td><input type="text" class="input-nominal" value="0" placeholder="0"></td>
                    <td><input type="text" class="input-nominal" value="0" placeholder="0"></td>
                    <td><input type="text" class="input-nominal" value="0" placeholder="0"></td>
                    <td><input type="text" class="input-nominal" value="0" placeholder="0"></td>
                </tr>
                <tr>
                    <td style="padding-left: 24px;">Bunga Bank</td>
                    <td><input type="text" class="input-nominal" value="0" placeholder="0"></td>
                    <td><input type="text" class="input-nominal" value="0" placeholder="0"></td>
                    <td><input type="text" class="input-nominal" value="0" placeholder="0"></td>
                    <td><input type="text" class="input-nominal" value="0" placeholder="0"></td>
                </tr>

                <!-- REKAP TOTAL PENERIMAAN -->
                <tr class="total-row">
                    <td>TOTAL PENERIMAAN UANG TUNAI</td>
                    <td style="text-align: right; padding-right: 12px;">Rp0</td>
                    <td style="text-align: right; padding-right: 12px;">Rp0</td>
                    <td style="text-align: right; padding-right: 12px;">Rp0</td>
                    <td style="text-align: right; padding-right: 12px;">Rp0</td>
                </tr>

                <!-- 🟢 2. PENGELUARAN UANG TUNAI (CASH-OUT) -->
                <tr class="category-header-row">
                    <td colspan="5">Pengeluaran Uang Tunai (Cash-Out)</td>
                </tr>
                <tr>
                    <td style="padding-left: 24px;">Pembayaran Hutang Dagang</td>
                    <td><input type="text" class="input-nominal" value="0" placeholder="0"></td>
                    <td><input type="text" class="input-nominal" value="0" placeholder="0"></td>
                    <td><input type="text" class="input-nominal" value="0" placeholder="0"></td>
                    <td><input type="text" class="input-nominal" value="0" placeholder="0"></td>
                </tr>
                <tr>
                    <td style="padding-left: 24px;">Biaya Lain-Lain</td>
                    <td><input type="text" class="input-nominal" value="0" placeholder="0"></td>
                    <td><input type="text" class="input-nominal" value="0" placeholder="0"></td>
                    <td><input type="text" class="input-nominal" value="0" placeholder="0"></td>
                    <td><input type="text" class="input-nominal" value="0" placeholder="0"></td>
                </tr>

                <!-- REKAP TOTAL PENGELUARAN -->
                <tr class="total-row">
                    <td>TOTAL PENGELUARAN UANG TUNAI</td>
                    <td style="text-align: right; padding-right: 12px;">Rp0</td>
                    <td style="text-align: right; padding-right: 12px;">Rp0</td>
                    <td style="text-align: right; padding-right: 12px;">Rp0</td>
                    <td style="text-align: right; padding-right: 12px;">Rp0</td>
                </tr>

                <!-- 🟢 3. SALDO AKHIR -->
                <tr class="saldo-akhir-row">
                    <td>SALDO AKHIR</td>
                    <td style="text-align: right; padding-right: 12px;">Rp0</td>
                    <td style="text-align: right; padding-right: 12px;">Rp0</td>
                    <td style="text-align: right; padding-right: 12px;">Rp0</td>
                    <td style="text-align: right; padding-right: 12px;">Rp0</td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- TOMBOL SIMPAN ANGGARAN -->
    <div class="btn-save-container">
        <button class="btn-simpan-anggaran" onclick="simpanAnggaran()">Simpan Anggaran</button>
    </div>
</div>

<!-- MODAL IMPORT EXCEL -->
<div class="modal-overlay" id="importModal">
    <div class="modal-box">
        <h3 style="font-size: 18px; font-weight: 800; color: #111827; margin-bottom: 16px;">Import File Anggaran (RAB)</h3>
        <p style="font-size: 13px; color: #6B7280; margin-bottom: 16px;">
            Pilih file Excel proyeksi kas (`.xls` / `.xlsx`) sesuai dengan format bulanan Politeknik Industri ATMI.
        </p>
        <div style="margin-bottom: 16px;">
            <input type="file" class="input-nominal" style="text-align: left; width:100%;" accept=".xls,.xlsx">
        </div>
        <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 24px;">
            <button type="button" style="background:#E5E7EB; border:none; padding:10px 18px; border-radius:8px; font-weight:600; cursor:pointer;" onclick="closeModal('importModal')">Batal</button>
            <button type="button" class="btn-import-excel" onclick="closeModal('importModal')">Upload & Import</button>
        </div>
    </div>
</div>

<script>
    function openImportModal() {
        document.getElementById('importModal').classList.add('active');
    }

    function closeModal(modalId) {
        document.getElementById(modalId).classList.remove('active');
    }

    function simpanAnggaran() {
        alert('Data Anggaran berhasil disimpan!');
    }
</script>
@endsection