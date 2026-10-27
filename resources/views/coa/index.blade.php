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
        text-decoration: none;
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

    .period-lock-alert {
        background-color: #FEF3C7;
        color: #92400E;
        padding: 12px 16px;
        border: 1px solid #FBAA19;
        border-radius: 8px;
        margin-bottom: 20px;
        font-size: 14px;
        font-weight: 600;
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
        background-color: #FBAA19;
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
        margin-bottom: 6px; 
    }
    .form-control { width: 100%; padding: 10px 12px; border: 1px solid #D1D5DB; border-radius: 8px; font-size: 13px; outline: none; }

    /* ALERT MESSAGES */
    .alert-success {
        background-color: #DEF7EC;
        color: #03543F;
        padding: 12px 16px;
        border-radius: 8px;
        margin-bottom: 20px;
        font-size: 14px;
        font-weight: 600;
    }

    .alert-error {
        background-color: #FDE8E8;
        color: #9B1C1C;
        padding: 12px 16px;
        border-radius: 8px;
        margin-bottom: 20px;
        font-size: 14px;
        font-weight: 600;
    }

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
        @can('manage-coa')
        <button class="btn-import-excel" onclick="openImportModal()">
            <i class="fa-solid fa-file-excel"></i> Import Excel
        </button>
        <button class="btn-add-coa" onclick="openFormModal('add')">
            <i class="fa-solid fa-circle-plus"></i> Tambah COA Baru
        </button>
        @endcan
        @can('edit-coa')
        <button type="submit" form="bulk-saldo-form" class="btn-add-coa" style="background-color: #09354C; border: none; border-radius: 8px; padding: 10px 16px;">
            <i class="fa-solid fa-floppy-disk"></i> Simpan Semua Saldo Awal
        </button>
        @endcan
    </div>
</div>

<!-- ALERT NOTIFIKASI BACKEND -->
@if(session('success'))
    <div class="alert-success">
        <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
    </div>
@endif

@if(session('error'))
    <div class="alert-error">
        <i class="fa-solid fa-circle-exclamation"></i> {{ session('error') }}
    </div>
@endif

<!-- FLOATING CARD -->
<div class="coa-card">
    <!-- FORM FILTER & SEARCH (GET) -->
    <form action="{{ route('coa.index') }}" method="GET" class="filter-bar">
        <div class="search-box">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" name="search" class="search-input" value="{{ request('search') }}" placeholder="Cari kode atau nama akun" onchange="this.form.submit()">
        </div>

        <div class="filter-dropdown-wrapper">
            <select name="tipe" class="btn-filter-target" onchange="this.form.submit()" style="outline: none;">
                <option value="">-- Semua Tipe --</option>
                <option value="ASSET" {{ request('tipe') == 'ASSET' ? 'selected' : '' }}>ASSET</option>
                <option value="LIABILITY" {{ request('tipe') == 'LIABILITY' ? 'selected' : '' }}>LIABILITY</option>
                <option value="EQUITY" {{ request('tipe') == 'EQUITY' ? 'selected' : '' }}>EQUITY</option>
                <option value="REVENUE" {{ request('tipe') == 'REVENUE' ? 'selected' : '' }}>REVENUE</option>
                <option value="EXPENSE" {{ request('tipe') == 'EXPENSE' ? 'selected' : '' }}>EXPENSE</option>
            </select>
        </div>
    </form>

    <!-- TABEL COA DINAMIS -->
    <div class="table-container">
        @can('edit-coa')
        <form id="bulk-saldo-form" method="POST" action="{{ route('coa.opening-balances') }}">
            @csrf
        @endcan
        <div style="width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch;">
        <table class="coa-table">
            <thead>
                <tr>
                    <th style="width: 160px;">Kode Akun</th>
                    <th>Nama Akun</th>
                    <th style="width: 150px;">Saldo Awal</th>
                    <th style="width: 140px;">Tipe Akun</th>
                    <th style="width: 140px;">Target Laporan</th>
                    <th style="width: 100px;">Sifat</th>
                    @if ($showCoaActions)
                    <th style="width: 100px; min-width: 120px; white-space: nowrap;">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($coas as $coa)
                    @php
                        $isHeader = is_null($coa->id_ortu) || $coa->children->isNotEmpty();
                        $firstDigit = substr(trim($coa->kode_akun), 0, 1);
                        $targetLaporan = in_array($firstDigit, ['1', '2', '3']) ? 'Neraca' : 'Laba Rugi';
                        $fontWeight = $isHeader ? 'font-weight: 800;' : '';
                        $paddingLeft = $isHeader ? 'padding-left: 14px;' : 'padding-left: 38px;';
                    @endphp
                    <tr>
                        <td style="{{ $fontWeight }} text-align: center;">
                            {{ $coa->kode_akun }}
                        </td>
                        <td style="{{ $fontWeight }} {{ $paddingLeft }}">
                            @if(!$isHeader) ↳ @endif {{ $coa->nama_akun }}
                        </td>
                        <td style="text-align: right;">
                            @if($isHeader)
                                Rp{{ number_format((float) $coa->opening_balance, 2, ',', '.') }}
                            @else
                                <input type="text"
                                    name="saldo_awal[{{ $coa->id_coa }}]"
                                    value="{{ number_format((float) $coa->opening_balance, 0, ',', '.') }}"
                                    class="form-control form-control-sm rupiah-bulk-input"
                                    style="max-width: 150px; margin: 0 auto; text-align: center; border: 1px solid #D1D5DB; @if(!auth()->user()->hasRole('Admin')) background-color: #F3F4F6; color: #6B7280; cursor: not-allowed; @endif"
                                    inputmode="numeric"
                                    @disabled(!auth()->user()->hasRole('Admin'))>
                            @endif
                        </td>
                        <td style="text-align: center;">{{ $coa->tipe_akun }}</td>
                        <td style="text-align: center;">{{ $targetLaporan }}</td>
                        <td style="text-align: center;">{{ $isHeader ? 'Header' : 'Detail' }}</td>
                        @if ($showCoaActions)
                        <td style="text-align: center; min-width: 120px; white-space: nowrap;">
                            @if(auth()->user()->hasRole('Admin'))
                            <button type="button" class="btn-action-edit" onclick="openFormModal('edit', '{{ $coa->id_coa }}', '{{ $coa->kode_akun }}', '{{ $coa->nama_akun }}', '{{ $coa->id_ortu }}', '{{ $coa->opening_balance }}')">
                                <i class="fa-regular fa-pen-to-square"></i>
                            </button>
                            <button type="button" class="btn-action-delete" onclick="openDeleteModal('{{ route('coa.destroy', $coa->id_coa) }}')">
                                <i class="fa-regular fa-trash-can"></i>
                            </button>
                            @endif
                        </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $showCoaActions ? 7 : 6 }}" style="text-align: center; padding: 20px;">Data Chart of Accounts tidak ditemukan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        </div>
        @can('edit-coa')
        </form>
        @endcan
        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 20px; font-size: 13px; color: #6B7280;">
            <div>
                Menampilkan <b>{{ $coas->firstItem() ?? 0 }}</b> sampai <b>{{ $coas->lastItem() ?? 0 }}</b> dari <b>{{ $coas->total() }}</b> akun
            </div>
            <div style="display: flex; gap: 8px;">
                @if ($coas->onFirstPage())
                    <span style="padding: 6px 12px; background: #F3F4F6; border-radius: 6px; color: #9CA3AF; cursor: not-allowed;">&laquo; Sebelumnya</span>
                @else
                    <a href="{{ $coas->previousPageUrl() }}" style="padding: 6px 12px; background: #FFFFFF; border: 1px solid #D1D5DB; border-radius: 6px; color: #374151; text-decoration: none; font-weight: 600;">&laquo; Sebelumnya</a>
                @endif
            
                @if ($coas->hasMorePages())
                    <a href="{{ $coas->nextPageUrl() }}" style="padding: 6px 12px; background: #FFFFFF; border: 1px solid #D1D5DB; border-radius: 6px; color: #374151; text-decoration: none; font-weight: 600;">Selanjutnya &raquo;</a>
                @else
                    <span style="padding: 6px 12px; background: #F3F4F6; border-radius: 6px; color: #9CA3AF; cursor: not-allowed;">Selanjutnya &raquo;</span>
                @endif
            </div>
        </div>
</div>

<!-- MODAL TAMBAH / EDIT COA -->
@can('manage-coa')
<div class="modal-overlay" id="formModal">
    <div class="modal-box">
        <h3 class="modal-title" id="formModalTitle">Tambah COA Baru</h3>
        
        <form id="coaForm" method="POST" action="{{ route('coa.store') }}">
            @csrf
            <input type="hidden" name="_method" id="formMethod" value="POST">

            <div class="form-group">
                <label>Kode Akun</label>
                <input type="text" name="kode_akun" id="inputKodeAkun" class="form-control" required placeholder="Contoh: 1.110.130">
            </div>

            <div class="form-group">
                <label>Nama Akun</label>
                <input type="text" name="nama_akun" id="inputNamaAkun" class="form-control" required placeholder="Masukkan nama akun">
            </div>

            <div class="form-group">
                <label>Saldo Awal</label>
                <input type="text" name="opening_balance" id="inputOpeningBalance" class="form-control" inputmode="numeric" value="0" placeholder="0">
            </div>

            <div class="form-group">
                <label>Akun Induk (Parent / Header)</label>
                <select name="id_ortu" id="selectIdOrtu" class="form-control">
                    <option value="">-- Tanpa Induk (Header Utama) --</option>
                    @foreach($parentAccounts as $parent)
                        <option value="{{ $parent->id_coa }}" class="parent-option-{{ $parent->id_coa }}">
                            {{ $parent->kode_akun }} - {{ $parent->nama_akun }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 24px;">
                <button type="button" class="btn-filter-target" onclick="closeModal('formModal')">Batal</button>
                <button type="submit" class="btn-simpan-coa">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL IMPORT EXCEL -->
<div class="modal-overlay" id="importModal">
    <div class="modal-box">
        <h3 class="modal-title">Import Data COA dari Excel</h3>
        <p style="font-size: 13px; color: #6B7280; margin-bottom: 16px;">
            Pilih file template Excel (`.xls` / `.xlsx`) berisi susunan Chart of Accounts Politeknik Industri ATMI.
        </p>
        <form action="{{ url('/coa/import') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="form-group">
                <input type="file" name="file" class="form-control" accept=".xls,.xlsx,.csv" required>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 24px;">
                <button type="button" class="btn-filter-target" onclick="closeModal('importModal')">Batal</button>
                <button type="submit" class="btn-import-excel">Upload & Import</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL WARNING HAPUS -->
@endcan
@can('delete-coa')
<div class="modal-overlay" id="deleteModal">
    <div class="delete-modal-box">
        <div class="delete-modal-text">
            Anda yakin akan menghapus CoA ini?
        </div>
        <form id="deleteForm" method="POST" action="">
            @csrf
            @method('DELETE')
            <div class="delete-modal-actions">
                <button type="button" class="btn-modal-cancel" onclick="closeModal('deleteModal')">Batal</button>
                <button type="submit" class="btn-modal-delete">Hapus</button>
            </div>
        </form>
    </div>
</div>
@endcan

<script>
    function toggleFilterDropdown(event) {
        event.stopPropagation();
        document.getElementById('filterPopup').classList.toggle('active');
    }

    function selectFilter(targetName) {
        document.getElementById('filterPopup').classList.remove('active');
    }

    function openFormModal(mode, id = '', kode = '', nama = '', idOrtu = '', openingBalance = '0') {
        const title = document.getElementById('formModalTitle');
        const form = document.getElementById('coaForm');
        const methodInput = document.getElementById('formMethod');
        const selectOrtu = document.getElementById('selectIdOrtu');

        Array.from(selectOrtu.options).forEach(opt => opt.style.display = 'block');

        if (mode === 'edit') {
            title.innerText = 'Edit COA';
            form.action = `/coa/${id}`;
            methodInput.value = 'PUT';
            document.getElementById('inputKodeAkun').value = kode;
            document.getElementById('inputNamaAkun').value = nama;
            document.getElementById('inputOpeningBalance').value = openingBalance || '0';
            selectOrtu.value = idOrtu || '';

            const currentOpt = selectOrtu.querySelector(`option[value="${id}"]`);
            if (currentOpt) currentOpt.style.display = 'none';
        } else {
            title.innerText = 'Tambah COA Baru';
            form.action = "{{ route('coa.store') }}";
            methodInput.value = 'POST';
            document.getElementById('inputKodeAkun').value = '';
            document.getElementById('inputNamaAkun').value = '';
            document.getElementById('inputOpeningBalance').value = '0';
            selectOrtu.value = '';
        }
        updateOpeningBalanceState();
        const openingBalanceInput = document.getElementById('inputOpeningBalance');
        if (!openingBalanceInput.disabled) {
            openingBalanceInput.value = Number(openingBalanceInput.value || 0).toLocaleString('id-ID');
        }
        document.getElementById('formModal').classList.add('active');
    }

    function updateOpeningBalanceState() {
        const openingBalance = document.getElementById('inputOpeningBalance');
        const isHeader = document.getElementById('selectIdOrtu').value === '';
        openingBalance.disabled = isHeader;
        openingBalance.readOnly = isHeader;
        if (isHeader) {
            openingBalance.value = '0';
        }
    }

    function formatOpeningBalance(input) {
        const digits = input.value.replace(/\D/g, '');
        input.value = digits ? Number(digits).toLocaleString('id-ID') : '0';
    }

    document.getElementById('selectIdOrtu').addEventListener('change', updateOpeningBalanceState);
    document.getElementById('inputOpeningBalance').addEventListener('input', function () {
        if (!this.disabled) {
            formatOpeningBalance(this);
        }
    });
    document.getElementById('coaForm').addEventListener('submit', function () {
        const openingBalance = document.getElementById('inputOpeningBalance');
        openingBalance.disabled = false;
        openingBalance.value = openingBalance.value.replace(/\./g, '').replace(',', '.') || '0';
    });

    document.querySelectorAll('.rupiah-bulk-input').forEach(function (input) {
        input.addEventListener('input', function () {
            const digits = this.value.replace(/\D/g, '');
            this.value = digits ? Number(digits).toLocaleString('id-ID') : '0';
        });
    });

    document.querySelectorAll('.rupiah-bulk-input').forEach(function (input) {
        input.addEventListener('keydown', function (event) {
            if (!['ArrowUp', 'ArrowDown', 'Enter'].includes(event.key)) {
                return;
            }

            const inputs = Array.from(document.querySelectorAll('.rupiah-bulk-input'));
            const currentIndex = inputs.indexOf(event.currentTarget);
            const direction = event.key === 'ArrowUp' ? -1 : 1;
            const nextIndex = currentIndex + direction;

            if (currentIndex === -1 || nextIndex < 0 || nextIndex >= inputs.length) {
                return;
            }

            event.preventDefault();
            inputs[nextIndex].focus();
            inputs[nextIndex].select();
        });
    });

    document.getElementById('bulk-saldo-form')?.addEventListener('submit', function () {
        this.querySelectorAll('.rupiah-bulk-input').forEach(function (input) {
            input.value = input.value.replace(/\./g, '').replace(',', '.') || '0';
        });
    });

    function openImportModal() {
        document.getElementById('importModal').classList.add('active');
    }

    function openDeleteModal(actionUrl) {
        document.getElementById('deleteForm').action = actionUrl;
        document.getElementById('deleteModal').classList.add('active');
    }

    function closeModal(modalId) {
        document.getElementById(modalId).classList.remove('active');
    }

    window.addEventListener('click', function(e) {
        if (e.target.classList.contains('modal-overlay')) {
            e.target.classList.remove('active');
        }
    });
</script>
@endsection