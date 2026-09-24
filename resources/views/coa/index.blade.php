@extends('layouts.app')

@section('title', 'Chart of Accounts - SIMAK ATMI')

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

    /* CONTAINER TOMBOL */
    .btn-action-row {
        display: flex;
        justify-content: flex-end; 
        gap: 12px;
        align-items: center;
    }

    /* TOMBOL IMPORT EXCEL */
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

    .btn-simpan-coa {
        background-color: #FBAA19;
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

    /* TOMBOL TAMBAH COA */
    .btn-add-coa {
        background-color: #FBAA19;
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

    .btn-import-excel:hover, .btn-add-coa:hover {
        opacity: 0.9;
    }

    /* CARD CONTAINER UTAMA */
    .coa-card {
        background: #FFFFFF;
        border: 1px solid #D1D5DB;
        border-radius: 16px;
        padding: 24px;
        box-shadow: 2px 4px 10px 2px rgba(0, 0, 0, 0.12);
    }

    /* FILTER BAR */
    .filter-bar {
        display: flex;
        gap: 16px;
        margin-bottom: 20px;
        align-items: center;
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
        padding: 9px 14px 9px 38px;
        background-color: #F3F4F6;
        border: 1px solid #E5E7EB;
        border-radius: 8px;
        font-size: 13px;
        color: #1F2937;
        outline: none;
    }

    /* FILTER DROPDOWN CONTAINER */
    .filter-dropdown-wrapper {
        position: relative;
    }

    .btn-filter-target {
        background-color: #E5E7EB;
        border: 1px solid #D1D5DB;
        padding: 9px 16px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        color: #374151;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 10px;
    }

    .filter-popup {
        display: none;
        position: absolute;
        top: 45px;
        left: 0;
        width: 200px;
        background: #FFFFFF;
        border: 1px solid #E5E7EB;
        border-radius: 10px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        z-index: 100;
        padding: 8px 0;
    }
    .filter-popup.active { display: block; }

    .filter-popup-item {
        padding: 8px 16px;
        font-size: 13px;
        color: #374151;
        cursor: pointer;
        transition: background 0.2s;
    }
    .filter-popup-item:hover { background-color: #F3F4F6; }

    /* TABEL STYLING */
    .table-container {
        width: 100%;
        overflow-x: auto;
    }

    .coa-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13.5px;
    }

    .coa-table th {
        border: 1.5px solid #000000;
        padding: 12px 14px;
        text-align: center;
        font-weight: 700;
        color: #000000;
        background-color: #FFFFFF;
    }

    .coa-table td {
        border: 1.5px solid #000000;
        padding: 10px 14px;
        color: #1F2937;
    }

    /* AKSI BUTTONS */
    .btn-action-edit {
        background-color: rgba(97, 168, 255, 0.21); 
        color: #4649FF;
        border: none;
        width: 32px;
        height: 32px;
        border-radius: 6px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        margin-right: 4px;
    }

    .btn-action-delete {
        background-color: rgba(255, 107, 107, 0.21); 
        color: #F10000;
        border: none;
        width: 32px;
        height: 32px;
        border-radius: 6px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
    }

    /* MODAL OVERLAY & BOX */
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

    .modal-title {
        font-size: 18px;
        font-weight: 800;
        color: #111827;
        margin-bottom: 20px;
    }

    .form-group { 
        margin-bottom: 16px; 
    }
    .form-group label { 
        display: block; 
        font-size: 13px; 
        font-weight: 700; 
        color: #374151; 
        margin-bottom: 6px; }
    .form-control { width: 100%; padding: 10px 12px; border: 1px solid #D1D5DB; border-radius: 8px; font-size: 13px; outline: none; }

    /* WARNING MODAL HAPUS */
    .delete-modal-box {
        background: #FFFFFF;
        border-radius: 16px;
        padding: 32px 28px;
        width: 100%;
        max-width: 440px;
        text-align: center;
        box-shadow: 0 10px 25px rgba(0,0,0,0.2);
    }

    .delete-modal-text {
        font-size: 18px;
        font-weight: 700;
        color: #000000;
        margin-bottom: 28px;
    }

    .delete-modal-actions {
        display: flex;
        justify-content: center;
        gap: 16px;
    }

    .btn-modal-cancel {
        background: #FFFFFF;
        border: 1.5px solid #FB1919;
        color: #FB1919;
        padding: 10px 32px;
        border-radius: 8px;
        font-size: 14px;
        font-weight: 700;
        cursor: pointer;
        width: 120px;
    }

    .btn-modal-delete {
        background-color: #FB1919;
        border: 1.5px solid #FB1919;
        color: #FFFFFF;
        padding: 10px 32px;
        border-radius: 8px;
        font-size: 14px;
        font-weight: 700;
        cursor: pointer;
        width: 120px;
    }
</style>

<!-- HEADER PAGE -->
<div class="header-section">
    <h1 class="page-title">Chart of Accounts</h1>
    <div class="btn-action-row">
        <button class="btn-import-excel" onclick="openImportModal()">
            <i class="fa-solid fa-file-excel"></i> Import Excel
        </button>
        <button class="btn-add-coa" onclick="openFormModal('add')">
            <i class="fa-solid fa-circle-plus"></i> Tambah COA Baru
        </button>
    </div>
</div>

<!-- FLOATING CARD -->
<div class="coa-card">
    <div class="filter-bar">
        <div class="search-box">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" class="search-input" placeholder="Cari kode atau nama akun">
        </div>

        <div class="filter-dropdown-wrapper">
            <button class="btn-filter-target" onclick="toggleFilterDropdown(event)">
                Filter Target Laporan <i class="fa-solid fa-filter" style="font-size: 12px;"></i>
            </button>
            <div class="filter-popup" id="filterPopup">
                <div class="filter-popup-item" onclick="selectFilter('Semua')">Semua Target</div>
                <div class="filter-popup-item" onclick="selectFilter('Neraca')">Neraca</div>
                <div class="filter-popup-item" onclick="selectFilter('Laba Rugi')">Laba Rugi</div>
            </div>
        </div>
    </div>

    <!-- TABEL COA -->
    <div class="table-container">
        <table class="coa-table">
            <thead>
                <tr>
                    <th style="width: 160px;">Kode Akun</th>
                    <th>Nama Akun</th>
                    <th style="width: 130px;">Tipe Akun</th>
                    <th style="width: 140px;">Target Laporan</th>
                    <th style="width: 100px;">Sifat</th>
                    <th style="width: 100px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <!-- Header Level -->
                <tr>
                    <td style="font-weight: 800; text-align: center;">1.100.000,00</td>
                    <td style="font-weight: 800;">KAS & BANK</td>
                    <td style="text-align: center;">Cash/Bank</td>
                    <td style="text-align: center;">Neraca</td>
                    <td style="text-align: center;">Header</td>
                    <td style="text-align: center;">
                        <button class="btn-action-edit" onclick="openFormModal('edit', '1.100.000,00', 'KAS & BANK')"><i class="fa-regular fa-pen-to-square"></i></button>
                        <button class="btn-action-delete" onclick="openDeleteModal()"><i class="fa-regular fa-trash-can"></i></button>
                    </td>
                </tr>
                <!-- Header Level -->
                <tr>
                    <td style="font-weight: 800; text-align: center;">1.110.000,00</td>
                    <td style="font-weight: 800; padding-left: 28px;">KAS</td>
                    <td style="text-align: center;">Cash/Bank</td>
                    <td style="text-align: center;">Neraca</td>
                    <td style="text-align: center;">Header</td>
                    <td style="text-align: center;">
                        <button class="btn-action-edit" onclick="openFormModal('edit', '1.110.000,00', 'KAS')"><i class="fa-regular fa-pen-to-square"></i></button>
                        <button class="btn-action-delete" onclick="openDeleteModal()"><i class="fa-regular fa-trash-can"></i></button>
                    </td>
                </tr>
                <!-- Detail Akun -->
                <tr>
                    <td style="text-align: center;">1.110.110,00</td>
                    <td style="padding-left: 46px;">Kas besar YKA</td>
                    <td style="text-align: center;">Cash/Bank</td>
                    <td style="text-align: center;">Neraca</td>
                    <td style="text-align: center;">Detail</td>
                    <td style="text-align: center;">
                        <button class="btn-action-edit" onclick="openFormModal('edit', '1.110.110,00', 'Kas besar YKA')"><i class="fa-regular fa-pen-to-square"></i></button>
                        <button class="btn-action-delete" onclick="openDeleteModal()"><i class="fa-regular fa-trash-can"></i></button>
                    </td>
                </tr>
                <!-- Detail Akun -->
                <tr>
                    <td style="text-align: center;">1.110.120,00</td>
                    <td style="padding-left: 46px;">Advance kas Besar YKA</td>
                    <td style="text-align: center;">Cash/Bank</td>
                    <td style="text-align: center;">Neraca</td>
                    <td style="text-align: center;">Detail</td>
                    <td style="text-align: center;">
                        <button class="btn-action-edit" onclick="openFormModal('edit', '1.110.120,00', 'Advance kas Besar YKA')"><i class="fa-regular fa-pen-to-square"></i></button>
                        <button class="btn-action-delete" onclick="openDeleteModal()"><i class="fa-regular fa-trash-can"></i></button>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- MODALS -->
<div class="modal-overlay" id="formModal">
    <div class="modal-box">
        <h3 class="modal-title" id="formModalTitle">Tambah COA Baru</h3>
        <form>
            <div class="form-group">
                <label>Kode Akun</label>
                <input type="text" id="inputKodeAkun" class="form-control" placeholder="Contoh: 1.110.130,00">
            </div>
            <div class="form-group">
                <label>Nama Akun</label>
                <input type="text" id="inputNamaAkun" class="form-control" placeholder="Masukkan nama akun">
            </div>
            <div class="form-group">
                <label>Tipe Akun</label>
                <select class="form-control">
                    <option value="Cash/Bank">Cash/Bank</option>
                    <option value="Accounts Receivable">Accounts Receivable</option>
                    <option value="Other Current Asset">Other Current Asset</option>
                    <option value="Expense">Expense</option>
                </select>
            </div>
            <div class="form-group">
                <label>Target Laporan</label>
                <select class="form-control">
                    <option value="Neraca">Neraca</option>
                    <option value="Laba Rugi">Laba Rugi</option>
                </select>
            </div>
            <div class="form-group">
                <label>Sifat Akun</label>
                <select class="form-control">
                    <option value="Detail">Detail</option>
                    <option value="Header">Header</option>
                </select>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 24px;">
                <button type="button" class="btn-filter-target" onclick="closeModal('formModal')">Batal</button>
                <button type="button" class="btn-simpan-coa" onclick="closeModal('formModal')">Simpan</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="importModal">
    <div class="modal-box">
        <h3 class="modal-title">Import Data COA dari Excel</h3>
        <p style="font-size: 13px; color: #6B7280; margin-bottom: 16px;">
            Pilih file template Excel (`.xls` / `.xlsx`) berisi susunan Chart of Accounts Politeknik Industri ATMI.
        </p>
        <div class="form-group">
            <input type="file" class="form-control" accept=".xls,.xlsx">
        </div>
        <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 24px;">
            <button type="button" class="btn-filter-target" onclick="closeModal('importModal')">Batal</button>
            <button type="button" class="btn-import-excel" onclick="closeModal('importModal')">Upload & Import</button>
        </div>
    </div>
</div>

<div class="modal-overlay" id="deleteModal">
    <div class="delete-modal-box">
        <div class="delete-modal-text">
            Anda yakin akan menghapus CoA ini?
        </div>
        <div class="delete-modal-actions">
            <button class="btn-modal-cancel" onclick="closeModal('deleteModal')">Batal</button>
            <button class="btn-modal-delete" onclick="closeModal('deleteModal')">Hapus</button>
        </div>
    </div>
</div>

<script>
    function toggleFilterDropdown(event) {
        event.stopPropagation();
        document.getElementById('filterPopup').classList.toggle('active');
    }

    function selectFilter(targetName) {
        document.getElementById('filterPopup').classList.remove('active');
    }

    function openFormModal(mode, kode = '', nama = '') {
        const title = document.getElementById('formModalTitle');
        if (mode === 'edit') {
            title.innerText = 'Edit COA';
            document.getElementById('inputKodeAkun').value = kode;
            document.getElementById('inputNamaAkun').value = nama;
        } else {
            title.innerText = 'Tambah COA Baru';
            document.getElementById('inputKodeAkun').value = '';
            document.getElementById('inputNamaAkun').value = '';
        }
        document.getElementById('formModal').classList.add('active');
    }

    function openImportModal() {
        document.getElementById('importModal').classList.add('active');
    }

    function openDeleteModal() {
        document.getElementById('deleteModal').classList.add('active');
    }

    function closeModal(modalId) {
        document.getElementById(modalId).classList.remove('active');
    }

    window.addEventListener('click', function() {
        document.getElementById('filterPopup').classList.remove('active');
    });
</script>
@endsection