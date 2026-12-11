@extends('layouts.app')

@section('title', 'Input Anggaran - SIMAK ATMI')

@section('content')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/css/tom-select.css">
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/js/tom-select.complete.min.js"></script>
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
    .btn-action-row [hidden] { display: none !important; }

    .btn-add-deskripsi {
        background-color: #09354C;
        color: #FFFFFF;
        border: none;
        padding: 10px 18px;
        border-radius: 10px;
        font-size: 13.5px;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: opacity 0.2s;
    }
    .btn-add-deskripsi:hover { opacity: 0.9; }

    .btn-import-excel {
        background-color: #21A366;
        color: #FFFFFF;
        border: none;
        padding: 10px 18px;
        border-radius: 10px;
        font-size: 13.5px;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    /* CARD CONTAINER UTAMA */
    .anggaran-card {
        background: #FFFFFF;
        border: 1px solid #D1D5DB;
        border-radius: 16px;
        padding: 24px;
        box-shadow: 2px 4px 10px 2px rgba(0, 0, 0, 0.12);
    }

    /* DROPDOWN PERIODE */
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
        min-width: 1120px;
        border-collapse: collapse;
        font-size: 13px;
    }

    .anggaran-table th {
        border: 1.5px solid #000000;
        padding: 10px;
        text-align: center;
        font-weight: 700;
        color: #111827;
        background-color: #FBAA19;
    }

    .anggaran-table th span.sub-header {
        display: block;
        font-size: 11px;
        font-weight: 600;
        color: #374151;
        margin-top: 2px;
    }

    .anggaran-table td {
        border: 1.5px solid #000000;
        padding: 8px 10px;
        color: #1F2937;
        vertical-align: middle;
    }

    .input-nominal {
        width: 100%;
        box-sizing: border-box;
        display: block;
        padding: 7px 8px;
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

    .category-header-row {
        background-color: #E5E7EB;
        font-weight: 800;
        color: #000000;
    }
    .category-header-row td { background-color: #E5E7EB; }

    .total-row {
        font-weight: 800;
        background-color: #CBD5E1;
    }
    .total-row td { background-color: #CBD5E1; }

    .saldo-akhir-row {
        font-weight: 800;
        background-color: #FBAA19;
    }
    .saldo-akhir-row td { background-color: #FBAA19; }
    .saldo-amount { color: #166534 !important; }
    .amount-negative { color: #DC2626 !important; font-weight: 800; }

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
    }

    .alert-success {
        background-color: #DEF7EC;
        color: #03543F;
        padding: 12px 16px;
        border-radius: 8px;
        margin-bottom: 20px;
        font-size: 14px;
        font-weight: 600;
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

    .alert-error {
        background-color: #FEE2E2;
        color: #991B1B;
        padding: 12px 16px;
        border-radius: 8px;
        margin-bottom: 20px;
        font-size: 14px;
        font-weight: 600;
    }

    /* TOMBOL AKSI DI BARIS TABEL */
    .btn-row-edit,
    .btn-row-delete,
    .btn-row-up,
    .btn-row-down {
        border: none;
        width: 30px;
        height: 30px;
        border-radius: 6px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 13px;
        margin-right: 4px;
        transition: opacity 0.2s;
    }
    .btn-row-edit {
        background-color: rgba(97, 168, 255, 0.21);
        color: #4649FF;
    }
    .btn-row-up,
    .btn-row-down {
        background-color: #F3F4F6;
        color: #09354C;
    }
    .btn-row-delete {
        background-color: rgba(251, 25, 25, 0.12);
        color: #FB1919;
    }
    .btn-row-edit:hover,
    .btn-row-delete:hover,
    .btn-row-up:hover,
    .btn-row-down:hover { opacity: 0.75; }
    .btn-row-up:disabled,
    .btn-row-down:disabled {
        opacity: 0.25;
        cursor: not-allowed;
    }

    /* MODAL */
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
        max-width: 500px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.2);
    }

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
        font-size: 16px;
        font-weight: 700;
        color: #000000;
        margin-bottom: 8px;
    }

    .delete-modal-hint {
        font-size: 13px;
        color: #6B7280;
        margin-bottom: 24px;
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

    .btn-modal-cancel-primary {
        background: #FFFFFF;
        border: 1.5px solid #074768;
        color: #074768;
        padding: 10px 32px;
        border-radius: 10px;
        font-size: 14px;
        font-weight: 700;
        cursor: pointer;
        width: 120px;
        transition: opacity 0.2s;
    }
    .btn-modal-cancel-primary:hover { opacity: 0.85; }

    .btn-modal-confirm-primary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-align: center;
        background: #074768;
        border: 1.5px solid #074768;
        color: #FFFFFF;
        padding: 10px 16px; 
        border-radius: 10px;
        font-size: 14px;
        font-weight: 700;
        cursor: pointer;
        min-width: 120px; 
        box-sizing: border-box; 
        transition: opacity 0.2s;
    }
    .btn-modal-confirm-primary:hover { opacity: 0.9; }
</style>

<!-- HEADER PAGE & TOMBOL DUA FITUR -->
@php
    $periodActionsDisabled = $periodLocked && auth()->user()->cannot('manage-period-lock');
    $showBudgetActions = ($cashInItems->isNotEmpty() || $cashOutItems->isNotEmpty())
        && auth()->user()->hasRole('Admin')
        && ! $periodActionsDisabled;
@endphp
<div class="header-section">
    <h1 class="page-title">Input Anggaran</h1>
    <div class="btn-action-row">
        @can('create-anggaran')
        <button type="button" class="btn-add-deskripsi" onclick="openDeskripsiModal('add')" @disabled($periodActionsDisabled)>
            <i class="fa-solid fa-plus"></i> Tambah Pos Kegiatan
        </button>
        <button type="button" class="btn-import-excel" style="background:#007B42;" onclick="document.getElementById('importExcelModal').classList.add('active')" @disabled($periodActionsDisabled) hidden>
            <i class="fa-solid fa-file-import"></i> Import Excel
        </button>
        <a href="{{ route('anggaran.template') }}" class="btn-import-excel" style="background:#09354C;" hidden>
            <i class="fa-solid fa-file-arrow-down"></i> Download Template
        </a>
        @endcan
    </div>
</div>

@if($periodActionsDisabled)
    <div class="period-lock-alert" role="status">
        <i class="fa-solid fa-lock"></i>
        Periode bulan ini telah dikunci oleh Admin, data tidak dapat ditambah atau diubah.
    </div>
@endif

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

@if(isset($errors) && $errors->any())
    <div class="alert-error">
        <i class="fa-solid fa-triangle-exclamation"></i>
        <strong>Gagal menyimpan, anggaran tidak tersimpan:</strong>
        <ul style="margin: 6px 0 0 18px; font-weight: 500;">
            @foreach($errors->all() as $pesan)
                <li>{{ $pesan }}</li>
            @endforeach
        </ul>
        <div style="font-size: 12px; margin-top: 6px; font-weight: 500;">Angka yang sudah Anda isi tidak hilang, kolom di bawah sudah dikembalikan. Perbaiki lalu klik Simpan lagi.</div>
    </div>
@endif

<div class="anggaran-card">
    <div style="display: flex; gap: 12px; margin-bottom: 20px; align-items: center;">
        <div style="width: 180px;">
            <select class="periode-select" style="width: 100%;" id="selectBulan" onchange="filterPeriode()">
                @for($b = 1; $b <= 12; $b++)
                    @php
                        $namaBulan = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
                    @endphp
                    <option value="{{ $b }}" {{ (int) $bulan === $b ? 'selected' : '' }}>
                        {{ $namaBulan[$b] }}
                    </option>
                @endfor
            </select>
        </div>

        <div style="width: 130px;">
            <select class="periode-select" style="width: 100%;" id="selectTahun" onchange="filterPeriode()">
                @for($y = (int)date('Y') - 3; $y <= (int)date('Y') + 5; $y++)
                    <option value="{{ $y }}" {{ (int) $tahun === $y ? 'selected' : '' }}>
                        {{ $y }}
                    </option>
                @endfor
            </select>
        </div>
    </div>

    <form action="{{ route('anggaran.deskripsi.urutan') }}" method="POST" id="formUrutan" style="display: none;">
        @csrf
        @method('PUT')
        <input type="hidden" name="id" id="urutanId">
        <input type="hidden" name="arah" id="urutanArah">
        <input type="hidden" name="tahun" value="{{ $tahun }}">
        <input type="hidden" name="bulan" value="{{ $bulan }}">
    </form>

    <form action="{{ route('anggaran.store') }}" method="POST" id="formAnggaran">
        @csrf
        <input type="hidden" name="tahun" value="{{ $tahun }}">
        <input type="hidden" name="bulan" value="{{ $bulan }}">

        <div class="table-container">
            <div style="margin-bottom: 12px; display: flex; align-items: center; gap: 10px;">
                <div style="position: relative; flex: 1; max-width: 380px;">
                    <i class="fa-solid fa-magnifying-glass" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #6B7280;"></i>
                    <input type="text" id="anggaranSearch" placeholder="Cari nama pos / kode COA..." autocomplete="off"
                        style="width: 100%; box-sizing: border-box; padding: 9px 12px 9px 34px; border: 1px solid #D1D5DB; border-radius: 8px; font-size: 13px;">
                </div>
                @can('create-anggaran')
                <button type="button" class="btn-add-deskripsi" style="background:#09354C;" onclick="copyPreviousMonthStructure()" @disabled($periodActionsDisabled)>
                    <i class="fa-solid fa-copy"></i> Salin Struktur Bulan Lalu
                </button>
                @endcan
            </div>
            <div class="scrollable-table-container" style="width: 100%; cursor: grab; overflow-x: auto; -webkit-overflow-scrolling: touch;">
            <table class="anggaran-table">
                <thead>
                    <tr>
                        <th style="width: 120px;">No. COA</th>
                        <th style="min-width: 260px;">Deskripsi / Pos Kegiatan Operasional</th>
                        <th style="width: 140px;">Minggu 1<span class="sub-header">Planing</span></th>
                        <th style="width: 140px;">Minggu 2<span class="sub-header">Planing</span></th>
                        <th style="width: 140px;">Minggu 3<span class="sub-header">Planing</span></th>
                        <th style="width: 140px;">Minggu 4<span class="sub-header">Planing</span></th>
                        @if ($showBudgetActions)
                            <th style="width: 150px;">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    <!-- PENERIMAAN UANG TUNAI (CASH-IN) -->
                    <tr class="category-header-row">
                        <td colspan="{{ $showBudgetActions ? 7 : 6 }}">PENERIMAAN UANG TUNAI (CASH-IN)</td>
                    </tr>
                    
                    @forelse($cashInItems as $item)
                        @php
                            $budgetId = $existingBudgets[$item->id_deskripsi]['id_budget'] ?? null;
                            $m1 = $existingBudgets[$item->id_deskripsi]['minggu_1'] ?? 0;
                            $m2 = $existingBudgets[$item->id_deskripsi]['minggu_2'] ?? 0;
                            $m3 = $existingBudgets[$item->id_deskripsi]['minggu_3'] ?? 0;
                            $m4 = $existingBudgets[$item->id_deskripsi]['minggu_4'] ?? 0;
                        @endphp
                        <tr class="budget-row" data-search="{{ strtolower(($item->coa->kode_akun ?? '') . ' ' . $item->nama_deskripsi . ' ' . ($item->coa->nama_akun ?? '')) }}">
                            <td style="text-align: center; font-weight: 700; color: #4B5563;">
                                {{ $item->coa->kode_akun ?? '-' }}
                            </td>
                            <td style="padding-left: 12px;">
                                <span style="font-weight: 700; color: #111827;">{{ $item->nama_deskripsi }}</span>
                                <div style="font-size: 11px; color: #074768; margin-top: 2px;">{{ $businessLines[$item->lini_usaha] ?? $businessLines[\App\Models\MasterDeskripsi::DEFAULT_BUSINESS_LINE] }}</div>
                                @if($item->coa)
                                    <div style="font-size: 11px; color: #6B7280; margin-top: 2px;">({{ $item->coa->nama_akun }})</div>
                                @endif
                            </td>
                            <td><input type="text" name="anggaran[{{ $item->id_deskripsi }}][minggu_1]" class="input-nominal in-m1" value="{{ old("anggaran.{$item->id_deskripsi}.minggu_1", number_format($m1, 0, ',', '.')) }}" oninput="formatAndCalculate(this)" @if($periodActionsDisabled) readonly @endif></td>
                            <td><input type="text" name="anggaran[{{ $item->id_deskripsi }}][minggu_2]" class="input-nominal in-m2" value="{{ old("anggaran.{$item->id_deskripsi}.minggu_2", number_format($m2, 0, ',', '.')) }}" oninput="formatAndCalculate(this)" @if($periodActionsDisabled) readonly @endif></td>
                            <td><input type="text" name="anggaran[{{ $item->id_deskripsi }}][minggu_3]" class="input-nominal in-m3" value="{{ old("anggaran.{$item->id_deskripsi}.minggu_3", number_format($m3, 0, ',', '.')) }}" oninput="formatAndCalculate(this)" @if($periodActionsDisabled) readonly @endif></td>
                            <td><input type="text" name="anggaran[{{ $item->id_deskripsi }}][minggu_4]" class="input-nominal in-m4" value="{{ old("anggaran.{$item->id_deskripsi}.minggu_4", number_format($m4, 0, ',', '.')) }}" oninput="formatAndCalculate(this)" @if($periodActionsDisabled) readonly @endif></td>
                            @if ($showBudgetActions)
                            <td style="text-align: center; white-space: nowrap;">
                                @can('manage-anggaran')
                                <button type="button" class="btn-row-edit" title="Edit Pos" onclick="openDeskripsiModal('edit', this)" @disabled($periodActionsDisabled)
                                    data-id="{{ $item->id_deskripsi }}"
                                    data-nama="{{ $item->nama_deskripsi }}"
                                    data-coa="{{ $item->id_coa }}"
                                    data-kategori="{{ $item->kategori }}"
                                    data-lini="{{ $item->lini_usaha }}">
                                    <i class="fa-regular fa-pen-to-square"></i>
                                </button>
                                <button type="button" class="btn-row-up" title="Naikkan Urutan" data-id="{{ $budgetId }}" onclick="submitUrutan(this.dataset.id, 'up')" @if($loop->first || $periodActionsDisabled || ! $budgetId) disabled @endif>
                                    <i class="fa-solid fa-arrow-up"></i>
                                </button>
                                <button type="button" class="btn-row-down" title="Turunkan Urutan" data-id="{{ $budgetId }}" onclick="submitUrutan(this.dataset.id, 'down')" @if($loop->last || $periodActionsDisabled || ! $budgetId) disabled @endif>
                                    <i class="fa-solid fa-arrow-down"></i>
                                </button>
                                @endcan
                                @can('delete-anggaran')
                                <button type="button" class="btn-row-delete" title="Hapus Pos" onclick="openDeleteDeskripsiModal('{{ route('anggaran.deskripsi.destroy', $item->id_deskripsi) }}', this.dataset.nama)" @disabled($periodActionsDisabled)
                                    data-nama="{{ $item->nama_deskripsi }}">
                                    <i class="fa-regular fa-trash-can"></i>
                                </button>
                                @endcan
                            </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $showBudgetActions ? 7 : 6 }}" style="text-align: center; color: #9CA3AF; font-style: italic;">Belum ada pos penerimaan (Cash-In).</td>
                        </tr>
                    @endforelse

                    <tr class="total-row">
                        <td colspan="2" style="text-align: right; padding-right: 16px;">TOTAL PENERIMAAN UANG TUNAI</td>
                        <td class="amount-cell" id="totInM1">Rp0</td>
                        <td class="amount-cell" id="totInM2">Rp0</td>
                        <td class="amount-cell" id="totInM3">Rp0</td>
                        <td class="amount-cell" id="totInM4">Rp0</td>
                        @if ($showBudgetActions)<td></td>@endif
                    </tr>

                    <!-- PENGELUARAN UANG TUNAI (CASH-OUT) -->
                    <tr class="category-header-row">
                        <td colspan="{{ $showBudgetActions ? 7 : 6 }}">PENGELUARAN UANG TUNAI (CASH-OUT)</td>
                    </tr>

                    @forelse($cashOutItems as $item)
                        @php
                            $budgetId = $existingBudgets[$item->id_deskripsi]['id_budget'] ?? null;
                            $m1 = $existingBudgets[$item->id_deskripsi]['minggu_1'] ?? 0;
                            $m2 = $existingBudgets[$item->id_deskripsi]['minggu_2'] ?? 0;
                            $m3 = $existingBudgets[$item->id_deskripsi]['minggu_3'] ?? 0;
                            $m4 = $existingBudgets[$item->id_deskripsi]['minggu_4'] ?? 0;
                        @endphp
                        <tr class="budget-row" data-search="{{ strtolower(($item->coa->kode_akun ?? '') . ' ' . $item->nama_deskripsi . ' ' . ($item->coa->nama_akun ?? '')) }}">
                            <td style="text-align: center; font-weight: 700; color: #4B5563;">
                                {{ $item->coa->kode_akun ?? '-' }}
                            </td>
                            <td style="padding-left: 12px;">
                                <span style="font-weight: 700; color: #111827;">{{ $item->nama_deskripsi }}</span>
                                <div style="font-size: 11px; color: #074768; margin-top: 2px;">{{ $businessLines[$item->lini_usaha] ?? $businessLines[\App\Models\MasterDeskripsi::DEFAULT_BUSINESS_LINE] }}</div>
                                @if($item->coa)
                                    <div style="font-size: 11px; color: #6B7280; margin-top: 2px;">({{ $item->coa->nama_akun }})</div>
                                @endif
                            </td>
                            <td><input type="text" name="anggaran[{{ $item->id_deskripsi }}][minggu_1]" class="input-nominal out-m1" value="{{ old("anggaran.{$item->id_deskripsi}.minggu_1", number_format($m1, 0, ',', '.')) }}" oninput="formatAndCalculate(this)" @if($periodActionsDisabled) readonly @endif></td>
                            <td><input type="text" name="anggaran[{{ $item->id_deskripsi }}][minggu_2]" class="input-nominal out-m2" value="{{ old("anggaran.{$item->id_deskripsi}.minggu_2", number_format($m2, 0, ',', '.')) }}" oninput="formatAndCalculate(this)" @if($periodActionsDisabled) readonly @endif></td>
                            <td><input type="text" name="anggaran[{{ $item->id_deskripsi }}][minggu_3]" class="input-nominal out-m3" value="{{ old("anggaran.{$item->id_deskripsi}.minggu_3", number_format($m3, 0, ',', '.')) }}" oninput="formatAndCalculate(this)" @if($periodActionsDisabled) readonly @endif></td>
                            <td><input type="text" name="anggaran[{{ $item->id_deskripsi }}][minggu_4]" class="input-nominal out-m4" value="{{ old("anggaran.{$item->id_deskripsi}.minggu_4", number_format($m4, 0, ',', '.')) }}" oninput="formatAndCalculate(this)" @if($periodActionsDisabled) readonly @endif></td>
                            @if ($showBudgetActions)
                            <td style="text-align: center; white-space: nowrap;">
                                @can('manage-anggaran')
                                <button type="button" class="btn-row-edit" title="Edit Pos" onclick="openDeskripsiModal('edit', this)" @disabled($periodActionsDisabled)
                                    data-id="{{ $item->id_deskripsi }}"
                                    data-nama="{{ $item->nama_deskripsi }}"
                                    data-coa="{{ $item->id_coa }}"
                                    data-kategori="{{ $item->kategori }}"
                                    data-lini="{{ $item->lini_usaha }}">
                                    <i class="fa-regular fa-pen-to-square"></i>
                                </button>
                                <button type="button" class="btn-row-up" title="Naikkan Urutan" data-id="{{ $budgetId }}" onclick="submitUrutan(this.dataset.id, 'up')" @if($loop->first || $periodActionsDisabled || ! $budgetId) disabled @endif>
                                    <i class="fa-solid fa-arrow-up"></i>
                                </button>
                                <button type="button" class="btn-row-down" title="Turunkan Urutan" data-id="{{ $budgetId }}" onclick="submitUrutan(this.dataset.id, 'down')" @if($loop->last || $periodActionsDisabled || ! $budgetId) disabled @endif>
                                    <i class="fa-solid fa-arrow-down"></i>
                                </button>
                                @endcan
                                @can('delete-anggaran')
                                <button type="button" class="btn-row-delete" title="Hapus Pos" onclick="openDeleteDeskripsiModal('{{ route('anggaran.deskripsi.destroy', $item->id_deskripsi) }}', this.dataset.nama)" @disabled($periodActionsDisabled)
                                    data-nama="{{ $item->nama_deskripsi }}">
                                    <i class="fa-regular fa-trash-can"></i>
                                </button>
                                @endcan
                            </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $showBudgetActions ? 7 : 6 }}" style="text-align: center; color: #9CA3AF; font-style: italic;">Belum ada pos pengeluaran (Cash-Out).</td>
                        </tr>
                    @endforelse

                    <tr class="total-row">
                        <td colspan="2" style="text-align: right; padding-right: 16px;">TOTAL PENGELUARAN UANG TUNAI</td>
                        <td class="amount-cell" id="totOutM1">Rp0</td>
                        <td class="amount-cell" id="totOutM2">Rp0</td>
                        <td class="amount-cell" id="totOutM3">Rp0</td>
                        <td class="amount-cell" id="totOutM4">Rp0</td>
                        @if ($showBudgetActions)<td></td>@endif
                    </tr>

                    <tr class="saldo-akhir-row">
                        <td colspan="2" style="text-align: right; padding-right: 16px;">SALDO AKHIR (CASH-IN MINUS CASH-OUT)</td>
                        <td class="amount-cell saldo-amount" id="saldoM1">Rp0</td>
                        <td class="amount-cell saldo-amount" id="saldoM2">Rp0</td>
                        <td class="amount-cell saldo-amount" id="saldoM3">Rp0</td>
                        <td class="amount-cell saldo-amount" id="saldoM4">Rp0</td>
                        @if ($showBudgetActions)<td></td>@endif
                    </tr>
                </tbody>
            </table>
            </div>
        </div>

        <div style="display: flex; justify-content: flex-end;">
            @can('create-anggaran')
            <button type="submit" class="btn-simpan-anggaran" @disabled($periodActionsDisabled)>Simpan Anggaran</button>
            @endcan
        </div>
    </form>
</div>

<!-- MODAL IMPORT EXCEL RAB MULTI-SHEET -->
@can('create-anggaran')
<div class="modal-overlay" id="importExcelModal">
    <div class="modal-box" style="max-width: 480px;">
        <h3 style="font-size: 18px; font-weight: 800; color: #111827; margin-bottom: 8px;" id="importModalTitle">Import Excel RAB</h3>
        <p style="font-size: 12.5px; color: #6B7280; margin-bottom: 16px; line-height: 1.5;">
            Unggah file Excel (.xlsx) dengan <strong>multi-sheet per bulan</strong> (contoh: sheet <em>Agustus</em>, <em>September</em>).
            Nama sheet otomatis menjadi bulan anggaran. Kolom wajib hanya <strong>Deskripsi/Pos Kegiatan</strong> dan nominal
            <strong>Minggu 1–4</strong> — kode COA tidak wajib (dicocokkan otomatis).
        </p>
        <form action="{{ route('anggaran.import') }}" method="POST" enctype="multipart/form-data" id="formImportExcel">
            @csrf
            <input type="hidden" name="tahun" value="{{ $tahun }}">
            <div style="margin-bottom: 14px;">
                <label style="display:block; font-size:12px; font-weight:700; margin-bottom:4px;">File Excel (.xlsx)</label>
                <input type="file" name="file" accept=".xlsx,.xls" class="input-nominal" style="text-align:left; width:100%; padding:8px;" required>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" class="btn-add-deskripsi" style="background:#E5E7EB; color:#374151;" onclick="document.getElementById('importExcelModal').classList.remove('active')">Batal</button>
                <button type="submit" class="btn-import-excel" style="background:#007B42;" @disabled($periodActionsDisabled)>
                    <i class="fa-solid fa-file-import"></i> Import Sekarang
                </button>
            </div>
        </form>
    </div>
</div>
@endcan

<!-- MODAL TAMBAH / EDIT DESKRIPSI -->
@can('create-anggaran')
<div class="modal-overlay" id="deskripsiModal">
    <div class="modal-box">
        <h3 style="font-size: 18px; font-weight: 800; color: #111827; margin-bottom: 16px;" id="deskripsiModalTitle">Tambah Pos Kegiatan Baru</h3>
        <form action="{{ route('anggaran.storeDeskripsi') }}" method="POST" id="formDeskripsi">
            @csrf
            <input type="hidden" name="_method" id="deskripsiMethod" value="POST">
            <input type="hidden" name="month" value="{{ $bulan }}">
            <input type="hidden" name="year" value="{{ $tahun }}">
            <input type="hidden" name="tahun" value="{{ $tahun }}">
            <input type="hidden" name="bulan" value="{{ $bulan }}">

            <div style="margin-bottom: 14px;">
                <label style="display:block; font-size:12px; font-weight:700; margin-bottom:4px;">Nama Pos Deskripsi Kegiatan</label>
                <input type="text" name="nama_deskripsi" id="inputNamaDeskripsi" class="input-nominal" style="text-align:left; width:100%; padding:8px;" placeholder="Contoh: Pengadaan Alat Praktik UPT" required>
            </div>

            <div style="margin-bottom: 14px;">
                <label style="display:block; font-size:12px; font-weight:700; margin-bottom:4px;">Pilih Akun (COA)</label>
                <select name="id_coa" id="inputIdCoa" class="input-nominal" style="text-align:left; width:100%; padding:8px;" required>
                    <option value="">-- Pilih COA Detail --</option>
                    @foreach($coas as $c)
                        <option value="{{ $c->id_coa }}" @selected(old('id_coa') == $c->id_coa)>{{ $c->kode_akun }} - {{ $c->nama_akun }}</option>
                    @endforeach
                </select>
            </div>

            <div style="margin-bottom: 20px;">
                <label style="display:block; font-size:12px; font-weight:700; margin-bottom:4px;">Kategori Aliran Kas</label>
                <select name="kategori" id="inputKategori" class="input-nominal" style="text-align:left; width:100%; padding:8px;" required>
                    <option value="CASH_IN">Cash-In (Penerimaan)</option>
                    <option value="CASH_OUT">Cash-Out (Pengeluaran)</option>
                </select>
            </div>

            <div style="margin-bottom: 20px;">
                <label style="display:block; font-size:12px; font-weight:700; margin-bottom:4px;">Lini Usaha</label>
                <select name="lini_usaha" id="inputLiniUsaha" class="input-nominal" style="text-align:left; width:100%; padding:8px;" required>
                    @foreach($businessLines as $lineCode => $lineLabel)
                        <option value="{{ $lineCode }}">{{ $lineLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" style="background:#E5E7EB; border:none; padding:10px 18px; border-radius:8px; font-weight:600; cursor:pointer;" onclick="closeModal('deskripsiModal')">Batal</button>
                <button type="submit" class="btn-add-deskripsi" @disabled($periodActionsDisabled)>Simpan Pos</button>
            </div>
        </form>
    </div>
</div>

@endcan

@can('delete-anggaran')
<div class="modal-overlay" id="deleteDeskripsiModal">
    <div class="delete-modal-box">
        <div class="delete-modal-text">Anda yakin akan menghapus pos ini?</div>
        <div class="delete-modal-hint">
            <strong id="deleteDeskripsiNama"></strong><br>
            Seluruh data anggaran pada pos ini untuk semua periode ikut terhapus.
        </div>
        <form id="formDeleteDeskripsi" method="POST" action="">
            @csrf
            @method('DELETE')
            <input type="hidden" name="tahun" value="{{ $tahun }}">
            <input type="hidden" name="bulan" value="{{ $bulan }}">
            <div class="delete-modal-actions">
                <button type="button" class="btn-modal-cancel" onclick="closeModal('deleteDeskripsiModal')">Batal</button>
                <button type="submit" class="btn-modal-delete">Hapus</button>
            </div>
        </form>
    </div>
</div>
@endcan

<!-- MODAL KONFIRMASI SALIN STRUKTUR BULAN LALU -->
@can('create-anggaran')
<div class="modal-overlay" id="copyStructureModal" role="dialog" aria-modal="true" aria-labelledby="copyStructureTitle">
    <div class="delete-modal-box">
        <div class="delete-modal-text" id="copyStructureTitle">Anda yakin akan menyalin struktur bulan lalu?</div>
        <div class="delete-modal-hint">
            <strong id="copyStructurePeriod"></strong><br>
            Seluruh pos kegiatan beserta nominalnya akan dimuat ke tabel periode ini.
        </div>
        <div class="delete-modal-actions">
            <button type="button" class="btn-modal-cancel-primary" onclick="closeCopyStructureModal()">Batal</button>
            <button type="button" class="btn-modal-confirm-primary" onclick="submitCopyStructureModal()">Konfirmasi</button>
        </div>
    </div>
</div>
@endcan

<script>
    function closeModal(modalId) { document.getElementById(modalId).classList.remove('active'); }

    const inputCoaSelector = new TomSelect('#inputIdCoa', {
        create: false,
        maxOptions: null,
        placeholder: 'Ketik kode atau nama COA...',
        searchField: ['text'],
    });

    function openDeskripsiModal(mode, el = null) {
        const form = document.getElementById('formDeskripsi');
        const methodInput = document.getElementById('deskripsiMethod');
        const title = document.getElementById('deskripsiModalTitle');
        const inputNama = document.getElementById('inputNamaDeskripsi');
        const inputKategori = document.getElementById('inputKategori');
        const inputLiniUsaha = document.getElementById('inputLiniUsaha');

        if (mode === 'edit' && el) {
            title.innerText = 'Edit Pos Kegiatan';
            form.action = `/anggaran/deskripsi/${el.dataset.id}`;
            methodInput.value = 'PUT';
            inputNama.value = el.dataset.nama;
            inputCoaSelector.setValue(el.dataset.coa || '');
            inputKategori.value = el.dataset.kategori;
            inputLiniUsaha.value = el.dataset.lini || 'EDUKASI';
        } else {
            title.innerText = 'Tambah Pos Kegiatan Baru';
            form.action = '{{ route('anggaran.storeDeskripsi') }}';
            methodInput.value = 'POST';
            inputNama.value = '';
            inputCoaSelector.clear();
            inputKategori.value = 'CASH_IN';
            inputLiniUsaha.value = 'EDUKASI';
        }

        document.getElementById('deskripsiModal').classList.add('active');
    }

    function openDeleteDeskripsiModal(actionUrl, nama) {
        document.getElementById('formDeleteDeskripsi').action = actionUrl;
        document.getElementById('deleteDeskripsiNama').innerText = nama;
        document.getElementById('deleteDeskripsiModal').classList.add('active');
    }

    function submitUrutan(id, arah) {
        document.getElementById('urutanId').value = id;
        document.getElementById('urutanArah').value = arah;
        document.getElementById('formUrutan').submit();
    }

    function filterPeriode() {
        const bln = document.getElementById('selectBulan').value;
        const thn = document.getElementById('selectTahun').value;
        window.location.href = `{{ route('anggaran.index') }}?tahun=${thn}&bulan=${bln}`;
    }
    function parseVal(str) { return !str ? 0 : parseFloat(str.replace(/\./g, '').replace(',', '.')) || 0; }
    function formatRupiah(num) {
        const rounded = Math.round(num);
        const formatted = Math.abs(rounded).toLocaleString('id-ID');
        return rounded < 0 ? `(Rp${formatted})` : `Rp${formatted}`;
    }
    function formatNominal(num) { return Math.round(num) > 0 ? Math.round(num).toLocaleString('id-ID') : '0'; }
    function setFormattedAmount(id, amount) {
        const element = document.getElementById(id);
        element.innerText = formatRupiah(amount);
        element.classList.toggle('amount-negative', amount < 0);
    }
    function formatAndCalculate(inputObj) {
        let raw = inputObj.value.replace(/\D/g, '');
        inputObj.value = raw ? parseInt(raw, 10).toLocaleString('id-ID') : '0';
        calculateTotals();
    }
    function sumClass(className) {
        let total = 0;
        document.querySelectorAll('.' + className).forEach(el => { total += parseVal(el.value); });
        return total;
    }
    function calculateTotals() {
        const inM1 = sumClass('in-m1'), inM2 = sumClass('in-m2'), inM3 = sumClass('in-m3'), inM4 = sumClass('in-m4');
        setFormattedAmount('totInM1', inM1);
        setFormattedAmount('totInM2', inM2);
        setFormattedAmount('totInM3', inM3);
        setFormattedAmount('totInM4', inM4);

        const outM1 = sumClass('out-m1'), outM2 = sumClass('out-m2'), outM3 = sumClass('out-m3'), outM4 = sumClass('out-m4');
        setFormattedAmount('totOutM1', outM1);
        setFormattedAmount('totOutM2', outM2);
        setFormattedAmount('totOutM3', outM3);
        setFormattedAmount('totOutM4', outM4);

        setFormattedAmount('saldoM1', inM1 - outM1);
        setFormattedAmount('saldoM2', inM2 - outM2);
        setFormattedAmount('saldoM3', inM3 - outM3);
        setFormattedAmount('saldoM4', inM4 - outM4);
    }
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('input[name^="anggaran["]').forEach(el => {
            el.value = formatNominal(parseVal(el.value));
        });
        calculateTotals();
    });

    document.getElementById('formAnggaran').addEventListener('submit', function(e) {
        const btn = this.querySelector('.btn-simpan-anggaran');
        btn.disabled = true;
        btn.innerText = 'Menyimpan...';
    });

    const searchInput = document.getElementById('anggaranSearch');
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const q = this.value.toLowerCase().trim();
            const rows = document.querySelectorAll('.anggaran-table tbody tr.budget-row');
            const categoryRows = document.querySelectorAll('.anggaran-table tbody tr.category-header-row');
            rows.forEach(function (row) {
                const haystack = row.getAttribute('data-search') || '';
                row.style.display = (!q || haystack.indexOf(q) !== -1) ? '' : 'none';
            });
            categoryRows.forEach(function (catRow) {
                let hasVisible = false;
                let next = catRow.nextElementSibling;
                while (next && !next.classList.contains('category-header-row')) {
                    if (next.classList.contains('budget-row') && next.style.display !== 'none') {
                        hasVisible = true;
                        break;
                    }
                    next = next.nextElementSibling;
                }
                catRow.style.display = hasVisible ? '' : 'none';
            });
        });
    }

    function getNominalGrid() {
        const rows = Array.from(document.querySelectorAll('.anggaran-table tbody tr.budget-row'))
            .filter(function (r) { return getComputedStyle(r).display !== 'none'; });
        return rows.map(function (row) {
            return Array.from(row.querySelectorAll('input.input-nominal'))
                .filter(function (inp) { return /minggu_[1-4]/.test(inp.name); });
        }).filter(function (cells) { return cells.length > 0; });
    }

    document.addEventListener('keydown', function (e) {
        const target = e.target;
        if (!target.matches || !target.matches('input.input-nominal[name*="minggu_"]')) return;
        if (e.altKey || e.ctrlKey || e.metaKey || e.shiftKey) return;

        const grid = getNominalGrid();
        let r = -1, c = -1;
        for (let i = 0; i < grid.length; i++) {
            const idx = grid[i].indexOf(target);
            if (idx !== -1) { r = i; c = idx; break; }
        }
        if (r === -1) return;

        let nr = r, nc = c;
        switch (e.key) {
            case 'ArrowUp':    nr = Math.max(0, r - 1); break;
            case 'ArrowDown':  nr = Math.min(grid.length - 1, r + 1); break;
            case 'ArrowLeft':  if (target.selectionStart === 0) nc = Math.max(0, c - 1); else return; break;
            case 'ArrowRight': if (target.selectionEnd === target.value.length) nc = Math.min(grid[r].length - 1, c + 1); else return; break;
            case 'Enter':      nr = Math.min(grid.length - 1, r + 1); break;
            default: return;
        }
        const dest = grid[nr] && grid[nr][nc];
        if (dest && !(nr === r && nc === c)) {
            e.preventDefault();
            dest.focus();
            if (typeof dest.select === 'function') dest.select();
        }
    });

    let copyStructureUrl = null;

    function copyPreviousMonthStructure() {
        const bulanSekarang = {{ (int) $bulan }};
        const tahun = {{ (int) $tahun }};
        let prevBulan = bulanSekarang - 1;
        let prevTahun = tahun;
        if (prevBulan < 1) { prevBulan = 12; prevTahun = tahun - 1; }

        document.getElementById('copyStructurePeriod').innerText =
            'Struktur pos kegiatan dari bulan ' + prevBulan + '/' + prevTahun + ' akan dimuat ke tabel periode ini.';

        copyStructureUrl = `{{ route('anggaran.index') }}?tahun=${tahun}&bulan=${bulanSekarang}&copy_from_bulan=${prevBulan}&copy_from_tahun=${prevTahun}`;

        document.getElementById('copyStructureModal').classList.add('active');
    }

    function closeCopyStructureModal() {
        document.getElementById('copyStructureModal').classList.remove('active');
        copyStructureUrl = null;
    }

    function submitCopyStructureModal() {
        if (copyStructureUrl) {
            window.location.href = copyStructureUrl;
        }
    }

    window.addEventListener('click', function(e) {
        if (e.target.classList.contains('modal-overlay')) {
            e.target.classList.remove('active');
        }
    });
</script>
@endsection