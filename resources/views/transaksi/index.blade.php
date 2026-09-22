@extends('layouts.app')

@section('title', 'Input Transaksi - SIMAK ATMI')

@section('content')
<style>
    /* PAGE HEADER */
    .header-section {
        margin-bottom: 24px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
    }

    .page-title {
        font-size: 32px;
        font-weight: 800;
        color: #000000;
    }

    /* TAB SWITCHER (SINGLE VS BULK) */
    .tab-switcher {
        display: flex;
        background: #E5E7EB;
        padding: 4px;
        border-radius: 12px;
        gap: 4px;
    }

    .tab-btn {
        padding: 8px 18px;
        border: none;
        background: transparent;
        border-radius: 8px;
        font-size: 13.5px;
        font-weight: 700;
        color: #4B5563;
        cursor: pointer;
        transition: all 0.2s;
    }

    .tab-btn.active {
        background: #09354C;
        color: #FFFFFF;
        box-shadow: 0 2px 6px rgba(0,0,0,0.1);
    }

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
    .transaksi-card {
        background: #FFFFFF;
        border: 1px solid #D1D5DB;
        border-radius: 16px;
        padding: 36px;
        box-shadow: 2px 4px 10px 2px rgba(0, 0, 0, 0.12);
        max-width: 850px;
        margin: 0 auto;
    }

    .transaksi-card-full {
        background: #FFFFFF;
        border: 1px solid #D1D5DB;
        border-radius: 16px;
        padding: 28px;
        box-shadow: 2px 4px 10px 2px rgba(0, 0, 0, 0.12);
        width: 100%;
    }

    .form-group-transaksi {
        margin-bottom: 22px;
    }

    .form-label-transaksi {
        display: block;
        font-size: 15px;
        font-weight: 700;
        color: #000000;
        margin-bottom: 10px;
    }

    /* 🟢 REVISI CSS INPUT & DROPDOWN AGAR TIDAK MENUMPUK ATAU MEPET */
    .input-gray {
        width: 100%;
        padding: 12px 16px;
        background-color: #EFEFEF;
        border: 1px solid #E5E7EB;
        border-radius: 10px;
        font-size: 14px;
        color: #1F2937;
        outline: none;
        transition: border-color 0.2s;
    }

    /* Khusus Select/Dropdown agar panah berjarak aman dari border kanan */
    select.input-gray {
        padding-right: 40px;
        appearance: none;
        -webkit-appearance: none;
        -moz-appearance: none;
        background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%23374151'%3e%3cpath d='M7 10l5 5 5-5z'/%3e%3c/svg%3e");
        background-repeat: no-repeat;
        background-position: right 14px center;
        background-size: 20px;
        cursor: pointer;
    }

    .input-gray:focus {
        border-color: #09354C;
        background-color: #FFFFFF;
    }

    .radio-group {
        display: flex;
        gap: 32px;
        align-items: center;
    }

    .radio-option {
        display: flex;
        align-items: center;
        gap: 10px;
        cursor: pointer;
        font-size: 14px;
        font-weight: 600;
        color: #000000;
    }

    .radio-option input[type="radio"] {
        width: 18px;
        height: 18px;
        accent-color: #09354C;
        cursor: pointer;
    }

    .input-icon-wrapper {
        position: relative;
    }

    /* 🟢 REVISI IKON KACA PEMBESAR */
    .input-icon-wrapper i.icon-inside {
        position: absolute;
        right: 16px;
        top: 50%;
        transform: translateY(-50%);
        color: #4B5563;
        font-size: 16px;
        pointer-events: none;
    }

    #rekeningContainer {
        display: none;
    }

    .btn-simpan-transaksi {
        width: 100%;
        background-color: #FBAA19;
        color: #FFFFFF;
        border: none;
        padding: 14px;
        border-radius: 25px;
        font-size: 16px;
        font-weight: 800;
        cursor: pointer;
        margin-top: 10px;
        box-shadow: 0 4px 10px rgba(251, 170, 25, 0.3);
        transition: opacity 0.2s;
    }
    .btn-simpan-transaksi:hover { opacity: 0.9; }

    /* STYLING TABEL BULK INPUT (VERSI 2) */
    .bulk-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
        margin-bottom: 20px;
    }

    .bulk-table th {
        border: 1.5px solid #000000;
        padding: 10px;
        text-align: center;
        font-weight: 700;
        background: #FFFFFF;
        color: #000000;
    }

    .bulk-table td {
        border: 1.5px solid #000000;
        padding: 6px;
        background: #FFFFFF;
    }

    .input-table-cell {
        width: 100%;
        padding: 8px;
        border: 1px solid #D1D5DB;
        border-radius: 6px;
        font-size: 12.5px;
        outline: none;
    }

    .btn-add-row {
        background-color: #074768;
        color: #FFFFFF;
        border: none;
        padding: 10px 18px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .btn-remove-row {
        background-color: rgba(255, 107, 107, 0.21);
        color: #F10000;
        border: none;
        width: 28px;
        height: 28px;
        border-radius: 6px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
    }

    /* MODAL OVERLAY */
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

<!-- HEADER PAGE & TAB SWITCHER -->
<div class="header-section">
    <h1 class="page-title">Input Transaksi</h1>

    <div style="display:flex; gap:16px; align-items:center;">
        <!-- TAB TOGGLE: SINGLE VS BULK -->
        <div class="tab-switcher">
            <button class="tab-btn active" id="tabSingleBtn" onclick="switchTab('single')">Single Input</button>
            <button class="tab-btn" id="tabBulkBtn" onclick="switchTab('bulk')">Bulk Input (Tabel)</button>
        </div>

        <button class="btn-import-excel" onclick="openImportModal()">
            <i class="fa-solid fa-file-excel"></i> Import Excel
        </button>
    </div>
</div>

<!-- 🟢 VERSI 1: SINGLE INPUT FORM -->
<div id="viewSingleInput">
    <div class="transaksi-card">
        <form action="#" method="POST">
            <!-- 1. TANGGAL TRANSAKSI -->
            <div class="form-group-transaksi">
                <label class="form-label-transaksi">Tanggal transaksi</label>
                <input type="date" class="input-gray" name="tanggal_transaksi" value="{{ date('Y-m-d') }}" required>
            </div>

            <!-- 2. KATEGORI SUMBER DANA -->
            <div class="form-group-transaksi">
                <label class="form-label-transaksi">Kategori Sumber Dana</label>
                <div class="radio-group">
                    <label class="radio-option">
                        <input type="radio" name="kategori_sumber_dana" value="buku_kas" checked onchange="toggleRekeningBank(false)">
                        Buku Kas
                    </label>
                    <label class="radio-option">
                        <input type="radio" name="kategori_sumber_dana" value="buku_bank" onchange="toggleRekeningBank(true)">
                        Buku Bank
                    </label>
                </div>
            </div>

            <!-- 3. PILIH REKENING / KAS -->
            <div class="form-group-transaksi" id="rekeningContainer">
                <label class="form-label-transaksi">Pilih Rekening / Kas:</label>
                <select class="input-gray" name="rekening_id">
                    <option value="" disabled selected>Cari rekening</option>
                    <option value="1">BCA Yayasan (8730357878)</option>
                    <option value="2">BCA Yayasan 2 (0947547333)</option>
                    <option value="3">BCA Rawamangun (0946535111)</option>
                </select>
            </div>

            <!-- 4. JENIS TRANSAKSI -->
            <div class="form-group-transaksi">
                <label class="form-label-transaksi">Jenis Transaksi</label>
                <div class="radio-group">
                    <label class="radio-option">
                        <input type="radio" name="jenis_transaksi" value="uang_keluar">
                        Uang Keluar
                    </label>
                    <label class="radio-option">
                        <input type="radio" name="jenis_transaksi" value="uang_masuk" checked>
                        Uang Masuk
                    </label>
                </div>
            </div>

            <!-- 5. KODE & NAMA COA -->
            <div class="form-group-transaksi">
                <label class="form-label-transaksi">Kode & Nama COA</label>
                <div class="input-icon-wrapper">
                    <!-- 🟢 DIPERBAIKI: Tanpa atribut list="" agar tidak ada dua panah menumpuk -->
                    <input type="text" class="input-gray" name="coa_search" placeholder="Cari Chart of Accounts (Kode / Nama)" required style="padding-right: 42px;">
                    <i class="fa-solid fa-magnifying-glass icon-inside"></i>
                </div>
            </div>

            <!-- 6. DESKRIPSI -->
            <div class="form-group-transaksi">
                <label class="form-label-transaksi">Deskripsi</label>
                <textarea class="input-gray" name="deskripsi" rows="3" placeholder="Masukkan deskripsi" required></textarea>
            </div>

            <!-- 7. NOMINAL TRANSAKSI -->
            <div class="form-group-transaksi">
                <label class="form-label-transaksi">Nominal Transaksi</label>
                <input type="text" class="input-gray" id="nominalInput" name="nominal" placeholder="Rp 0" onkeyup="formatRupiah(this)" required>
            </div>

            <button type="submit" class="btn-simpan-transaksi">Simpan Transaksi</button>
        </form>
    </div>
</div>

<!-- 🟢 VERSI 2: BULK INPUT FORM (TABEL DINAMIS) -->
<div id="viewBulkInput" style="display: none;">
    <div class="transaksi-card-full">
        <!-- GLOBAL FILTER DI ATAS TABEL BULK -->
        <div style="display: flex; gap: 20px; margin-bottom: 20px; flex-wrap: wrap; background: #F9FAFB; padding: 16px; border-radius: 12px; border: 1px solid #E5E7EB;">
            <div style="flex: 1; min-width: 200px;">
                <label style="font-size: 13px; font-weight: 700; display: block; margin-bottom: 6px;">Tanggal Transaksi Default</label>
                <input type="date" class="input-gray" id="bulkDefaultDate" value="{{ date('Y-m-d') }}">
            </div>
            <div style="flex: 1; min-width: 200px;">
                <label style="font-size: 13px; font-weight: 700; display: block; margin-bottom: 6px;">Sumber Dana Default</label>
                <select class="input-gray" id="bulkDefaultSumber" onchange="applyDefaultSumber(this.value)">
                    <option value="Kas">Buku Kas</option>
                    <option value="BCA Yayasan (8730357878)">BCA Yayasan (8730357878)</option>
                    <option value="BCA Yayasan 2 (0947547333)">BCA Yayasan 2 (0947547333)</option>
                </select>
            </div>
        </div>

        <!-- TABEL BULK TRANSAKSI -->
        <div style="overflow-x: auto;">
            <table class="bulk-table" id="bulkTable">
                <thead>
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th style="width: 140px;">Tanggal</th>
                        <th style="width: 180px;">Sumber Dana</th>
                        <th style="width: 130px;">Jenis</th>
                        <th style="min-width: 220px;">Akun COA</th>
                        <th>Deskripsi</th>
                        <th style="width: 160px;">Nominal (Rp)</th>
                        <th style="width: 50px;">Aksi</th>
                    </tr>
                </thead>
                <tbody id="bulkTableBody">
                    <!-- Baris 1 -->
                    <tr>
                        <td style="text-align: center; font-weight: 700;">1</td>
                        <td><input type="date" class="input-table-cell" value="{{ date('Y-m-d') }}"></td>
                        <td>
                            <select class="input-table-cell">
                                <option value="Kas">Buku Kas</option>
                                <option value="Bank BCA 1">BCA Yayasan (8730357878)</option>
                                <option value="Bank BCA 2">BCA Yayasan 2 (0947547333)</option>
                            </select>
                        </td>
                        <td>
                            <select class="input-table-cell">
                                <option value="Masuk">Uang Masuk</option>
                                <option value="Keluar">Uang Keluar</option>
                            </select>
                        </td>
                        <td>
                            <select class="input-table-cell">
                                <option value="1.110.110">1.110.110 - Kas besar YKA</option>
                                <option value="1.120.110">1.120.110 - BCA Yayasan</option>
                                <option value="5.100.000">5.100.000 - Beban Gaji</option>
                            </select>
                        </td>
                        <td><input type="text" class="input-table-cell" placeholder="Keterangan transaksi"></td>
                        <td><input type="text" class="input-table-cell" placeholder="0" onkeyup="formatRupiah(this)"></td>
                        <td style="text-align: center;">
                            <button class="btn-remove-row" onclick="removeRow(this)"><i class="fa-solid fa-xmark"></i></button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
            <button class="btn-add-row" onclick="addNewRow()">
                <i class="fa-solid fa-plus"></i> Tambah Baris Transaksi
            </button>

            <button class="btn-simpan-transaksi" style="width: auto; padding: 12px 36px; margin: 0;">
                Simpan Semua Transaksi
            </button>
        </div>
    </div>
</div>

<!-- MODAL IMPORT EXCEL -->
<div class="modal-overlay" id="importModal">
    <div class="modal-box">
        <h3 style="font-size: 18px; font-weight: 800; color: #111827; margin-bottom: 16px;">Import Excel Transaksi</h3>
        <p style="font-size: 13px; color: #6B7280; margin-bottom: 16px;">
            Pilih file template Excel (`.xls` / `.xlsx`) berisi daftar transaksi kas/bank.
        </p>
        <div style="margin-bottom: 16px;">
            <input type="file" class="input-gray" accept=".xls,.xlsx">
        </div>
        <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 24px;">
            <button type="button" style="background:#E5E7EB; border:none; padding:10px 18px; border-radius:8px; font-weight:600; cursor:pointer;" onclick="closeModal('importModal')">Batal</button>
            <button type="button" class="btn-import-excel" onclick="closeModal('importModal')">Upload & Import</button>
        </div>
    </div>
</div>

<script>
    // TAB SWITCHER FUNCTION
    function switchTab(type) {
        if (type === 'single') {
            document.getElementById('viewSingleInput').style.display = 'block';
            document.getElementById('viewBulkInput').style.display = 'none';
            document.getElementById('tabSingleBtn').classList.add('active');
            document.getElementById('tabBulkBtn').classList.remove('active');
        } else {
            document.getElementById('viewSingleInput').style.display = 'none';
            document.getElementById('viewBulkInput').style.display = 'block';
            document.getElementById('tabSingleBtn').classList.remove('active');
            document.getElementById('tabBulkBtn').classList.add('active');
        }
    }

    // TOGGLE REKENING BANK (VERSI SINGLE)
    function toggleRekeningBank(isBank) {
        const container = document.getElementById('rekeningContainer');
        container.style.display = isBank ? 'block' : 'none';
    }

    // FORMATTER RUPIAH
    function formatRupiah(input) {
        let value = input.value.replace(/[^0-9]/g, '');
        if (value) {
            input.value = 'Rp ' + parseInt(value, 10).toLocaleString('id-ID');
        } else {
            input.value = '';
        }
    }

    // TAMBAH BARIS TABEL (VERSI BULK)
    function addNewRow() {
        const tbody = document.getElementById('bulkTableBody');
        const rowCount = tbody.rows.length + 1;
        const defaultDate = document.getElementById('bulkDefaultDate').value;

        const newRow = `
            <tr>
                <td style="text-align: center; font-weight: 700;">${rowCount}</td>
                <td><input type="date" class="input-table-cell" value="${defaultDate}"></td>
                <td>
                    <select class="input-table-cell">
                        <option value="Kas">Buku Kas</option>
                        <option value="Bank BCA 1">BCA Yayasan (8730357878)</option>
                        <option value="Bank BCA 2">BCA Yayasan 2 (0947547333)</option>
                    </select>
                </td>
                <td>
                    <select class="input-table-cell">
                        <option value="Masuk">Uang Masuk</option>
                        <option value="Keluar">Uang Keluar</option>
                    </select>
                </td>
                <td>
                    <select class="input-table-cell">
                        <option value="1.110.110">1.110.110 - Kas besar YKA</option>
                        <option value="1.120.110">1.120.110 - BCA Yayasan</option>
                        <option value="5.100.000">5.100.000 - Beban Gaji</option>
                    </select>
                </td>
                <td><input type="text" class="input-table-cell" placeholder="Keterangan transaksi"></td>
                <td><input type="text" class="input-table-cell" placeholder="0" onkeyup="formatRupiah(this)"></td>
                <td style="text-align: center;">
                    <button class="btn-remove-row" onclick="removeRow(this)"><i class="fa-solid fa-xmark"></i></button>
                </td>
            </tr>
        `;
        tbody.insertAdjacentHTML('beforeend', newRow);
    }

    // HAPUS BARIS TABEL (VERSI BULK)
    function removeRow(btn) {
        const row = btn.closest('tr');
        const tbody = document.getElementById('bulkTableBody');
        if (tbody.rows.length > 1) {
            row.remove();
            // Re-index nomor baris
            Array.from(tbody.rows).forEach((r, idx) => {
                r.cells[0].innerText = idx + 1;
            });
        }
    }

    function openImportModal() {
        document.getElementById('importModal').classList.add('active');
    }

    function closeModal(modalId) {
        document.getElementById(modalId).classList.remove('active');
    }
</script>
@endsection