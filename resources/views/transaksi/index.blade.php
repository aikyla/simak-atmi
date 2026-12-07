@extends('layouts.app')

@section('title', 'Input Transaksi - SIMAK ATMI')

@section('content')
<style>
    .header-section { 
    margin-bottom: 24px; 
    }

    .page-title { 
    font-size: 32px; 
    font-weight: 800; 
    color: #000; 
    margin-bottom: 12px; 
    }

    .btn-action-row { 
    display: flex; 
    justify-content: flex-end; 
    gap: 16px; 
    align-items: center; 
    flex-wrap: wrap; 
    }

    .tab-switcher { 
    display: flex; 
    background: #E5E7EB; 
    padding: 4px; 
    border-radius: 12px; 
    gap: 4px; 
    }

    .tab-btn { 
    padding: 8px 18px; 
    border: 0; 
    background: transparent; 
    border-radius: 8px; 
    font-size: 13.5px; 
    font-weight: 700; 
    color: #4B5563; 
    cursor: pointer; 
    }

    .tab-btn.active { 
    background: #09354C; 
    color: #FFF; 
    box-shadow: 0 2px 6px rgba(0,0,0,.1); 
    }

    .btn-import-excel { 
    background: #21A366; 
    color: #FFF; 
    border: 0; 
    padding: 10px 20px; 
    border-radius: 10px; 
    font-size: 14px; 
    font-weight: 700; 
    cursor: pointer; 
    display: inline-flex; 
    align-items: center; 
    gap: 8px; 
    }

    .btn-import-excel:hover { 
    opacity: .9; 
    }

    .transaksi-card, .transaksi-card-full { 
    background: #FFF; 
    border: 1px solid #D1D5DB; 
    border-radius: 16px; 
    box-shadow: 2px 4px 10px 2px rgba(0,0,0,.12); 
    }

    .transaksi-card { 
    max-width: 850px; 
    margin: 0 auto; 
    padding: 36px; 
    }

    .transaksi-card-full { 
    width: 100%; 
    padding: 28px; 
    }

    .form-group-transaksi { 
    margin-bottom: 22px; 
    }

    .form-label-transaksi { 
    display: block; 
    font-size: 15px; 
    font-weight: 700; 
    color: #000; 
    margin-bottom: 10px; 
    }

    .input-gray { 
    width: 100%; 
    padding: 12px 16px; 
    background: #EFEFEF; 
    border: 1px solid #E5E7EB; 
    border-radius: 10px; 
    font-size: 14px; 
    color: #1F2937; 
    outline: none; 
    }

    .input-gray:focus, .input-table-cell:focus { 
    border-color: #09354C; 
    background: #FFF; 
    }

    select.input-gray { 
    padding-right: 42px; 
    cursor: pointer; 
    }

    .input-icon-wrapper select.input-gray { 
    height: 44px; 
    }

    .custom-select-arrow {
        appearance: none;
        -webkit-appearance: none;
        padding-right: 48px;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none' stroke='%234B5563' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m5 7 5 5 5-5'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 16px center;
        background-size: 20px 20px;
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
    }

    .radio-option input { 
    width: 18px; 
    height: 18px; 
    accent-color: #09354C; 
    }

    .input-icon-wrapper { 
    position: relative; 
}
    .input-icon-wrapper .icon-inside { 
    position: absolute; 
    right: 16px; 
    top: 50%; 
    transform: translateY(-50%); 
    color: #4B5563; 
    pointer-events: none; 
    }

    .btn-simpan-transaksi { 
    width: 100%; 
    background: #FBAA19; 
    color: #FFF; 
    border: 0; 
    padding: 14px; 
    border-radius: 25px; 
    font-size: 16px; 
    font-weight: 800; 
    cursor: pointer; 
    margin-top: 10px; 
    box-shadow: 0 4px 10px rgba(251,170,25,.3); 
    }
    .btn-simpan-transaksi:hover { 
    opacity: .9; 
    }

    .bulk-table { 
    width: 100%; 
    border-collapse: collapse; 
    font-size: 13px; 
    margin-bottom: 20px; 
    min-width: 1250px; 
    }

    .bulk-table th { 
    border: 1.5px solid #000; 
    padding: 10px; 
    text-align: center; 
    font-weight: 700; 
    background: #FFF; 
    }

    .bulk-table td { 
    border: 1.5px solid #000; 
    padding: 6px; 
    background: #FFF; 
    }

    .input-table-cell { 
    width: 100%; 
    min-width: 105px; 
    padding: 8px; 
    border: 1px solid #D1D5DB; 
    border-radius: 6px; 
    font-size: 12.5px; 
    outline: none; 
    }

    .search-cell { 
    position: relative; 
    }

    .search-cell input { 
    padding-right: 28px; 
    }

    .search-cell i { 
    position: absolute; 
    right: 10px; 
    top: 50%; 
    transform: translateY(-50%); 
    color: #4B5563; 
    pointer-events: none; 
    }

    .btn-add-row { 
    background: #074768; 
    color: #FFF; 
    border: 0; 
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
    background: rgba(255,107,107,.21); 
    color: #F10000; 
    border: 0; 
    width: 28px; 
    height: 28px; 
    border-radius: 6px; 
    cursor: pointer; 
    }

    .modal-overlay { 
    display: none; 
    position: fixed; 
    inset: 0;
    background: rgba(0,0,0,.4); 
    z-index: 3000; 
    align-items: center; 
    justify-content: center; 
    padding: 16px; 
    }

    .modal-overlay.active { 
    display: flex; 
    }

    .modal-box { 
    background: #FFF; 
    border-radius: 16px; 
    padding: 30px; 
    width: 100%; 
    max-width: 520px; 
    box-shadow: 0 10px 25px rgba(0,0,0,.2); 
    }

    .form-alert { 
    margin-bottom: 18px; 
    padding: 12px 16px; 
    border-radius: 8px; 
    color: #991B1B; 
    background: #FEE2E2; 
    border: 1px solid #FECACA; 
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
    .period-date-input.period-locked {
        border-color: #DC2626 !important;
        box-shadow: 0 0 0 1px #DC2626;
    }

    .success-alert { 
    color: #166534; 
    background: #DCFCE7; 
    border-color: #BBF7D0; 
    }

    .field-error { 
    color: #B91C1C; 
    font-size: 12px; 
    margin-top: 5px; 
    }

    .helper-text { 
    color: #6B7280; 
    font-size: 12px; 
    margin-top: 5px; 
    }

    @media (max-width: 760px) {
        .transaksi-card { 
            padding: 22px; 
        }

        .transaksi-card-full { 
            padding: 18px;
        }
        .btn-action-row { 
            justify-content: flex-start; 
        }
        .page-title { 
            font-size: 27px; 
        }
    }
</style>

@can('manage-transaksi')
@php
    $periodActionsDisabled = false;
@endphp
<div class="header-section">
    <h1 class="page-title">Input Transaksi</h1>
    <div class="btn-action-row">
        <div class="tab-switcher">
            <button type="button" class="tab-btn active" id="tabSingleBtn" onclick="switchTab('single')">Single Input</button>
            <button type="button" class="tab-btn" id="tabBulkBtn" onclick="switchTab('bulk')">Bulk Input (Tabel)</button>
        </div>
        <button type="button" class="btn-import-excel" onclick="openImportModal()" @disabled($periodActionsDisabled)>
            <i class="fa-solid fa-file-excel"></i> Import Excel
        </button>
    </div>
</div>

<div class="period-lock-alert" id="periodLockAlert" role="status" hidden>
        <i class="fa-solid fa-lock"></i>
        Periode bulan ini telah dikunci oleh Admin, data tidak dapat ditambah atau diubah.
</div>

@if(session('success'))
    <div class="form-alert success-alert" role="status">{{ session('success') }}</div>
@endif
@if($errors->any())
    <div class="form-alert" role="alert">
        <strong>Transaksi belum disimpan.</strong>
        <ul style="margin: 6px 0 0 20px;">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif

<div id="viewSingleInput">
    <div class="transaksi-card">
        <form action="{{ route('transaksi.store') }}" method="POST">
            @csrf
            <input type="hidden" name="input_mode" value="single">
            <div class="form-group-transaksi">
                <label class="form-label-transaksi" for="singleDate">Tanggal transaksi</label>
                <input type="date" class="input-gray period-date-input" id="singleDate" name="transactions[0][transaction_date]" value="{{ old('transactions.0.transaction_date', date('Y-m-d')) }}" max="{{ date('Y-m-d') }}" required>
            </div>

            <div class="form-group-transaksi">
                <label class="form-label-transaksi" for="singleNoRef">No. Ref</label>
                <input type="text" class="input-gray" id="singleNoRef" name="transactions[0][no_ref]" value="{{ old('transactions.0.no_ref') }}" maxlength="100" required>
            </div>

            <div class="form-group-transaksi">
                <span class="form-label-transaksi">Kategori Sumber Dana</span>
                <div class="radio-group">
                    <label class="radio-option"><input type="radio" name="transactions[0][fund_type]" value="cash" @checked(old('transactions.0.fund_type', 'cash') === 'cash')> Buku Kas</label>
                    <label class="radio-option"><input type="radio" name="transactions[0][fund_type]" value="bank" @checked(old('transactions.0.fund_type') === 'bank')> Buku Bank</label>
                </div>
            </div>

            <div class="form-group-transaksi">
                <label class="form-label-transaksi" for="singleSourceAccount">Sumber Kas / Rekening Bank</label>
                <select class="input-gray custom-select-arrow" id="singleSourceAccount" name="transactions[0][source_coa_id]" data-old-value="{{ old('transactions.0.source_coa_id') }}" required>
                    <option value="">Pilih akun sumber</option>
                </select>
                @error('transactions.0.source_coa_id')<div class="field-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group-transaksi">
                <span class="form-label-transaksi">Jenis Transaksi</span>
                <div class="radio-group">
                    <label class="radio-option"><input type="radio" name="transactions[0][type]" value="expense" @checked(old('transactions.0.type') === 'expense')> Uang Keluar</label>
                    <label class="radio-option"><input type="radio" name="transactions[0][type]" value="income" @checked(old('transactions.0.type', 'income') === 'income')> Uang Masuk</label>
                </div>
            </div>

            <div class="form-group-transaksi">
                <label class="form-label-transaksi" for="singleCounterpartSearch">Kode & Nama COA</label>
                <div class="input-icon-wrapper">
                    <input type="text" class="input-gray" id="singleCounterpartSearch" list="singleCounterpartOptions" placeholder="Pilih / cari kode atau nama COA" autocomplete="off" required style="padding-right:42px;">
                    <datalist id="singleCounterpartOptions"></datalist>
                    <input type="hidden" id="singleCounterpartId" name="transactions[0][counterpart_coa_id]" value="{{ old('transactions.0.counterpart_coa_id') }}">
                    <i class="fa-solid fa-magnifying-glass icon-inside"></i>
                </div>
                <div id="singleCircularAccountError" class="field-error" hidden>Akun sumber dan akun lawan transaksi tidak boleh sama.</div>
                @error('transactions.0.counterpart_coa_id')<div class="field-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group-transaksi">
                <label class="form-label-transaksi" for="singleDescription">Deskripsi</label>
                <textarea class="input-gray" id="singleDescription" name="transactions[0][description]" rows="3" placeholder="Masukkan deskripsi" required>{{ old('transactions.0.description') }}</textarea>
            </div>

            <div class="form-group-transaksi">
                <label class="form-label-transaksi" for="singleBudgetItem">Pos anggaran (opsional)</label>
                <select class="input-gray custom-select-arrow" id="singleBudgetItem" name="transactions[0][id_deskripsi]" data-old-value="{{ old('transactions.0.id_deskripsi') }}">
                    <option value="">Tidak dikaitkan ke pos anggaran</option>
                </select>
                <div class="helper-text">Pilih pos agar realisasi transaksi terpetakan pada lini usaha di Laporan Laba Rugi.</div>
            </div>

            <div class="form-group-transaksi">
                <label class="form-label-transaksi" for="singleAmount">Nominal Transaksi</label>
                <input type="text" class="input-gray" id="singleAmount" name="transactions[0][amount]" value="{{ old('transactions.0.amount') }}" placeholder="Rp 0" inputmode="numeric" required>
            </div>

            <button type="submit" class="btn-simpan-transaksi period-submit-button">Simpan Transaksi</button>
        </form>
    </div>
</div>

<div id="viewBulkInput" style="display:none;">
    <div class="transaksi-card-full">
        <form action="{{ route('transaksi.bulk') }}" method="POST" id="bulkForm">
            @csrf
            <input type="hidden" name="input_mode" value="bulk">
            <div class="scrollable-table-container" style="width: 100%; cursor: grab; overflow-x: auto; -webkit-overflow-scrolling: touch;">
                <table class="bulk-table">
                    <thead>
                        <tr>
                            <th style="width:50px;">No</th>
                            <th style="width:150px;">No. Ref</th>
                            <th style="width:140px;">Tanggal</th>
                            <th style="width:120px;">Sumber</th>
                            <th style="width:230px;">Sumber Kas / Rekening Bank</th>
                            <th style="width:130px;">Jenis</th>
                            <th style="width:240px;">Kode & Nama COA</th>
                            <th>Deskripsi</th>
                            <th style="width:200px;">Pos anggaran (opsional)</th>
                            <th style="width:150px;">Nominal (Rp)</th>
                            <th style="width:50px;">#</th>
                        </tr>
                    </thead>
                    <tbody id="bulkTableBody"></tbody>
                </table>
            </div>
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px;">
                <button type="button" class="btn-add-row" onclick="addNewRow()" @disabled($periodActionsDisabled)><i class="fa-solid fa-plus"></i> Tambah Baris Transaksi</button>
                <button type="submit" class="btn-simpan-transaksi period-submit-button" style="width:auto; padding:12px 36px; margin:0;">Simpan Semua Transaksi</button>
            </div>
        </form>
    </div>
</div>

<template id="bulkRowTemplate">
    <tr>
        <td data-row-number style="text-align:center; font-weight:700;"></td>
        <td><input type="text" class="input-table-cell" data-field="no_ref" maxlength="100" required></td>
        <td><input type="date" class="input-table-cell period-date-input" data-field="transaction_date" max="{{ date('Y-m-d') }}" required></td>
        <td>
            <select class="input-table-cell" data-field="fund_type">
                <option value="cash">Buku Kas</option>
                <option value="bank">Buku Bank</option>
            </select>
        </td>
        <td>
                <select class="input-table-cell" data-field="source_coa_id" required>
                    <option value="">Pilih akun sumber</option>
                </select>
        </td>
        <td>
            <select class="input-table-cell" data-field="type">
                <option value="income">Uang Masuk</option>
                <option value="expense">Uang Keluar</option>
            </select>
        </td>
        <td>
            <div class="search-cell">
                <input type="text" class="input-table-cell" data-search="counterpart" placeholder="Pilih / cari kode atau nama COA" autocomplete="off" required>
                <datalist></datalist>
                <input type="hidden" data-field="counterpart_coa_id">
                <i class="fa-solid fa-magnifying-glass"></i>
            </div>
        </td>
        <td><input type="text" class="input-table-cell" data-field="description" placeholder="Keterangan transaksi" maxlength="2000" required></td>
        <td><select class="input-table-cell" data-field="id_deskripsi"><option value="">Tidak dikaitkan</option></select></td>
        <td><input type="text" class="input-table-cell" data-field="amount" placeholder="0" inputmode="numeric" required></td>
        <td style="text-align:center;"><button type="button" class="btn-remove-row" data-remove-row aria-label="Hapus baris"><i class="fa-solid fa-xmark"></i></button></td>
    </tr>
</template>

<div class="modal-overlay" id="importModal" role="dialog" aria-modal="true" aria-labelledby="importModalTitle">
    <div class="modal-box">
        <h2 id="importModalTitle" style="font-size:18px; font-weight:800; color:#111827; margin-bottom:16px;">Import Excel Transaksi</h2>
        <p style="font-size:13px; color:#6B7280; margin-bottom:10px;">Unggah .xls, .xlsx, atau .csv. Baris pertama harus berisi judul kolom:</p>
        <p style="font-size:12px; color:#374151; margin-bottom:16px;">no ref, tanggal, sumber, kode coa sumber (akun kas/rekening bank sesuai sumber), jenis, kode coa lawan, deskripsi, nominal, pos anggaran (opsional; pos rab masih diterima)</p>
        <form action="{{ route('transaksi.import') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="input_mode" value="import">
            <input type="file" class="input-gray" name="file" accept=".xls,.xlsx,.csv" required>
            <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:24px;">
                <button type="button" style="background:#E5E7EB; border:0; padding:10px 18px; border-radius:8px; font-weight:600; cursor:pointer;" onclick="closeModal('importModal')">Batal</button>
                <button type="submit" class="btn-import-excel" @disabled($periodActionsDisabled)>Validasi & Import</button>
            </div>
        </form>
    </div>
</div>

@php
    $transactionBudgetOptions = $budgetItems->map(fn ($item) => [
        'id' => $item->id_deskripsi,
        'coa' => $item->id_coa,
        'label' => $item->nama_deskripsi,
        'category' => $item->kategori,
        'line' => $businessLines[$item->lini_usaha] ?? $businessLines[\App\Models\MasterDeskripsi::DEFAULT_BUSINESS_LINE],
    ])->values();
@endphp

<script>
    const transactionAccounts = {
        cashSource: @json($cashSourceAccounts->map(fn ($account) => ['id' => $account->id_coa, 'label' => $account->kode_akun.' - '.$account->nama_akun])->values()),
        bank: @json($bankAccounts->map(fn ($account) => ['id' => $account->id_coa, 'label' => $account->kode_akun.' - '.$account->nama_akun])->values()),
        counterpart: @json($counterpartAccounts->map(fn ($account) => ['id' => $account->id_coa, 'label' => $account->kode_akun.' - '.$account->nama_akun])->values()),
        budget: @json($transactionBudgetOptions)
    };

    const periodLockAlert = document.getElementById('periodLockAlert');
    const periodLockEndpoint = @json(route('transaksi.check-period-lock'));
    const today = @json(date('Y-m-d'));
    const singleForm = document.querySelector('#viewSingleInput form');
    const singleSubmitButton = singleForm.querySelector('.period-submit-button');
    const bulkSubmitButton = document.querySelector('#bulkForm .period-submit-button');
    let singlePeriodLocked = false;
    let bulkPeriodLocked = false;

    function updatePeriodLockAlert() {
        periodLockAlert.hidden = !(singlePeriodLocked || bulkPeriodLocked);
    }

    function periodFromInput(input) {
        if (!input?.value) return null;
        const date = new Date(`${input.value}T00:00:00`);
        if (Number.isNaN(date.getTime()) || date > new Date(`${today}T23:59:59`)) return null;
        return {
            month: date.getMonth() + 1,
            year: date.getFullYear(),
            key: `${date.getFullYear()}-${date.getMonth() + 1}`,
        };
    }

    async function isPeriodLocked(period) {
        const response = await fetch(
            `${periodLockEndpoint}?month=${period.month}&year=${period.year}`,
            { headers: { 'Accept': 'application/json' } }
        );
        if (!response.ok) throw new Error(`Pengecekan periode gagal (${response.status}).`);
        const result = await response.json();
        return result.locked === true;
    }

    function setSingleFormDisabled(disabled) {
        singleForm.querySelectorAll('input, select, textarea, button').forEach(element => {
            if (element !== document.getElementById('singleDate')) element.disabled = disabled;
        });
        singleSubmitButton.disabled = disabled;
    }

    async function checkSingleLock() {
        const period = periodFromInput(document.getElementById('singleDate'));
        if (!period) {
            singlePeriodLocked = false;
            setSingleFormDisabled(false);
            validateSingleAccountPair();
            updatePeriodLockAlert();
            return;
        }

        try {
            singlePeriodLocked = await isPeriodLocked(period);
        } catch (error) {
            console.error('Pengecekan periode Single gagal:', error);
            singlePeriodLocked = false;
        }
        setSingleFormDisabled(singlePeriodLocked);
        validateSingleAccountPair();
        updatePeriodLockAlert();
    }

    async function checkBulkLock() {
        const dateInputs = [...document.querySelectorAll('#bulkTableBody .period-date-input')];
        const periods = [...new Map(
            dateInputs.map(input => periodFromInput(input))
                .filter(Boolean)
                .map(period => [period.key, period])
        ).values()];
        const lockedPeriods = new Set();

        dateInputs.forEach(input => input.classList.remove('period-locked'));
        try {
            const results = await Promise.all(periods.map(async period => ({
                period,
                locked: await isPeriodLocked(period),
            })));
            results.filter(result => result.locked).forEach(result => lockedPeriods.add(result.period.key));
        } catch (error) {
            console.error('Pengecekan periode Bulk gagal:', error);
            bulkPeriodLocked = false;
            bulkSubmitButton.disabled = false;
            updatePeriodLockAlert();
            return;
        }

        dateInputs.forEach(input => {
            const period = periodFromInput(input);
            if (period && lockedPeriods.has(period.key)) input.classList.add('period-locked');
        });
        bulkPeriodLocked = lockedPeriods.size > 0;
        bulkSubmitButton.disabled = bulkPeriodLocked;
        updatePeriodLockAlert();
    }

    document.addEventListener('change', event => {
        if (event.target.id === 'singleDate') checkSingleLock();
        if (event.target.matches('#bulkTableBody .period-date-input')) checkBulkLock();
        if (event.target.id === 'singleSourceAccount' || event.target.id === 'singleCounterpartSearch') validateSingleAccountPair();
        if (event.target.matches('#bulkTableBody [data-field="source_coa_id"], #bulkTableBody [data-search="counterpart"]')) validateBulkAccountPairs();
        if (event.target.id === 'singleCounterpartId') {
            const type = document.querySelector('input[name="transactions[0][type]"]:checked').value;
            updateBudgetOptions(singleBudget, type, event.target.value);
        }
        if (event.target.matches('#bulkTableBody [data-field="counterpart_coa_id"]')) {
            const row = event.target.closest('tr');
            updateBudgetOptions(
                row.querySelector('[data-field="id_deskripsi"]'),
                row.querySelector('[data-field="type"]').value,
                event.target.value
            );
        }
    });
    document.addEventListener('input', event => {
        if (event.target.id === 'singleDate') checkSingleLock();
        if (event.target.matches('#bulkTableBody .period-date-input')) checkBulkLock();
        if (event.target.id === 'singleCounterpartSearch') validateSingleAccountPair();
        if (event.target.matches('#bulkTableBody [data-search="counterpart"]')) validateBulkAccountPairs();
    });

    function setDatalist(list, accounts) {
        list.replaceChildren();
        accounts.forEach(account => {
            const option = document.createElement('option');
            option.value = account.label;
            list.append(option);
        });
    }

    function bindAccountSearch(input, hidden, list, getAccounts) {
        const sync = () => {
            const match = getAccounts().find(account => account.label === input.value);
            hidden.value = match ? match.id : '';
            hidden.dispatchEvent(new Event('change', { bubbles: true }));
            if (input.id === 'singleCounterpartSearch') {
                validateSingleAccountPair();
            } else if (input.matches('[data-search="counterpart"]')) {
                validateBulkAccountPairs();
            }
        };
        input.addEventListener('input', () => {
            hidden.value = '';
            hidden.dispatchEvent(new Event('change', { bubbles: true }));
        });
        input.addEventListener('change', sync);
        input.addEventListener('blur', sync);
        setDatalist(list, getAccounts());
    }

    function updateBudgetOptions(select, type, counterpartCoaId = '') {
        const selected = select.value;
        select.replaceChildren(new Option('Tidak dikaitkan', ''));
        const category = type === 'income' ? 'CASH_IN' : 'CASH_OUT';
        const categoryItems = transactionAccounts.budget.filter(item => item.category === category);
        const matchingItems = counterpartCoaId
            ? categoryItems.filter(item => String(item.coa) === String(counterpartCoaId))
            : categoryItems;
        matchingItems.forEach(item => {
            select.add(new Option(`${item.label} · ${item.line}`, item.id));
        });
        if ([...select.options].some(option => option.value === selected)) {
            select.value = selected;
        } else if (counterpartCoaId && matchingItems.length === 1) {
            select.value = matchingItems[0].id;
        }
    }

    const singleSourceAccount = document.getElementById('singleSourceAccount');
    const singleCounterpartId = document.getElementById('singleCounterpartId');
    const singleCircularAccountError = document.getElementById('singleCircularAccountError');
    const singleBudget = document.getElementById('singleBudgetItem');
    const singleTypeInputs = document.querySelectorAll('input[name="transactions[0][type]"]');
    const fundInputs = document.querySelectorAll('input[name="transactions[0][fund_type]"]');

    function validateSingleAccountPair() {
        const sameAccount = singleSourceAccount.value !== ''
            && singleSourceAccount.value === singleCounterpartId.value;
        singleCircularAccountError.hidden = !sameAccount;
        singleSubmitButton.disabled = sameAccount || singlePeriodLocked;
        return !sameAccount;
    }

    function validateBulkAccountPairs() {
        let hasCircularAccount = false;
        document.querySelectorAll('#bulkTableBody tr').forEach(row => {
            const source = row.querySelector('[data-field="source_coa_id"]')?.value || '';
            const counterpart = row.querySelector('[data-field="counterpart_coa_id"]')?.value || '';
            const invalid = source !== '' && source === counterpart;
            row.classList.toggle('period-locked', invalid);
            hasCircularAccount = hasCircularAccount || invalid;
        });
        bulkSubmitButton.disabled = hasCircularAccount || bulkPeriodLocked;
        return !hasCircularAccount;
    }

    function sourceAccountsFor(fundType) {
        return fundType === 'bank' ? transactionAccounts.bank : transactionAccounts.cashSource;
    }

    function updateSourceSelect(select, fundType, selectedId = '') {
        select.replaceChildren(new Option('Pilih akun sumber', ''));
        sourceAccountsFor(fundType).forEach(account => {
            select.add(new Option(account.label, account.id));
        });
        if (selectedId && [...select.options].some(option => option.value === String(selectedId))) {
            select.value = String(selectedId);
        }
    }

    const oldSingleSourceAccount = singleSourceAccount.dataset.oldValue;
    updateSourceSelect(
        singleSourceAccount,
        document.querySelector('input[name="transactions[0][fund_type]"]:checked').value,
        oldSingleSourceAccount
    );
    fundInputs.forEach(input => input.addEventListener('change', () => {
        updateSourceSelect(singleSourceAccount, input.value);
    }));
    bindAccountSearch(
        document.getElementById('singleCounterpartSearch'),
        document.getElementById('singleCounterpartId'),
        document.getElementById('singleCounterpartOptions'),
        () => transactionAccounts.counterpart
    );
    singleSourceAccount.addEventListener('change', validateSingleAccountPair);
    singleCounterpartId.addEventListener('change', validateSingleAccountPair);
    singleForm.addEventListener('submit', event => {
        if (!validateSingleAccountPair()) event.preventDefault();
    });
    singleTypeInputs.forEach(input => input.addEventListener('change', () => updateBudgetOptions(singleBudget, input.value, singleCounterpartId.value)));
    updateBudgetOptions(singleBudget, document.querySelector('input[name="transactions[0][type]"]:checked').value, singleCounterpartId.value);
    const oldSingleBudget = singleBudget.dataset.oldValue;
    if (oldSingleBudget) singleBudget.value = oldSingleBudget;

    function restoreAccountSearch(input, hidden, accounts) {
        const match = accounts.find(account => String(account.id) === hidden.value);
        if (match) input.value = match.label;
    }
    restoreAccountSearch(
        document.getElementById('singleCounterpartSearch'),
        document.getElementById('singleCounterpartId'),
        transactionAccounts.counterpart
    );

    function formatAmount(input) {
        const digits = input.value.replace(/\D/g, '');
        input.value = digits ? 'Rp ' + Number(digits).toLocaleString('id-ID') : '';
    }

    document.getElementById('singleAmount').addEventListener('input', event => formatAmount(event.target));

    function switchTab(type) {
        const single = type === 'single';
        document.getElementById('viewSingleInput').style.display = single ? 'block' : 'none';
        document.getElementById('viewBulkInput').style.display = single ? 'none' : 'block';
        document.getElementById('tabSingleBtn').classList.toggle('active', single);
        document.getElementById('tabBulkBtn').classList.toggle('active', !single);
    }

    function initializeBulkRow(row, index, values = {}) {
        row.querySelector('[data-row-number]').textContent = index + 1;
        const fields = row.querySelectorAll('[data-field]');
        fields.forEach(field => { field.name = `transactions[${index}][${field.dataset.field}]`; });

        const sourceSelect = row.querySelector('[data-field="source_coa_id"]');

        const counterpartInput = row.querySelector('[data-search="counterpart"]');
        const counterpartHidden = row.querySelector('[data-field="counterpart_coa_id"]');
        const counterpartList = row.querySelector('td:nth-child(6) datalist');
        counterpartList.id = `bulkCounterpartList${index}`;
        counterpartInput.setAttribute('list', counterpartList.id);

        const fundSelect = row.querySelector('[data-field="fund_type"]');
        const typeSelect = row.querySelector('[data-field="type"]');
        const budgetSelect = row.querySelector('[data-field="id_deskripsi"]');
        fundSelect.value = values.fund_type || 'cash';
        typeSelect.value = values.type || 'income';
        const dateInput = row.querySelector('[data-field="transaction_date"]');
        dateInput.value = values.transaction_date || '';
        dateInput.max = today;
        row.querySelector('[data-field="description"]').value = values.description || '';
        row.querySelector('[data-field="amount"]').value = values.amount || '';
        counterpartHidden.value = values.counterpart_coa_id || '';
        bindAccountSearch(counterpartInput, counterpartHidden, counterpartList, () => transactionAccounts.counterpart);
        updateSourceSelect(sourceSelect, fundSelect.value, values.source_coa_id);
        fundSelect.addEventListener('change', () => updateSourceSelect(sourceSelect, fundSelect.value));
        typeSelect.addEventListener('change', () => updateBudgetOptions(budgetSelect, typeSelect.value, counterpartHidden.value));
        updateBudgetOptions(budgetSelect, typeSelect.value, counterpartHidden.value);
        budgetSelect.value = values.id_deskripsi || budgetSelect.value;
        restoreAccountSearch(counterpartInput, counterpartHidden, transactionAccounts.counterpart);
        row.querySelector('[data-field="amount"]').addEventListener('input', event => formatAmount(event.target));
        row.querySelector('[data-remove-row]').addEventListener('click', () => {
            if (document.querySelectorAll('#bulkTableBody tr').length > 1) {
                row.remove();
                renumberBulkRows();
            }
        });
    }

    function renumberBulkRows() {
        document.querySelectorAll('#bulkTableBody tr').forEach((row, index) => {
            row.querySelector('[data-row-number]').textContent = index + 1;
            row.querySelectorAll('[data-field]').forEach(field => {
                field.name = `transactions[${index}][${field.dataset.field}]`;
            });
        });
    }

    function addNewRow() {
        const template = document.getElementById('bulkRowTemplate');
        const row = template.content.firstElementChild.cloneNode(true);
        const body = document.getElementById('bulkTableBody');
        initializeBulkRow(row, body.rows.length);
        body.append(row);
    }

    document.getElementById('bulkForm').addEventListener('submit', event => {
        const rows = document.querySelectorAll('#bulkTableBody tr');
        if (rows.length === 0) {
            event.preventDefault();
            alert('Tambahkan minimal satu baris transaksi.');
        }
    });

    function openImportModal() { document.getElementById('importModal').classList.add('active'); }
    function closeModal(modalId) { document.getElementById(modalId).classList.remove('active'); }
    document.getElementById('importModal').addEventListener('click', event => {
        if (event.target.id === 'importModal') closeModal('importModal');
    });
    const oldMode = @json(old('input_mode'));
    const oldTransactions = oldMode === 'bulk' ? @json(old('transactions', [])) : [];
    if (oldTransactions.length) {
        oldTransactions.forEach((values, index) => {
            const row = document.getElementById('bulkRowTemplate').content.firstElementChild.cloneNode(true);
            initializeBulkRow(row, index, values);
            document.getElementById('bulkTableBody').append(row);
        });
    } else {
        addNewRow();
    }
    if (oldMode === 'bulk') switchTab('bulk');
    if (oldMode === 'import') openImportModal();
    window.addEventListener('load', () => {
        checkSingleLock();
        checkBulkLock();
    });
</script>
@else
<div class="header-section">
    <h1 class="page-title">Input Transaksi</h1>
    <p>Akses Anda hanya untuk melihat transaksi. Silakan buka <a href="{{ route('buku-kas.index') }}">Buku Kas &amp; Bank</a> untuk melihat catatan transaksi.</p>
</div>
@endcan
@endsection
