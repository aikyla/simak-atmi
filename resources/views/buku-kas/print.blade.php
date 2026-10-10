@extends('layouts.app')

@section('title', 'Cetak '.$account->nama_akun.' - '.$periodLabel)

@section('content')
<style>
    .print-toolbar { margin-bottom: 20px; text-align: right; }
    .print-toolbar button { padding: 10px 18px; border: 0; border-radius: 8px; background: #074768; color: #fff; font-weight: 700; cursor: pointer; }
    .print-heading { margin-bottom: 20px; }
    .print-heading h1 { margin: 0 0 6px; font-size: 24px; }
    .print-heading p { margin: 0; color: #4B5563; }
    .summary-table { margin-bottom: 22px; border-collapse: collapse; }
    .summary-table td { padding: 4px 12px 4px 0; }
    .summary-table td:first-child { min-width: 180px; font-weight: 600; }
    .buku-table { width: 100%; border-collapse: collapse; font-size: 12px; }
    .buku-table th, .buku-table td { border: 1px solid #111; padding: 7px; }
    .buku-table th {
        background-color: #FBAA19;
        color: #000;
        text-align: center;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    .buku-table td:nth-child(1), .buku-table td:nth-child(2), .buku-table td:nth-child(3) { text-align: center; }
    .buku-table td:nth-child(5), .buku-table td:nth-child(6), .buku-table td:nth-child(7) { text-align: right; white-space: nowrap; }
    .buku-table tfoot { font-weight: 800; background: #E5E7EB; }
    .text-red-600 { color: #DC2626 !important; }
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
    @media print {
        .print-toolbar, .layout-sidebar, .sidebar, header, nav { display: none !important; }
        .buku-card { border: 0; box-shadow: none; padding: 0; }
        body { background: #fff !important; }
        .buku-table th {
            background-color: #FBAA19 !important;
            color: #000 !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        @page { size: landscape; margin: 12mm; }
    }
</style>
@php
    $formatSaldo = fn ($amount) => $amount < 0
        ? '(Rp '.number_format(abs($amount), 0, ',', '.').')'
        : 'Rp '.number_format($amount, 0, ',', '.');
@endphp
<div class="print-toolbar"><button type="button" onclick="window.print()">Cetak / Simpan PDF</button></div>
<div class="print-heading">
    <h1>{{ $account->nama_akun }}</h1>
    <p>{{ $periodLabel }}{{ $search !== '' ? ' · Pencarian: '.$search : '' }}</p>
</div>
<div class="buku-card">
    <table class="summary-table">
        <tr><td>Rekening</td><td>{{ $account->nama_akun }}</td></tr>
        <tr><td>Saldo Awal</td><td>{{ $formatSaldo($openingBalance) }}</td></tr>
        <tr><td>{{ $generalLedger ? 'Total Debit' : 'Total Uang Masuk' }}</td><td>Rp {{ number_format(abs($totalIncome), 0, ',', '.') }}</td></tr>
        <tr><td>{{ $generalLedger ? 'Total Kredit' : 'Total Uang Keluar' }}</td><td>Rp {{ number_format(abs($totalExpense), 0, ',', '.') }}</td></tr>
        <tr>
            <td>Saldo saat ini</td>
            <td class="{{ $currentBalance < 0 ? 'text-red-600' : '' }}">
                <strong>{{ $formatSaldo($currentBalance) }}</strong>
                @if ($currentBalance < 0)<span class="deficit-badge">Defisit / Overdrawn</span>@endif
            </td>
        </tr>
    </table>
    <table class="buku-table">
        <thead>
            <tr><th>No. Ref</th><th>Tanggal</th><th>Kode COA</th><th>Deskripsi Transaksi</th><th>Debit</th><th>Kredit</th><th>Saldo</th></tr>
        </thead>
        <tbody>
            @forelse ($transactions as $transaction)
                <tr>
                    <td>{{ $transaction->reference }}</td>
                    <td>{{ $transaction->date }}</td>
                    <td>{{ $transaction->counterpartCode }}</td>
                    <td>{{ $transaction->description }}</td>
                    <td>{{ $transaction->debit ? 'Rp '.number_format(abs($transaction->debit), 0, ',', '.') : '-' }}</td>
                    <td>{{ $transaction->credit ? 'Rp '.number_format(abs($transaction->credit), 0, ',', '.') : '-' }}</td>
                    <td class="{{ $transaction->balance < 0 ? 'text-red-600' : '' }}">{{ $formatSaldo($transaction->balance) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center;">Tidak ada transaksi untuk periode dan pencarian ini.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="4">TOTAL MUTASI PERIODE INI</td>
                <td>Rp {{ number_format(abs($totalIncome), 0, ',', '.') }}</td>
                <td>Rp {{ number_format(abs($totalExpense), 0, ',', '.') }}</td>
                <td class="{{ $currentBalance < 0 ? 'text-red-600' : '' }}">{{ $formatSaldo($currentBalance) }}</td>
            </tr>
        </tfoot>
    </table>
</div>
<script>window.addEventListener('load', () => window.print());</script>
@endsection
