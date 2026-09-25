@extends('layouts.app')

@section('title', 'Input Anggaran - SIMAK ATMI')

@section('content')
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

    /* TOMBOL IMPORT EXCEL*/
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
    .anggaran-card {
        background: #FFFFFF;
        border: 1px solid #D1D5DB;
        border-radius: 16px;
        padding: 24px;
        box-shadow: 2px 4px 10px 2px rgba(0, 0, 0, 0.12);
    }

    /* DROPDOWN PERIODE */
    .periode-select-wrapper {
        margin-bottom: 20px;
        width: 240px;
    }

    .periode-select {
        width: 100%;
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
        border-collapse: collapse;
        font-size: 13.5px;
    }

    .anggaran-table th {
        border: 1.5px solid #000000;
        padding: 10px;
        text-align: center;
        font-weight: 700;
        color: #000000;
        background-color: #FFFFFF;
    }

    .anggaran-table th span.sub-header {
        display: block;
        font-size: 11px;
        font-weight: 500;
        color: #4B5563;
        margin-top: 2px;
    }

    .anggaran-table td {
        border: 1.5px solid #000000;
        padding: 8px 10px;
        color: #1F2937;
    }

    /* INPUT FIELD */
    .input-nominal {
        width: 100%;
        padding: 6px 8px;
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

    /* KATEGORI HEADER & TOTAL ROWS */
    .category-header-row {
        background-color: #F9FAFB;
        font-weight: 800;
        color: #000000;
    }

    .total-row {
        font-weight: 800;
        background-color: #FFFFFF;
    }

    .saldo-akhir-row {
        font-weight: 800;
        background-color: #FFFFFF;
    }

    /* TOMBOL SIMPAN */
    .btn-save-container {
        display: flex;
        justify-content: flex-end;
    }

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
        transition: opacity 0.2s;
    }
    .btn-simpan-anggaran:hover { opacity: 0.9; }

    /* IMPORT EXCEL */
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

<!-- HEADER PAGE & TOMBOL IMPORT -->
<div class="header-section">
    <h1 class="page-title">Input Anggaran</h1>
    <div class="btn-action-row">
        <button class="btn-import-excel" onclick="openImportModal()">
            <i class="fa-solid fa-file-excel"></i> Import Excel
        </button>
    </div>
</div>

<!-- CARD CONTAINING FORM ANGGARAN -->
<div class="anggaran-card">
    <!-- DROPDOWN PILIH PERIODE -->
    <div class="periode-filter-container" style="display: flex; gap: 12px; margin-bottom: 20px; align-items: center; z-index: 10; position: relative;">
        <!-- Dropdown Bulan -->
        <div style="width: 180px;">
            <select class="periode-select" id="selectBulan" onchange="filterPeriode()">
                @php
                    $bulanList = [
                        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                    ];
                @endphp
                @foreach($bulanList as $num => $name)
                    <option value="{{ $num }}" {{ (int)$bulan === $num ? 'selected' : '' }}>
                        {{ $name }}
                    </option>
                @endforeach
            </select>
        </div>
        <!-- Dropdown Tahun -->
        <div style="width: 130px;">
            <select class="periode-select" id="selectTahun" onchange="filterPeriode()">
                @php
                    $currentYr = (int)date('Y');
                    $startYr = $currentYr - 3;
                    $endYr = $currentYr + 5;
                @endphp
                @for($y = $startYr; $y <= $endYr; $y++)
                    <option value="{{ $y }}" {{ (int)$tahun === $y ? 'selected' : '' }}>
                        {{ $y }}
                    </option>
                @endfor
            </select>
        </div>
    </div>

    <!-- TABEL ANGGARAN MINGGUAN -->
    <form action="{{ route('anggaran.store') }}" method="POST" id="formAnggaran">
        @csrf
        <input type="hidden" name="tahun" value="{{ $tahun }}">
        <input type="hidden" name="bulan" value="{{ $bulan }}">

        <div class="table-container">
            <table class="anggaran-table">
                <thead>
                    <tr>
                        <th style="min-width: 280px; text-align: center;">COA</th>
                        <th style="width: 160px;">Minggu 1<span class="sub-header">Planing</span></th>
                        <th style="width: 160px;">Minggu 2<span class="sub-header">Planing</span></th>
                        <th style="width: 160px;">Minggu 3<span class="sub-header">Planing</span></th>
                        <th style="width: 160px;">Minggu 4<span class="sub-header">Planing</span></th>
                    </tr>
                </thead>
                <tbody>
                    <!-- ================= PENERIMAAN UANG TUNAI (CASH-IN) ================= -->
                    <tr class="category-header-row">
                        <td colspan="5">Penerimaan Uang Tunai (Cash-In)</td>
                    </tr>

                    @php $hasRevenue = false; @endphp
                    @foreach($coas as $coa)
                        @php
                            $tipeUpper = strtoupper($coa->tipe_akun ?? '');
                            $firstDigit = substr($coa->kode_akun ?? '', 0, 1);
                            $isRevenue = ($tipeUpper === 'REVENUE' || $tipeUpper === 'INCOME' || $firstDigit === '4');
                        @endphp

                        @if($isRevenue)
                            @php 
                                $hasRevenue = true;
                                $vals = $existingBudgets[$coa->id_coa] ?? [];
                            @endphp
                            <tr>
                                <td style="padding-left: 24px;">{{ $coa->kode_akun }} - {{ $coa->nama_akun }}</td>
                                <td><input type="text" name="anggaran[{{ $coa->id_coa }}][minggu_1]" class="input-nominal in-m1" value="{{ number_format($vals['minggu_1'] ?? 0, 0, ',', '.') }}" onkeyup="formatAndCalculate(this)"></td>
                                <td><input type="text" name="anggaran[{{ $coa->id_coa }}][minggu_2]" class="input-nominal in-m2" value="{{ number_format($vals['minggu_2'] ?? 0, 0, ',', '.') }}" onkeyup="formatAndCalculate(this)"></td>
                                <td><input type="text" name="anggaran[{{ $coa->id_coa }}][minggu_3]" class="input-nominal in-m3" value="{{ number_format($vals['minggu_3'] ?? 0, 0, ',', '.') }}" onkeyup="formatAndCalculate(this)"></td>
                                <td><input type="text" name="anggaran[{{ $coa->id_coa }}][minggu_4]" class="input-nominal in-m4" value="{{ number_format($vals['minggu_4'] ?? 0, 0, ',', '.') }}" onkeyup="formatAndCalculate(this)"></td>
                            </tr>
                        @endif
                    @endforeach

                    @if(!$hasRevenue)
                        <tr>
                            <td colspan="5" style="text-align: center; color: #9CA3AF; font-style: italic;">Tidak ada COA Penerimaan (Revenue) detail.</td>
                        </tr>
                    @endif

                    <!-- REKAP TOTAL PENERIMAAN -->
                    <tr class="total-row">
                        <td>TOTAL PENERIMAAN UANG TUNAI</td>
                        <td style="text-align: right; padding-right: 12px;" id="totInM1">Rp0</td>
                        <td style="text-align: right; padding-right: 12px;" id="totInM2">Rp0</td>
                        <td style="text-align: right; padding-right: 12px;" id="totInM3">Rp0</td>
                        <td style="text-align: right; padding-right: 12px;" id="totInM4">Rp0</td>
                    </tr>
                
                    <!-- ================= PENGELUARAN UANG TUNAI (CASH-OUT) ================= -->
                    <tr class="category-header-row">
                        <td colspan="5">Pengeluaran Uang Tunai (Cash-Out)</td>
                    </tr>
                
                    @php $hasExpense = false; @endphp
                    @foreach($coas as $coa)
                        @php
                            $tipeUpper = strtoupper($coa->tipe_akun ?? '');
                            $firstDigit = substr($coa->kode_akun ?? '', 0, 1);
                            $isExpense = ($tipeUpper === 'EXPENSE' || $tipeUpper === 'LIABILITY' || in_array($firstDigit, ['2', '5', '6', '7', '8', '9']));
                        @endphp
    
                        @if($isExpense)
                            @php 
                                $hasExpense = true;
                                $vals = $existingBudgets[$coa->id_coa] ?? [];
                            @endphp
                            <tr>
                                <td style="padding-left: 24px;">{{ $coa->kode_akun }} - {{ $coa->nama_akun }}</td>
                                <td><input type="text" name="anggaran[{{ $coa->id_coa }}][minggu_1]" class="input-nominal out-m1" value="{{ number_format($vals['minggu_1'] ?? 0, 0, ',', '.') }}" onkeyup="formatAndCalculate(this)"></td>
                                <td><input type="text" name="anggaran[{{ $coa->id_coa }}][minggu_2]" class="input-nominal out-m2" value="{{ number_format($vals['minggu_2'] ?? 0, 0, ',', '.') }}" onkeyup="formatAndCalculate(this)"></td>
                                <td><input type="text" name="anggaran[{{ $coa->id_coa }}][minggu_3]" class="input-nominal out-m3" value="{{ number_format($vals['minggu_3'] ?? 0, 0, ',', '.') }}" onkeyup="formatAndCalculate(this)"></td>
                                <td><input type="text" name="anggaran[{{ $coa->id_coa }}][minggu_4]" class="input-nominal out-m4" value="{{ number_format($vals['minggu_4'] ?? 0, 0, ',', '.') }}" onkeyup="formatAndCalculate(this)"></td>
                            </tr>
                        @endif
                    @endforeach
                        
                    @if(!$hasExpense)
                        <tr>
                            <td colspan="5" style="text-align: center; color: #9CA3AF; font-style: italic;">Tidak ada COA Pengeluaran (Expense) detail.</td>
                        </tr>
                    @endif

                    <!-- REKAP TOTAL PENGELUARAN -->
                    <tr class="total-row">
                        <td>TOTAL PENGELUARAN UANG TUNAI</td>
                        <td style="text-align: right; padding-right: 12px;" id="totOutM1">Rp0</td>
                        <td style="text-align: right; padding-right: 12px;" id="totOutM2">Rp0</td>
                        <td style="text-align: right; padding-right: 12px;" id="totOutM3">Rp0</td>
                        <td style="text-align: right; padding-right: 12px;" id="totOutM4">Rp0</td>
                    </tr>
                
                    <!-- SALDO AKHIR -->
                    <tr class="saldo-akhir-row">
                        <td>SALDO AKHIR (CASH-IN MINUS CASH-OUT)</td>
                        <td style="text-align: right; padding-right: 12px;" id="saldoM1">Rp0</td>
                        <td style="text-align: right; padding-right: 12px;" id="saldoM2">Rp0</td>
                        <td style="text-align: right; padding-right: 12px;" id="saldoM3">Rp0</td>
                        <td style="text-align: right; padding-right: 12px;" id="saldoM4">Rp0</td>
                    </tr>
                </tbody>
            </table>
        </div>
    
        <!-- TOMBOL SIMPAN ANGGARAN -->
        <div class="btn-save-container">
            <button type="submit" class="btn-simpan-anggaran">Simpan Anggaran</button>
        </div>
    </form>
</div>

<!-- MODAL IMPORT EXCEL -->
<div class="modal-overlay" id="importModal">
    <div class="modal-box">
        <h3 style="font-size: 18px; font-weight: 800; color: #111827; margin-bottom: 16px;">Import File Anggaran (RAB)</h3>
        <p style="font-size: 13px; color: #6B7280; margin-bottom: 16px;">
            Pilih file Excel proyeksi kas (`.xls` / `.xlsx`) sesuai dengan format bulanan Politeknik Industri ATMI.
        </p>
        <form action="{{ url('/anggaran/import') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div style="margin-bottom: 16px;">
                <input type="file" name="file" class="input-nominal" style="text-align: left; width:100%;" accept=".xls,.xlsx" required>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 24px;">
                <button type="button" style="background:#E5E7EB; border:none; padding:10px 18px; border-radius:8px; font-weight:600; cursor:pointer;" onclick="closeModal('importModal')">Batal</button>
                <button type="submit" class="btn-import-excel">Upload & Import</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openImportModal() {
        document.getElementById('importModal').classList.add('active');
    }

    function closeModal(modalId) {
        document.getElementById(modalId).classList.remove('active');
    }

    function changePeriode(selectObj) {
        const val = selectObj.value; // Contoh: 2026-09
        const parts = val.split('-');
        window.location.href = `{{ route('anggaran.index') }}?tahun=${parts[0]}&bulan=${parseInt(parts[1])}`;
    }

    function parseVal(str) {
        if (!str) return 0;
        return parseFloat(str.replace(/\./g, '').replace(',', '.')) || 0;
    }

    function formatRupiah(num) {
        return 'Rp' + Math.round(num).toLocaleString('id-ID');
    }

    function formatAndCalculate(inputObj) {
        // Format input nominal dengan pemisah ribuan
        let raw = inputObj.value.replace(/\D/g, '');
        inputObj.value = raw ? parseInt(raw, 10).toLocaleString('id-ID') : '0';

        calculateTotals();
    }

    function sumClass(className) {
        let total = 0;
        document.querySelectorAll('.' + className).forEach(el => {
            total += parseVal(el.value);
        });
        return total;
    }

    function calculateTotals() {
        // Cash-In Totals
        const inM1 = sumClass('in-m1');
        const inM2 = sumClass('in-m2');
        const inM3 = sumClass('in-m3');
        const inM4 = sumClass('in-m4');

        document.getElementById('totInM1').innerText = formatRupiah(inM1);
        document.getElementById('totInM2').innerText = formatRupiah(inM2);
        document.getElementById('totInM3').innerText = formatRupiah(inM3);
        document.getElementById('totInM4').innerText = formatRupiah(inM4);

        // Cash-Out Totals
        const outM1 = sumClass('out-m1');
        const outM2 = sumClass('out-m2');
        const outM3 = sumClass('out-m3');
        const outM4 = sumClass('out-m4');

        document.getElementById('totOutM1').innerText = formatRupiah(outM1);
        document.getElementById('totOutM2').innerText = formatRupiah(outM2);
        document.getElementById('totOutM3').innerText = formatRupiah(outM3);
        document.getElementById('totOutM4').innerText = formatRupiah(outM4);

        // Saldo Akhir
        document.getElementById('saldoM1').innerText = formatRupiah(inM1 - outM1);
        document.getElementById('saldoM2').innerText = formatRupiah(inM2 - outM2);
        document.getElementById('saldoM3').innerText = formatRupiah(inM3 - outM3);
        document.getElementById('saldoM4').innerText = formatRupiah(inM4 - outM4);
    }

    // Jalankan kalkulasi pertama kali saat halaman dimuat
    document.addEventListener('DOMContentLoaded', function() {
        calculateTotals();
    });
</script>
@endsection