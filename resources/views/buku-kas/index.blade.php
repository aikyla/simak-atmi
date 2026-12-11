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

    /* TAB PILIHAN KAS & BANK */
    .sumber-dana-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 12px;
        margin-bottom: 24px;
    }

    .btn-sumber-dana {
        background: #FFFFFF;
        border: 1px solid #D1D5DB;
        border-radius: 12px;
        padding: 8px 12px;
        font-size: 12.5px;
        font-weight: 700;
        color: #374151;
        cursor: pointer;
        box-shadow: 2px 4px 8px rgba(0, 0, 0, 0.08);
        transition: all 0.2s ease;
        min-width: 0;
        max-width: 220px;
        width: 100%;
        text-align: center;
        text-decoration: none;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow-wrap: anywhere;
    }

    .btn-sumber-dana:hover {
        border-color: #074768;
    }

    /* STATUS AKTIF */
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

    /* TOMBOL CETAK PDF */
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

    /* TOMBOL EKSPOR EXCEL */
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

    /* FILTER BAR */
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
        background-color: #FBAA19;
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

    .text-red-600 { color: #DC2626 !important; }
    .btn-ledger-action {
        border: 0;
        border-radius: 6px;
        padding: 6px 8px;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    .btn-ledger-edit { background: #DBEAFE; color: #1D4ED8; }
    .btn-ledger-delete { background: #FEE2E2; color: #B91C1C; }
    .btn-ledger-action.btn-ledger-edit,
    .btn-ledger-action.btn-ledger-delete {
        width: 30px;
        height: 30px;
        padding: 0;
        border-radius: 6px;
        justify-content: center;
        font-size: 13px;
        margin-right: 4px;
    }
    .transaction-modal {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 3000;
        padding: 20px;
        background: rgba(17, 24, 39, 0.55);
        align-items: center;
        justify-content: center;
    }
    .transaction-modal.active { display: flex; }
    .transaction-modal-box {
        width: min(100%, 480px);
        padding: 24px;
        background: #FFFFFF;
        border-radius: 12px;
        box-shadow: 0 12px 32px rgba(0, 0, 0, 0.2);
    }
    .transaction-modal-box label {
        display: block;
        margin: 0 0 5px;
        font-size: 12px;
        font-weight: 700;
    }
    .transaction-modal-box input {
        width: 100%;
        margin-bottom: 14px;
        padding: 9px 10px;
        border: 1px solid #D1D5DB;
        border-radius: 7px;
    }
    .coa-searchable-select {
        position: relative;
        margin-bottom: 14px;
    }
    .coa-searchable-select input {
        margin-bottom: 0;
        padding-right: 40px;
    }
    .coa-searchable-select .search-icon {
        position: absolute;
        top: 11px;
        right: 12px;
        color: #4B5563;
        pointer-events: none;
    }
    .coa-searchable-options {
        position: absolute;
        top: calc(100% + 6px);
        left: 0;
        right: 0;
        z-index: 3200;
        display: none;
        max-height: 220px;
        overflow-y: auto;
        background: #FFFFFF;
        border: 1px solid #D1D5DB;
        border-radius: 10px;
        box-shadow: 0 10px 24px rgba(0, 0, 0, 0.16);
    }
    .coa-searchable-options.active {
        display: block;
    }
    .coa-searchable-option {
        padding: 10px 12px;
        cursor: pointer;
        font-size: 14px;
        color: #111827;
        border-bottom: 1px solid #F3F4F6;
    }
    .coa-searchable-option:last-child {
        border-bottom: 0;
    }
    .coa-searchable-option:hover,
    .coa-searchable-option.is-active {
        background: #F9FAFB;
    }
    .coa-searchable-empty {
        padding: 10px 12px;
        color: #6B7280;
        font-size: 13px;
    }
    .alert-success {
        margin-bottom: 18px;
        padding: 12px 16px;
        border-radius: 8px;
        background: #DEF7EC;
        color: #03543F;
        font-weight: 600;
    }

    @media print {
        .no-print { display: none !important; }
    }
    .deficit-badge {
        display: inline-block;
        margin-left: 8px;
        padding: 3px 8px;
        border-radius: 999px;
        background: #FEE2E2;
        color: #B91C1C;
        font-size: 11px;
        font-weight: 700;
        vertical-align: middle;
    }
    .pagination-links { margin-top: 16px; }
    .search-submit {
        border: 0;
        border-radius: 10px;
        background: #074768;
        color: #fff;
        font-weight: 700;
        padding: 10px 16px;
        cursor: pointer;
    }
    .summary-table td { padding: 5px 0; }
    .summary-table td.label { width: 190px; }
    .empty-state { text-align: center; color: #6B7280; padding: 28px !important; }
    .print-heading, .buku-table tfoot, .print-ledger-rows { display: none; }
    @media print {
        @page { size: landscape; margin: 12mm; }
        html, body {
            width: auto !important;
            min-height: 0 !important;
            height: auto !important;
            overflow: visible !important;
            background: #fff !important;
        }
        .topbar, .sidebar, .header-section, .action-export-row, .filter-bar,
        .pagination-container, .pagination-links, .print-heading-screen-only { display: none !important; }
        .app-body {
            display: block !important;
            width: auto !important;
            height: auto !important;
            padding: 0 !important;
            overflow: visible !important;
        }
        .main-content {
            display: block !important;
            width: auto !important;
            height: auto !important;
            overflow: visible !important;
            padding: 0 !important;
        }
        .print-heading {
            display: block !important;
            margin: 0 0 16px;
        }
        .print-heading h1 { margin: 0 0 4px; font-size: 22px; }
        .print-heading p { margin: 0; color: #4B5563; }
        .buku-card {
            width: 100% !important;
            border: 0 !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            padding: 0 !important;
        }
        .info-rekening-box { margin-bottom: 18px; }
        .table-container { width: 100% !important; overflow: visible !important; }
        .buku-table {
            width: 100% !important;
            border-collapse: collapse !important;
            font-size: 10px !important;
        }
        .buku-table th, .buku-table td {
            border: 1px solid #111 !important;
            padding: 6px !important;
        }
        .buku-table th {
            background-color: #FBAA19 !important;
            color: #000 !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .buku-table tbody.screen-ledger-rows { display: none !important; }
        .buku-table tbody.print-ledger-rows { display: table-row-group !important; }
        .buku-table tfoot { display: table-footer-group !important; }
        .buku-table tfoot td {
            background: #E5E7EB !important;
            color: #111 !important;
            font-weight: 800 !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .text-red-600 { color: #DC2626 !important; }
    }
</style>

@php
    $formatSaldo = fn ($amount) => $amount < 0
        ? '(Rp'.number_format(abs($amount), 0, ',', '.').')'
        : 'Rp'.number_format($amount, 0, ',', '.');
@endphp

<div class="header-section">
    <h1 class="page-title">{{ $generalLedger ? 'Buku Besar Akun' : 'Buku Kas & Bank' }}</h1>
    <div class="sumber-dana-grid">
        @foreach (collect([['key' => 'cash', 'name' => 'Buku Kas']])->concat(
            $bankAccounts->map(fn ($bank) => [
                'key' => (string) $bank->id_coa,
                'name' => $bank->nama_akun,
            ])
        ) as $book)
            <a class="btn-sumber-dana {{ $accountKey === $book['key'] ? 'active' : '' }}"
               href="{{ route('buku-kas.index', ['account' => $book['key'], 'month' => $month, 'year' => $year, 'q' => $search ?: null]) }}"
               @if ($accountKey === $book['key']) aria-current="page" @endif>
                {{ $book['name'] }}
            </a>
        @endforeach
    </div>
</div>

@if (session('success'))
    <div class="alert-success">{{ session('success') }}</div>
@endif
@if ($errors->has('error'))
    <div class="alert-error">{{ $errors->first('error') }}</div>
@endif

<div class="action-export-row">
    <button class="btn-cetak-pdf" type="button" onclick="window.print()">
        <i class="fa-solid fa-file-pdf"></i> Cetak PDF
    </button>
    <a class="btn-ekspor-excel" href="{{ route('buku-kas.export', request()->query()) }}">
        <i class="fa-solid fa-file-excel"></i> Ekspor Excel
    </a>
</div>

<div class="buku-card">
    <div class="print-heading">
        <h1>{{ $account->nama_akun }}</h1>
        <p>{{ $periodLabel }}{{ $search !== '' ? ' · Pencarian: '.$search : '' }}</p>
    </div>
    <form class="filter-bar" method="GET" action="{{ route('buku-kas.index') }}">
        @if ($generalLedger)
            <input type="hidden" name="coa_id" value="{{ $ledgerCoaId }}">
            <input class="periode-select" type="date" name="start_date" value="{{ $startDate }}" aria-label="Tanggal mulai">
            <input class="periode-select" type="date" name="end_date" value="{{ $endDate }}" aria-label="Tanggal akhir">
        @else
            <input type="hidden" name="account" value="{{ $accountKey }}">
            <select class="periode-select" name="month" aria-label="Bulan" onchange="this.form.submit()">
                @foreach (range(1, 12) as $monthOption)
                    <option value="{{ $monthOption }}" @selected($month === $monthOption)>
                        {{ $monthNames[$monthOption] }}
                    </option>
                @endforeach
            </select>
            <select class="periode-select" name="year" aria-label="Tahun" onchange="this.form.submit()">
                @foreach ($years as $yearOption)
                    <option value="{{ $yearOption }}" @selected($year === $yearOption)>{{ $yearOption }}</option>
                @endforeach
            </select>
        @endif
        <div class="search-box">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="search" name="q" value="{{ $search }}" class="search-input" placeholder="Cari deskripsi/no. ref">
        </div>
        <button type="submit" class="search-submit">Cari</button>
    </form>

    <div class="info-rekening-box">
        <h3 class="info-rekening-title">INFORMASI REKENING</h3>
        <div class="scrollable-table-container" style="width: 100%; cursor: grab; overflow-x: auto; -webkit-overflow-scrolling: touch;">
        <table class="info-table summary-table">
            <tr>
                <td class="label">Rekening</td>
                <td style="width: 15px;">:</td>
                <td style="font-weight: 700;">{{ $account->nama_akun }}</td>
            </tr>
            <tr>
                <td class="label">Saldo Awal</td>
                <td>:</td>
                <td>{{ $formatSaldo($openingBalance) }}</td>
            </tr>
            <tr>
                <td class="label">{{ $generalLedger ? 'Total Debit' : 'Total Uang Masuk' }}</td>
                <td>:</td>
                <td style="color: #059669; font-weight: 600;">Rp{{ number_format(abs($totalIncome), 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td class="label">{{ $generalLedger ? 'Total Kredit' : 'Total Uang Keluar' }}</td>
                <td>:</td>
                <td style="color: #DC2626; font-weight: 600;">Rp{{ number_format(abs($totalExpense), 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td class="label">Saldo saat ini</td>
                <td>:</td>
                <td class="font-weight-bold {{ $currentBalance < 0 ? 'text-red-600' : '' }}" style="font-weight: 800; font-size: 15px;">
                    {{ $formatSaldo($currentBalance) }}
                    @if ($currentBalance < 0)<span class="deficit-badge">Defisit</span>@endif
                </td>
            </tr>
        </table>
        </div>
    </div>

    <div class="table-container">
        @php
            $showTransactionActions = auth()->user()->hasRole('Admin')
                && $transactions->isNotEmpty();
            $ledgerColumnCount = $showTransactionActions ? 8 : 7;
        @endphp
        <div class="scrollable-table-container" style="width: 100%; cursor: grab; overflow-x: auto; -webkit-overflow-scrolling: touch;">
        <table class="buku-table">
            <thead>
                <tr>
                    <th style="width: 125px;">No. Ref</th>
                    <th style="width: 150px;">Tanggal</th>
                    <th style="width: 120px;">Kode COA</th>
                    <th>Deskripsi Transaksi</th>
                    <th style="width: 140px;">Debit</th>
                    <th style="width: 140px;">Kredit</th>
                    <th style="width: 150px;">Saldo</th>
                    @if ($showTransactionActions)
                        <th class="no-print" style="width: 145px;">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody class="screen-ledger-rows">
                @forelse ($transactions as $transaction)
                    <tr>
                        <td style="text-align: center;">{{ $transaction->reference }}</td>
                        <td style="text-align: center;">{{ $transaction->date }}</td>
                        <td style="text-align: center; font-weight: 600;">{{ $transaction->counterpartCode }}</td>
                        <td>{{ $transaction->description }}</td>
                        <td style="text-align: right;">{{ $transaction->debit ? 'Rp'.number_format(abs($transaction->debit), 0, ',', '.') : '-' }}</td>
                        <td style="text-align: right;">{{ $transaction->credit ? 'Rp'.number_format(abs($transaction->credit), 0, ',', '.') : '-' }}</td>
                        <td style="text-align: right; font-weight: 700;" class="{{ $transaction->balance < 0 ? 'text-red-600' : '' }}">{{ $formatSaldo($transaction->balance) }}</td>
                        @if ($showTransactionActions)
                            <td class="no-print" style="text-align: center; white-space: nowrap;">
                                @if ($transaction->transactionId !== null)
                                    <a class="btn-ledger-action btn-ledger-edit" title="Edit transaksi"
                                        href="{{ route('buku-kas.transactions.edit', $transaction->transactionId, false) }}?account={{ urlencode($accountKey) }}&month={{ $month }}&year={{ $year }}&q={{ urlencode($search) }}">
                                        <i class="fa-regular fa-pen-to-square"></i>
                                    </a>
                                    <form action="{{ route('buku-kas.transactions.destroy', $transaction->transactionId) }}" method="POST" style="display:inline" class="delete-transaction-form">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="account" value="{{ $accountKey }}">
                                        <input type="hidden" name="month" value="{{ $month }}">
                                        <input type="hidden" name="year" value="{{ $year }}">
                                        <input type="hidden" name="q" value="{{ $search }}">
                                        <button type="button" class="btn-ledger-action btn-ledger-delete" title="Hapus transaksi"
                                            onclick="openDeleteConfirm(this)" data-reference="{{ $transaction->reference }}">
                                            <i class="fa-regular fa-trash-can"></i>
                                        </button>
                                    </form>
                                @else
                                    -
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $ledgerColumnCount }}" class="empty-state">Tidak ada transaksi untuk periode dan pencarian ini.</td></tr>
                @endforelse
            </tbody>
            <tbody class="print-ledger-rows">
                @forelse ($printTransactions as $transaction)
                    <tr>
                        <td style="text-align: center;">{{ $transaction->reference }}</td>
                        <td style="text-align: center;">{{ $transaction->date }}</td>
                        <td style="text-align: center; font-weight: 600;">{{ $transaction->counterpartCode }}</td>
                        <td>{{ $transaction->description }}</td>
                        <td style="text-align: right;">{{ $transaction->debit ? 'Rp'.number_format(abs($transaction->debit), 0, ',', '.') : '-' }}</td>
                        <td style="text-align: right;">{{ $transaction->credit ? 'Rp'.number_format(abs($transaction->credit), 0, ',', '.') : '-' }}</td>
                        <td style="text-align: right; font-weight: 700;" class="{{ $transaction->balance < 0 ? 'text-red-600' : '' }}">{{ $formatSaldo($transaction->balance) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-state">Tidak ada transaksi untuk periode dan pencarian ini.</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4">TOTAL MUTASI PERIODE INI</td>
                    <td>Rp{{ number_format(abs($totalIncome), 0, ',', '.') }}</td>
                    <td>Rp{{ number_format(abs($totalExpense), 0, ',', '.') }}</td>
                    <td class="{{ $currentBalance < 0 ? 'text-red-600' : '' }}">{{ $formatSaldo($currentBalance) }}</td>
                    @if ($showTransactionActions)<td class="no-print"></td>@endif
                </tr>
            </tfoot>
        </table>
        </div>
    </div>

    <div class="pagination-container">
        <div>Menampilkan {{ $transactions->count() }} transaksi</div>
    </div>
</div>

@if ($showTransactionActions)
    <div class="transaction-modal" id="editTransactionModal" role="dialog" aria-modal="true" aria-labelledby="editTransactionTitle">
        <div class="transaction-modal-box">
            <h2 id="editTransactionTitle" style="font-size:18px; margin-bottom:16px;">Edit Transaksi {{ $accountKey === 'cash' ? 'Buku Kas' : 'Buku Bank' }}</h2>
            <form id="editTransactionForm" method="POST">
                @csrf
                @method('PUT')
                <input type="hidden" name="account" value="{{ $accountKey }}">
                <input type="hidden" name="month" value="{{ $month }}">
                <input type="hidden" name="year" value="{{ $year }}">
                <input type="hidden" name="q" value="{{ $search }}">
                <input type="hidden" name="type" id="editTransactionType">
                <input type="hidden" name="source_coa_id" id="editTransactionSourceCoaId">
                <label for="editTransactionNoRef">No. Ref</label>
                <input id="editTransactionNoRef" type="text" name="no_ref" maxlength="100" required>
                <label for="editTransactionDate">Tanggal</label>
                <input id="editTransactionDate" type="date" name="transaction_date" max="{{ date('Y-m-d') }}" required>
                <label>Kategori Sumber Dana</label>
                <div class="radio-group" style="margin-bottom: 12px;">
                    <label class="radio-option"><input type="radio" name="fund_type" value="cash" id="editFundCash"> Buku Kas</label>
                    <label class="radio-option"><input type="radio" name="fund_type" value="bank" id="editFundBank"> Buku Bank</label>
                </div>
                <label for="editTransactionDescription">Deskripsi</label>
                <input id="editTransactionDescription" type="text" name="description" maxlength="2000" required>
                <label for="editTransactionCoaSearchInput">COA Lawan Transaksi</label>
                <input type="hidden" name="coa_id" id="editTransactionCounterpartCoaId" required>
                <div class="coa-searchable-select">
                    <input id="editTransactionCoaSearchInput" type="text" placeholder="Pilih / cari kode atau nama COA" autocomplete="off" required>
                    <i class="fa-solid fa-magnifying-glass search-icon"></i>
                    <div id="editTransactionCoaOptions" class="coa-searchable-options" role="listbox"></div>
                </div>
                <label for="editTransactionBudget">Pos anggaran / lini usaha</label>
                <select id="editTransactionBudget" name="id_deskripsi" class="form-control">
                    <option value="">Tidak dikaitkan ke pos anggaran</option>
                    @foreach ($budgetItems as $budgetItem)
                        <option value="{{ $budgetItem->id_deskripsi }}" data-category="{{ $budgetItem->kategori }}" data-coa="{{ $budgetItem->id_coa }}">{{ $budgetItem->nama_deskripsi }} · {{ \App\Models\MasterDeskripsi::BUSINESS_LINES[$budgetItem->lini_usaha] ?? $budgetItem->lini_usaha }}</option>
                    @endforeach
                </select>
                <label for="editTransactionAmount">Nominal (Rp)</label>
                <input id="editTransactionAmount" type="text" name="amount" class="form-control" inputmode="numeric" autocomplete="off" required>
                <div style="display: flex; justify-content: flex-end; gap: 12px; margin-top: 24px; width: 100%;">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" onclick="closeTransactionModal()" style="background-color: #E2E8F0; color: #4A5568; border: none; padding: 8px 16px; border-radius: 6px; font-weight: 600; cursor: pointer;">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-primary" style="background-color: #074768; color: #FFFFFF; border: none; padding: 8px 16px; border-radius: 6px; font-weight: 600; cursor: pointer;">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
    <div class="transaction-modal" id="deleteTransactionModal" role="dialog" aria-modal="true" aria-labelledby="deleteTransactionTitle">
        <div class="transaction-modal-box" style="text-align: center;">
            <h2 id="deleteTransactionTitle" style="font-size:18px; margin-bottom:12px;">Anda yakin akan menghapus transaksi ini?</h2>
            <p style="font-size:13px; color:#6B7280; margin-bottom:24px;">
                <strong id="deleteTransactionReference"></strong><br>
                Tindakan ini tidak dapat dibatalkan.
            </p>
            <div style="display:flex; justify-content:center; gap:16px;">
                <button type="button" onclick="closeDeleteConfirm()"
                    style="background:#FFFFFF; color:#FB1919; border:1.5px solid #FB1919; padding:10px 32px; border-radius:8px; font-size:14px; font-weight:700; cursor:pointer; width:120px;">
                    Batal
                </button>
                <button type="button" onclick="submitDeleteConfirm()"
                    style="background:#FB1919; color:#FFFFFF; border:1.5px solid #FB1919; padding:10px 32px; border-radius:8px; font-size:14px; font-weight:700; cursor:pointer; width:120px;">
                    Hapus
                </button>
            </div>
        </div>
    </div>
    <script>
        const editTransactionCoaItems = @json($coaOptions->map(function ($coaOption) {
            return [
                'id' => (int) $coaOption->id_coa,
                'text' => $coaOption->kode_akun.' - '.$coaOption->nama_akun,
            ];
        })->values());

        function renderEditCoaOptions(keyword = '') {
            const optionsContainer = document.getElementById('editTransactionCoaOptions');
            const normalizedKeyword = keyword.toLowerCase().trim();
            const matches = editTransactionCoaItems.filter((item) => item.text.toLowerCase().includes(normalizedKeyword));
            if (matches.length === 0) {
                optionsContainer.innerHTML = '<div class="coa-searchable-empty">Data COA tidak ditemukan.</div>';
                optionsContainer.classList.add('active');
                return;
            }

            optionsContainer.innerHTML = matches.map((item) => (
                '<div class="coa-searchable-option" data-id="' + item.id + '">' + item.text + '</div>'
            )).join('');
            optionsContainer.classList.add('active');
        }

        function setSelectedEditCoa(id) {
            const selected = editTransactionCoaItems.find((item) => item.id === Number(id));
            document.getElementById('editTransactionCounterpartCoaId').value = selected ? selected.id : '';
            document.getElementById('editTransactionCoaSearchInput').value = selected ? selected.text : '';
        }

        function closeEditCoaOptions() {
            document.getElementById('editTransactionCoaOptions').classList.remove('active');
        }

        function formatRupiahInput(input) {
            const digits = input.value.replace(/\D/g, '');
            input.value = digits ? Number(digits).toLocaleString('id-ID') : '';
        }

        function openTransactionModal(button) {
            const form = document.getElementById('editTransactionForm');
            form.action = button.dataset.url;
            document.getElementById('editTransactionNoRef').value = button.dataset.reference || '';
            document.getElementById('editTransactionDate').value = button.dataset.date;
            document.getElementById('editFundCash').checked = button.dataset.fundType === 'cash';
            document.getElementById('editFundBank').checked = button.dataset.fundType === 'bank';
            document.getElementById('editTransactionBudget').value = button.dataset.budgetId || '';
            document.getElementById('editTransactionDescription').value = button.dataset.description;
            document.getElementById('editTransactionSourceCoaId').value = button.dataset.coaId;
            setSelectedEditCoa(button.dataset.counterpartId || '');
            closeEditCoaOptions();
            const amountInput = document.getElementById('editTransactionAmount');
            amountInput.value = button.dataset.amount || '';
            formatRupiahInput(amountInput);
            document.getElementById('editTransactionType').value = button.dataset.type;
            document.getElementById('editTransactionModal').classList.add('active');
        }
        document.getElementById('editTransactionCoaSearchInput').addEventListener('focus', function () {
            renderEditCoaOptions(this.value);
        });
        document.getElementById('editTransactionCoaSearchInput').addEventListener('input', function () {
            renderEditCoaOptions(this.value);
            document.getElementById('editTransactionCounterpartCoaId').value = '';
        });
        document.getElementById('editTransactionCoaOptions').addEventListener('click', function (event) {
            const option = event.target.closest('.coa-searchable-option');
            if (!option) {
                return;
            }
            setSelectedEditCoa(option.dataset.id);
            closeEditCoaOptions();
        });
        document.addEventListener('click', function (event) {
            if (!event.target.closest('.coa-searchable-select')) {
                closeEditCoaOptions();
            }
        });

        document.getElementById('editTransactionAmount').addEventListener('input', function () {
            formatRupiahInput(this);
        });

        document.getElementById('editTransactionForm').addEventListener('submit', function (event) {
            if (!document.getElementById('editTransactionCounterpartCoaId').value) {
                event.preventDefault();
                renderEditCoaOptions(document.getElementById('editTransactionCoaSearchInput').value);
                return;
            }
            const amountInput = document.getElementById('editTransactionAmount');
            amountInput.value = amountInput.value.replace(/\./g, '').replace(',', '.') || '0';
        });

        function closeTransactionModal() {
            document.getElementById('editTransactionModal').classList.remove('active');
        }

        let pendingDeleteForm = null;

        function openDeleteConfirm(button) {
            pendingDeleteForm = button.closest('form');
            document.getElementById('deleteTransactionReference').innerText = button.dataset.reference || '';
            document.getElementById('deleteTransactionModal').classList.add('active');
        }

        function closeDeleteConfirm() {
            document.getElementById('deleteTransactionModal').classList.remove('active');
            pendingDeleteForm = null;
        }

        function submitDeleteConfirm() {
            if (pendingDeleteForm) {
                pendingDeleteForm.submit();
            }
        }
    </script>
@endif
@endsection