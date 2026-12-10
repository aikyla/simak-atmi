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

    .transaction-coa-search {
        position: relative;
        width: 100%;
    }

    .transaction-coa-search-input {
        width: 100%;
        min-height: 46px;
        padding: 12px 16px;
        border: 1px solid #E5E7EB;
        border-radius: 10px;
        color: #1F2937;
        background: #EFEFEF;
        font-size: 14px;
        outline: none;
    }

    .transaction-coa-search-input:focus {
        border-color: #09354C;
        background: #FFF;
    }

    .bulk-table .transaction-coa-search-input {
        min-height: 35px;
        padding: 8px;
        border-color: #D1D5DB;
        border-radius: 6px;
        background: #FFF;
        font-size: 12.5px;
    }

    .transaction-coa-options {
        position: fixed;
        z-index: 3001;
        display: none;
        max-height: 260px;
        overflow-y: auto;
        border: 1px solid #D1D5DB;
        border-radius: 8px;
        background: #FFF;
        box-shadow: 0 8px 20px rgba(0, 0, 0, .16);
    }

    .transaction-coa-options.is-open {
        display: block;
    }

    .transaction-coa-option {
        display: block;
        width: 100%;
        padding: 9px 12px;
        border: 0;
        background: #FFF;
        color: #1F2937;
        font-size: 13px;
        text-align: left;
        cursor: pointer;
    }

    .transaction-coa-option:hover,
    .transaction-coa-option.is-active {
        background: #EAF3F8;
    }

    .transaction-coa-empty {
        padding: 10px 12px;
        color: #6B7280;
        font-size: 13px;
    }

    .transaction-coa-native-select {
        display: none;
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
                <div class="transaction-coa-search">
                    <select class="input-gray transaction-counterpart-select" id="singleCounterpartId" name="transactions[0][counterpart_coa_id]" required>
                        <option value="">Ketik kode atau nama COA...</option>
                        @foreach ($counterpartAccounts as $counterpartAccount)
                            <option value="{{ $counterpartAccount->id_coa }}" @selected((string) old('transactions.0.counterpart_coa_id') === (string) $counterpartAccount->id_coa)>
                                {{ $counterpartAccount->kode_akun }} - {{ $counterpartAccount->nama_akun }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div id="singleCircularAccountError" class="field-error" hidden>Akun sumber dan akun lawan transaksi tidak boleh sama.</div>
                @error('transactions.0.counterpart_coa_id')<div class="field-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group-transaksi">
                <label class="form-label-transaksi" for="singleDescription">Deskripsi</label>
                <textarea class="input-gray" id="singleDescription" name="transactions[0][description]" rows="3" placeholder="Masukkan deskripsi" required>{{ old('transactions.0.description') }}</textarea>
            </div>

            <div class="form-group-transaksi">
                <label class="form-label-transaksi" for="singleBudgetItem">Pos anggaran / lini usaha</label>
                <select class="input-gray custom-select-arrow" id="singleBudgetItem" name="transactions[0][id_deskripsi]" data-old-value="{{ old('transactions.0.id_deskripsi') }}">
                    <option value="">Tidak dikaitkan ke pos anggaran</option>
                </select>
                <div class="helper-text" id="singleBudgetHelper">Pos menghubungkan realisasi ke lini usaha di Laporan Laba Rugi per lini dan Laporan Rekap RAB. Jurnal dan Laba Rugi Umum tetap mengikuti COA.</div>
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
            <select class="input-table-cell transaction-counterpart-select" data-field="counterpart_coa_id" required>
                <option value="">Ketik kode atau nama COA...</option>
            </select>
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

    let transactionCoaSearchSequence = 0;

    function initializeCoaSearch(select) {
        if (select.dataset.coaSearchReady === 'true') {
            return;
        }

        const wrapper = select.closest('.transaction-coa-search') || document.createElement('div');
        if (!select.closest('.transaction-coa-search')) {
            wrapper.className = 'transaction-coa-search';
            select.parentNode.insertBefore(wrapper, select);
            wrapper.append(select);
        }

        const input = document.createElement('input');
        const searchId = `transaction-coa-search-${++transactionCoaSearchSequence}`;
        input.type = 'search';
        input.className = 'transaction-coa-search-input';
        input.id = searchId;
        input.placeholder = 'Ketik kode atau nama COA...';
        input.autocomplete = 'off';
        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-autocomplete', 'list');
        input.setAttribute('aria-expanded', 'false');
        input.setAttribute('aria-label', 'Cari kode atau nama COA');
        input.required = select.required;
        if (select.id === 'singleCounterpartId') {
            input.id = 'singleCounterpartSearch';
        }

        const options = document.createElement('div');
        options.className = 'transaction-coa-options';
        options.setAttribute('role', 'listbox');
        wrapper.insertBefore(input, select);
        wrapper.insertBefore(options, select);
        select.classList.add('transaction-coa-native-select');
        select.required = false;
        select.dataset.coaSearchReady = 'true';
        input.value = select.selectedOptions[0]?.value ? select.selectedOptions[0].textContent.trim() : '';

        let activeIndex = -1;
        let filteredOptions = [];

        function positionOptions() {
            const rect = input.getBoundingClientRect();
            const availableBelow = window.innerHeight - rect.bottom - 8;
            const placeAbove = availableBelow < 150 && rect.top > availableBelow;
            const maxHeight = Math.max(100, Math.min(260, placeAbove ? rect.top - 8 : availableBelow));
            options.style.left = `${rect.left}px`;
            options.style.width = `${rect.width}px`;
            options.style.maxHeight = `${maxHeight}px`;
            options.style.top = placeAbove
                ? `${Math.max(8, rect.top - Math.min(260, maxHeight))}px`
                : `${rect.bottom}px`;
        }

        function closeOptions() {
            options.classList.remove('is-open');
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
            activeIndex = -1;
        }

        function selectOption(option) {
            select.value = option.value;
            input.value = option.textContent;
            input.setCustomValidity('');
            closeOptions();
            select.dispatchEvent(new Event('change', { bubbles: true }));
        }

        function renderOptions() {
            const keyword = input.value.trim().toLocaleLowerCase('id-ID');
            filteredOptions = Array.from(select.options)
                .filter(option => option.value !== '')
                .filter(option => option.textContent.trim().toLocaleLowerCase('id-ID').includes(keyword));
            options.replaceChildren();
            activeIndex = -1;

            if (filteredOptions.length === 0) {
                const empty = document.createElement('div');
                empty.className = 'transaction-coa-empty';
                empty.textContent = 'COA tidak ditemukan.';
                options.append(empty);
            } else {
                filteredOptions.forEach((option, index) => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'transaction-coa-option';
                    button.id = `${searchId}-option-${index}`;
                    button.setAttribute('role', 'option');
                    button.setAttribute('aria-selected', 'false');
                    button.textContent = option.textContent.trim();
                    button.addEventListener('mousedown', event => event.preventDefault());
                    button.addEventListener('click', () => selectOption(option));
                    options.append(button);
                });
            }

            positionOptions();
            options.classList.add('is-open');
            input.setAttribute('aria-expanded', 'true');
        }

        function setActiveOption(index) {
            const buttons = options.querySelectorAll('.transaction-coa-option');
            if (buttons.length === 0) {
                return;
            }
            activeIndex = (index + buttons.length) % buttons.length;
            buttons.forEach((button, buttonIndex) => {
                const isActive = buttonIndex === activeIndex;
                button.classList.toggle('is-active', isActive);
                button.setAttribute('aria-selected', String(isActive));
            });
            input.setAttribute('aria-activedescendant', buttons[activeIndex].id);
            buttons[activeIndex].scrollIntoView({ block: 'nearest' });
        }

        input.addEventListener('focus', renderOptions);
        input.addEventListener('input', () => {
            const selectedText = select.selectedOptions[0]?.textContent.trim() || '';
            if (input.value.trim() !== selectedText) {
                select.value = '';
                input.setCustomValidity(input.value.trim() ? 'Pilih COA dari daftar hasil pencarian.' : '');
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }
            renderOptions();
        });
        input.addEventListener('keydown', event => {
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                setActiveOption(activeIndex + 1);
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                setActiveOption(activeIndex < 0 ? filteredOptions.length - 1 : activeIndex - 1);
            } else if (event.key === 'Enter' && activeIndex >= 0) {
                event.preventDefault();
                selectOption(filteredOptions[activeIndex]);
            } else if (event.key === 'Escape') {
                closeOptions();
            }
        });
        input.addEventListener('blur', () => {
            window.setTimeout(closeOptions, 120);
        });
        select.addEventListener('change', () => {
            const selectedOption = select.selectedOptions[0];
            if (selectedOption?.value) {
                input.value = selectedOption.textContent.trim();
                input.setCustomValidity('');
            }
        });
    }

    document.querySelectorAll('.transaction-counterpart-select').forEach(initializeCoaSearch);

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
        if (event.target.id === 'singleSourceAccount' || event.target.id === 'singleCounterpartId') validateSingleAccountPair();
        if (event.target.matches('#bulkTableBody [data-field="source_coa_id"], #bulkTableBody [data-field="counterpart_coa_id"]')) validateBulkAccountPairs();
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
    });

    function updateBudgetOptions(select, type, counterpartCoaId = '') {
        const selected = select.value;
        const category = type === 'income' ? 'CASH_IN' : 'CASH_OUT';
        const categoryItems = transactionAccounts.budget.filter(item => item.category === category);
        const matchingItems = counterpartCoaId
            ? categoryItems.filter(item => String(item.coa) === String(counterpartCoaId))
            : categoryItems;
        select.replaceChildren(new Option(
            matchingItems.length > 1 ? 'Pilih pos anggaran / lini usaha' : 'Tidak dikaitkan',
            ''
        ));
        select.required = Boolean(counterpartCoaId && matchingItems.length > 1);
        const helper = select.id === 'singleBudgetItem' ? document.getElementById('singleBudgetHelper') : null;
        if (helper) {
            helper.textContent = !counterpartCoaId
                ? 'Pos menghubungkan realisasi ke lini usaha di Laporan Laba Rugi per lini dan Laporan Rekap RAB. Jurnal dan Laba Rugi Umum tetap mengikuti COA.'
                : matchingItems.length > 1
                    ? 'COA ini digunakan oleh beberapa pos/lini usaha. Pilih pos yang sesuai agar transaksi muncul pada laporan lini yang benar.'
                    : matchingItems.length === 0
                        ? 'COA ini belum memiliki pemetaan lini usaha. Tambahkan pemetaan di halaman Pemetaan COA & Lini Usaha.'
                        : 'Pos anggaran akan dipilih otomatis karena COA ini memiliki satu pemetaan lini usaha.';
        }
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
    singleSourceAccount.addEventListener('change', validateSingleAccountPair);
    singleCounterpartId.addEventListener('change', validateSingleAccountPair);
    singleForm.addEventListener('submit', event => {
        if (!validateSingleAccountPair()) event.preventDefault();
    });
    singleTypeInputs.forEach(input => input.addEventListener('change', () => updateBudgetOptions(singleBudget, input.value, singleCounterpartId.value)));
    updateBudgetOptions(singleBudget, document.querySelector('input[name="transactions[0][type]"]:checked').value, singleCounterpartId.value);
    const oldSingleBudget = singleBudget.dataset.oldValue;
    if (oldSingleBudget) singleBudget.value = oldSingleBudget;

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

        const counterpartSelect = row.querySelector('[data-field="counterpart_coa_id"]');
        transactionAccounts.counterpart.forEach(account => {
            counterpartSelect.add(new Option(account.label, account.id));
        });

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
        counterpartSelect.value = values.counterpart_coa_id || '';
        initializeCoaSearch(counterpartSelect);
        updateSourceSelect(sourceSelect, fundSelect.value, values.source_coa_id);
        fundSelect.addEventListener('change', () => updateSourceSelect(sourceSelect, fundSelect.value));
        typeSelect.addEventListener('change', () => updateBudgetOptions(budgetSelect, typeSelect.value, counterpartSelect.value));
        updateBudgetOptions(budgetSelect, typeSelect.value, counterpartSelect.value);
        budgetSelect.value = values.id_deskripsi || budgetSelect.value;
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
