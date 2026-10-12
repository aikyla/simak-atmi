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
    .buku-table th { text-align: center; }
    .buku-table td:nth-child(1), .buku-table td:nth-child(2), .buku-table td:nth-child(3) { text-align: center; }
    .buku-table td:nth-child(5), .buku-table td:nth-child(6), .buku-table td:nth-child(7) { text-align: right; white-space: nowrap; }
    @media print {
        .print-toolbar, .layout-sidebar, .sidebar, header, nav { display: none !important; }
        .buku-card { border: 0; box-shadow: none; padding: 0; }
        body { background: #fff !important; }
        @page { size: landscape; margin: 12mm; }
    }
</style>
<div class="print-toolbar"><button type="button" onclick="window.print()">Cetak / Simpan PDF</button></div>
<div class="print-heading">
    <h1>{{ $account->nama_akun }}</h1>
    <p>{{ $periodLabel }}{{ $search !== '' ? ' · Pencarian: '.$search : '' }}</p>
</div>
<div class="buku-card">
    <table class="summary-table">
        <tr><td>Rekening</td><td>{{ $account->nama_akun }}</td></tr>
        <tr><td>Saldo Awal</td><td>Rp {{ number_format($openingBalance, 0, ',', '.') }}</td></tr>
        <tr><td>{{ $generalLedger ? 'Total Debit' : 'Total Uang Masuk' }}</td><td>Rp {{ number_format($totalIncome, 0, ',', '.') }}</td></tr>
        <tr><td>{{ $generalLedger ? 'Total Kredit' : 'Total Uang Keluar' }}</td><td>Rp {{ number_format($totalExpense, 0, ',', '.') }}</td></tr>
        <tr><td>Saldo saat ini</td><td><strong>Rp {{ number_format($currentBalance, 0, ',', '.') }}</strong></td></tr>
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
                    <td>{{ $transaction->debit ? 'Rp '.number_format($transaction->debit, 0, ',', '.') : '-' }}</td>
                    <td>{{ $transaction->credit ? 'Rp '.number_format($transaction->credit, 0, ',', '.') : '-' }}</td>
                    <td>Rp {{ number_format($transaction->balance, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center;">Tidak ada transaksi untuk periode dan pencarian ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<script>window.addEventListener('load', () => window.print());</script>
@endsection
