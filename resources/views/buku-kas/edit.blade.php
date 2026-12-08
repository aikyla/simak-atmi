@extends('layouts.app')

@section('title', 'Edit Transaksi - SIMAK ATMI')

@section('content')
<style>
    .edit-transaction-card {
        max-width: 850px;
        margin: 0 auto;
        padding: 36px;
        background: #FFF;
        border: 1px solid #D1D5DB;
        border-radius: 16px;
        box-shadow: 2px 4px 10px 2px rgba(0,0,0,.12);
    }
    .edit-transaction-title { font-size: 32px; font-weight: 800; color: #000; margin-bottom: 24px; }
    .edit-field { margin-bottom: 22px; }
    .edit-field label { display: block; margin-bottom: 10px; font-size: 15px; font-weight: 700; color: #000; }
    .edit-field input:not([type="radio"]), .edit-field select {
        width: 100%; padding: 12px 16px; background: #EFEFEF; border: 1px solid #E5E7EB;
        border-radius: 10px; font-size: 14px; color: #1F2937; outline: none;
    }
    .edit-field input:focus, .edit-field select:focus { border-color: #09354C; background: #FFF; }
    .edit-radio-group { display: flex; gap: 32px; align-items: center; }
    .edit-radio-option { display: flex; align-items: center; gap: 10px; font-size: 14px; font-weight: 600; }
    .edit-radio-option input { width: 18px; height: 18px; accent-color: #09354C; }
    .coa-search { position: relative; }
    .coa-search input { padding-right: 42px !important; }
    .coa-search i { position: absolute; right: 16px; top: 50%; transform: translateY(-50%); color: #4B5563; pointer-events: none; }
    .edit-actions { display: flex; justify-content: flex-end; gap: 12px; margin-top: 24px; }
    .edit-actions a, .edit-actions button { padding: 12px 24px; border-radius: 10px; font-size: 14px; font-weight: 700; text-decoration: none; cursor: pointer; }
    .edit-actions a { background: #E2E8F0; color: #4A5568; }
    .edit-actions button { background: #074768; color: #FFF; border: 0; }
</style>

@php
    $sourceDetail = $transaction->details->firstWhere('id_coa', $transaction->id_sumber_coa);
    $counterpartDetail = $transaction->details->first(fn ($detail) => (int) $detail->id_coa !== (int) $transaction->id_sumber_coa);
    $transactionType = ((float) ($sourceDetail?->debit ?? 0)) >= ((float) ($sourceDetail?->kredit ?? 0)) ? 'debit' : 'kredit';
    $amount = abs((float) ($sourceDetail?->debit ?? 0) - (float) ($sourceDetail?->kredit ?? 0));
    $fundType = $transaction->sumber_dana === 'kas' ? 'cash' : 'bank';
@endphp

<div class="edit-transaction-card">
    <h1 class="edit-transaction-title">Edit Transaksi {{ $fundType === 'cash' ? 'Buku Kas' : 'Buku Bank' }}</h1>
    @if($errors->any())
        <div class="alert-error" style="margin-bottom:20px;">{{ $errors->first() }}</div>
    @endif
    <form method="POST" action="{{ route('buku-kas.transactions.update', $transaction->id_transaksi) }}">
        @csrf
        @method('PUT')
        <input type="hidden" name="account" value="{{ $accountKey }}">
        <input type="hidden" name="month" value="{{ $month }}">
        <input type="hidden" name="year" value="{{ $year }}">
        <input type="hidden" name="q" value="{{ $search }}">
        <input type="hidden" name="source_coa_id" value="{{ $transaction->id_sumber_coa }}">
        <input type="hidden" name="type" value="{{ $transactionType }}">

        <div class="edit-field">
            <label for="editNoRef">No. Ref</label>
            <input id="editNoRef" type="text" name="no_ref" value="{{ $transaction->no_ref ?: 'TRX-'.str_pad((string) $transaction->id_transaksi, 6, '0', STR_PAD_LEFT) }}" maxlength="100" required>
        </div>
        <div class="edit-field">
            <label for="editDate">Tanggal Transaksi</label>
            <input id="editDate" type="date" name="transaction_date" value="{{ $transaction->tgl_transaksi->format('Y-m-d') }}" max="{{ date('Y-m-d') }}" required>
        </div>
        <div class="edit-field">
            <label>Kategori Sumber Dana</label>
            <div class="edit-radio-group">
                <label class="edit-radio-option"><input type="radio" name="fund_type" value="cash" @checked($fundType === 'cash')> Buku Kas</label>
                <label class="edit-radio-option"><input type="radio" name="fund_type" value="bank" @checked($fundType === 'bank')> Buku Bank</label>
            </div>
        </div>
        <div class="edit-field">
            <label for="editCoaSearch">COA Lawan Transaksi</label>
            <div class="coa-search">
                <input id="editCoaSearch" type="text" list="editCoaOptions" value="{{ $counterpart?->kode_akun }} - {{ $counterpart?->nama_akun }}" placeholder="Pilih / cari kode atau nama COA" autocomplete="off" required>
                <datalist id="editCoaOptions">
                    @foreach($coaOptions as $coa)
                        <option value="{{ $coa->kode_akun }} - {{ $coa->nama_akun }}" data-id="{{ $coa->id_coa }}"></option>
                    @endforeach
                </datalist>
                <input type="hidden" id="editCoaId" name="coa_id" value="{{ $counterpartDetail?->id_coa }}" required>
                <i class="fa-solid fa-magnifying-glass"></i>
            </div>
        </div>
        <div class="edit-field">
            <label for="editDescription">Deskripsi</label>
            <input id="editDescription" type="text" name="description" value="{{ $transaction->deskripsi }}" maxlength="2000" required>
        </div>
        <div class="edit-field">
            <label for="editBudget">Pos anggaran / lini usaha</label>
            <select id="editBudget" name="id_deskripsi">
                <option value="">Tidak dikaitkan ke pos anggaran</option>
                @foreach($budgetItems as $budget)
                    <option value="{{ $budget->id_deskripsi }}" @selected($transaction->id_deskripsi == $budget->id_deskripsi)>{{ $budget->nama_deskripsi }} · {{ \App\Models\MasterDeskripsi::BUSINESS_LINES[$budget->lini_usaha] ?? $budget->lini_usaha }}</option>
                @endforeach
            </select>
        </div>
        <div class="edit-field">
            <label for="editAmount">Nominal (Rp)</label>
            <input id="editAmount" type="text" name="amount" value="{{ number_format($amount, 0, ',', '.') }}" inputmode="numeric" required>
        </div>
        <div class="edit-actions">
            <a href="{{ route('buku-kas.index', ['account' => $accountKey, 'month' => $month, 'year' => $year, 'q' => $search]) }}">Batal</a>
            <button type="submit">Simpan</button>
        </div>
    </form>
</div>

<script>
    const coaOptions = @json($coaOptions->map(fn ($coa) => [
        'id' => (int) $coa->id_coa,
        'label' => $coa->kode_akun.' - '.$coa->nama_akun,
    ])->values());
    const coaInput = document.getElementById('editCoaSearch');
    const coaId = document.getElementById('editCoaId');
    const amountInput = document.getElementById('editAmount');

    function formatAmount(input) {
        const digits = input.value.replace(/\D/g, '');
        input.value = digits ? Number(digits).toLocaleString('id-ID') : '';
    }

    coaInput.addEventListener('input', function () {
        const selected = coaOptions.find(option => option.label === this.value);
        coaId.value = selected ? selected.id : '';
    });
    amountInput.addEventListener('input', () => formatAmount(amountInput));
    amountInput.form.addEventListener('submit', () => {
        amountInput.value = amountInput.value.replace(/\./g, '').replace(',', '') || '0';
    });
</script>
@endsection
