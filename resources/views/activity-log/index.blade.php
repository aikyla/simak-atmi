@extends('layouts.app')

@section('title', 'Riwayat Aktivitas - SIMAK ATMI')

@section('content')
<style>
    /* PAGE HEADER */
    .header-section {
        margin-bottom: 24px;
    }

    .page-title {
        font-size: 32px;
        font-weight: 800;
        color: #000000;
        margin-bottom: 20px;
    }

    /* CARD CONTAINER UTAMA (BORDER TIPIS & DROP SHADOW) */
    .log-card {
        background: #FFFFFF;
        border: 1px solid #D1D5DB;
        border-radius: 16px;
        padding: 28px;
        box-shadow: 2px 4px 10px 2px rgba(0, 0, 0, 0.12);
    }

    /* FILTER BAR CONTAINER */
    .filter-action-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
        margin-bottom: 24px;
        flex-wrap: wrap;
    }

    .date-filter-group {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .date-filter-label {
        font-size: 14px;
        font-weight: 700;
        color: #1F2937;
    }

    .input-date-custom {
        padding: 9px 14px;
        background-color: #FFFFFF;
        border: 1px solid #D1D5DB;
        border-radius: 10px;
        font-size: 13px;
        color: #1F2937;
        outline: none;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
    }

    /* TOMBOL TAMPILKAN (#FBAA19) & REFRESH */
    .btn-tampilkan {
        background-color: #FBAA19;
        color: #FFFFFF;
        border: none;
        padding: 9px 20px;
        border-radius: 10px;
        font-size: 13.5px;
        font-weight: 800;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 4px 10px rgba(251, 170, 25, 0.25);
        transition: opacity 0.2s;
    }

    .btn-refresh {
        background-color: #FBAA19;
        color: #FFFFFF;
        border: none;
        padding: 9px 20px;
        border-radius: 10px;
        font-size: 13.5px;
        font-weight: 800;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 4px 10px rgba(251, 170, 25, 0.25);
        transition: opacity 0.2s;
    }

    .btn-tampilkan:hover, .btn-refresh:hover { opacity: 0.9; }

    /* SEARCH BOX DI KANAN FILTER */
    .search-box-log {
        position: relative;
        width: 280px;
    }

    .search-box-log i {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        color: #6B7280;
        font-size: 14px;
    }

    .search-input-log {
        width: 100%;
        padding: 9px 14px 9px 38px;
        background-color: #FFFFFF;
        border: 1px solid #D1D5DB;
        border-radius: 10px;
        font-size: 13px;
        outline: none;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
    }

    /* TABEL LOG AKTIVITAS MODERN */
    .table-container {
        width: 100%;
        overflow-x: auto;
        margin-bottom: 20px;
    }

    .log-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13.5px;
    }

    .log-table th {
        border-bottom: 2px solid #E5E7EB;
        padding: 12px 14px;
        text-align: left;
        font-weight: 800;
        color: #000000;
        background-color: #F9FAFB;
    }

    .log-table td {
        border-bottom: 1px solid #E5E7EB;
        padding: 12px 14px;
        color: #1F2937;
        vertical-align: middle;
    }

    .log-table tbody tr:hover {
        background-color: #F9FAFB;
    }

    /* BADGES KHUSUS AKTIVITAS & ROLE */
    .role-badge-table {
        background: #E5E7EB;
        color: #374151;
        font-size: 11px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 12px;
        display: inline-block;
    }

    .badge-action {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 8px;
        font-size: 11.5px;
        font-weight: 700;
        margin-right: 8px;
    }

    .badge-create { background-color: #D1FAE5; color: #065F46; }
    .badge-update { background-color: #DBEAFE; color: #1E40AF; }
    .badge-delete { background-color: #FEE2E2; color: #991B1B; }
    .badge-auth   { background-color: #F3F4F6; color: #374151; }

    /* PAGINASI */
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
    <h1 class="page-title">Riwayat Aktivitas</h1>
</div>

<!-- CARD CONTAINER UTAMA -->
<div class="log-card">
    <!-- FILTER BAR & SEARCH -->
    <div class="filter-action-bar">
        <div class="date-filter-group">
            <span class="date-filter-label">Tanggal</span>
            <input type="date" class="input-date-custom" value="2026-09-20">
            <span style="font-weight: 700; color: #9CA3AF;">-</span>
            <input type="date" class="input-date-custom" value="2026-09-23">
            <button class="btn-tampilkan">
                <i class="fa-solid fa-check"></i> Tampilkan
            </button>
            <button class="btn-refresh">
                <i class="fa-solid fa-rotate-right"></i> Refresh
            </button>
        </div>

        <div class="search-box-log">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" class="search-input-log" placeholder="Cari pengguna atau aktivitas...">
        </div>
    </div>

    <!-- TABEL LOG AKTIVITAS -->
    <div class="table-container">
        <table class="log-table">
            <thead>
                <tr>
                    <th style="width: 180px;">Tanggal & Waktu</th>
                    <th style="width: 180px;">Pengguna</th>
                    <th style="width: 130px;">Peran</th>
                    <th>Aktivitas</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td style="font-weight: 600; color: #4B5563;">23/09/2026 09:15:22</td>
                    <td style="font-weight: 700;">Jane Doe</td>
                    <td><span class="role-badge-table">Staff Finance</span></td>
                    <td>
                        <span class="badge-action badge-create"><i class="fa-solid fa-plus"></i> Tambah</span>
                        Menambahkan transaksi baruUang Masuk sebesar <strong>Rp 25.000.000</strong> (SPP Mahasiswa)
                    </td>
                </tr>
                <tr>
                    <td style="font-weight: 600; color: #4B5563;">22/09/2026 14:30:10</td>
                    <td style="font-weight: 700;">John Doe</td>
                    <td><span class="role-badge-table">Admin</span></td>
                    <td>
                        <span class="badge-action badge-update"><i class="fa-solid fa-pen"></i> Edit</span>
                        Mengubah data COA <code>1.110.110</code> nama akun menjadi <strong>Kas Besar YKA</strong>
                    </td>
                </tr>
                <tr>
                    <td style="font-weight: 600; color: #4B5563;">21/09/2026 11:05:45</td>
                    <td style="font-weight: 700;">Jane Doe</td>
                    <td><span class="role-badge-table">Staff Finance</span></td>
                    <td>
                        <span class="badge-action badge-delete"><i class="fa-solid fa-trash"></i> Hapus</span>
                        Menghapus baris transaksi <code>#TRX-202609-088</code>
                    </td>
                </tr>
                <tr>
                    <td style="font-weight: 600; color: #4B5563;">20/09/2026 08:00:01</td>
                    <td style="font-weight: 700;">Jane Doe</td>
                    <td><span class="role-badge-table">Staff Finance</span></td>
                    <td>
                        <span class="badge-action badge-auth"><i class="fa-solid fa-right-to-bracket"></i> Login</span>
                        Pengguna berhasil masuk ke sistem
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- PAGINASI NAVIGASI -->
    <div class="pagination-container">
        <div>Menampilkan 1 - 4 dari 390 aktivitas</div>
        <div class="pagination-controls">
            <button class="btn-page"><i class="fa-solid fa-chevron-left"></i></button>
            <span class="page-number">1</span>
            <button class="btn-page"><i class="fa-solid fa-chevron-right"></i></button>
        </div>
    </div>
</div>
@endsection