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
        border-collapse: collapse;
        font-size: 13px;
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

    .category-header-row {
        background-color: #F3F4F6;
        font-weight: 800;
        color: #000000;
    }

    .total-row {
        font-weight: 800;
        background-color: #E5E7EB;
    }

    .saldo-akhir-row {
        font-weight: 800;
        background-color: #FEF3C7;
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
</style>

<!-- HEADER PAGE & TOMBOL DUA FITUR -->
<div class="header-section">
    <h1 class="page-title">Input Anggaran</h1>
    <div class="btn-action-row">
        <button type="button" class="btn-add-deskripsi" onclick="openDeskripsiModal()">
            <i class="fa-solid fa-plus"></i> Tambah Pos Kegiatan
        </button>
    </div>
</div>

@if(session('success'))
    <div class="alert-success">
        <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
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

    <form action="{{ route('anggaran.store') }}" method="POST" id="formAnggaran">
        @csrf
        <input type="hidden" name="tahun" value="{{ $tahun }}">
        <input type="hidden" name="bulan" value="{{ $bulan }}">

        <div class="table-container">
            <table class="anggaran-table">
                <thead>
                    <tr>
                        <th style="width: 120px;">No. COA</th>
                        <th style="min-width: 260px;">Deskripsi / Pos Kegiatan Operasional</th>
                        <th style="width: 140px;">Minggu 1<span class="sub-header">Planing</span></th>
                        <th style="width: 140px;">Minggu 2<span class="sub-header">Planing</span></th>
                        <th style="width: 140px;">Minggu 3<span class="sub-header">Planing</span></th>
                        <th style="width: 140px;">Minggu 4<span class="sub-header">Planing</span></th>
                    </tr>
                </thead>
                <tbody>
                    <!-- PENERIMAAN UANG TUNAI (CASH-IN) -->
                    <tr class="category-header-row">
                        <td colspan="6">PENERIMAAN UANG TUNAI (CASH-IN)</td>
                    </tr>
                    
                    @forelse($cashInItems as $item)
                        @php
                            $m1 = $existingBudgets[$item->id_deskripsi]['minggu_1'] ?? 0;
                            $m2 = $existingBudgets[$item->id_deskripsi]['minggu_2'] ?? 0;
                            $m3 = $existingBudgets[$item->id_deskripsi]['minggu_3'] ?? 0;
                            $m4 = $existingBudgets[$item->id_deskripsi]['minggu_4'] ?? 0;
                        @endphp
                        <tr>
                            <td style="text-align: center; font-weight: 700; color: #4B5563;">
                                {{ $item->coa->kode_akun ?? '-' }}
                            </td>
                            <td style="padding-left: 12px;">
                                <span style="font-weight: 700; color: #111827;">{{ $item->nama_deskripsi }}</span>
                                @if($item->coa)
                                    <div style="font-size: 11px; color: #6B7280; margin-top: 2px;">({{ $item->coa->nama_akun }})</div>
                                @endif
                            </td>
                            <td><input type="text" name="anggaran[{{ $item->id_deskripsi }}][minggu_1]" class="input-nominal in-m1" value="{{ number_format($m1, 0, ',', '.') }}" onkeyup="formatAndCalculate(this)"></td>
                            <td><input type="text" name="anggaran[{{ $item->id_deskripsi }}][minggu_2]" class="input-nominal in-m2" value="{{ number_format($m2, 0, ',', '.') }}" onkeyup="formatAndCalculate(this)"></td>
                            <td><input type="text" name="anggaran[{{ $item->id_deskripsi }}][minggu_3]" class="input-nominal in-m3" value="{{ number_format($m3, 0, ',', '.') }}" onkeyup="formatAndCalculate(this)"></td>
                            <td><input type="text" name="anggaran[{{ $item->id_deskripsi }}][minggu_4]" class="input-nominal in-m4" value="{{ number_format($m4, 0, ',', '.') }}" onkeyup="formatAndCalculate(this)"></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; color: #9CA3AF; font-style: italic;">Belum ada pos penerimaan (Cash-In).</td>
                        </tr>
                    @endforelse

                    <tr class="total-row">
                        <td colspan="2" style="text-align: right; padding-right: 16px;">TOTAL PENERIMAAN UANG TUNAI</td>
                        <td style="text-align: right; padding-right: 10px;" id="totInM1">Rp0</td>
                        <td style="text-align: right; padding-right: 10px;" id="totInM2">Rp0</td>
                        <td style="text-align: right; padding-right: 10px;" id="totInM3">Rp0</td>
                        <td style="text-align: right; padding-right: 10px;" id="totInM4">Rp0</td>
                    </tr>

                    <!-- PENGELUARAN UANG TUNAI (CASH-OUT) -->
                    <tr class="category-header-row">
                        <td colspan="6">PENGELUARAN UANG TUNAI (CASH-OUT)</td>
                    </tr>

                    @forelse($cashOutItems as $item)
                        @php
                            $m1 = $existingBudgets[$item->id_deskripsi]['minggu_1'] ?? 0;
                            $m2 = $existingBudgets[$item->id_deskripsi]['minggu_2'] ?? 0;
                            $m3 = $existingBudgets[$item->id_deskripsi]['minggu_3'] ?? 0;
                            $m4 = $existingBudgets[$item->id_deskripsi]['minggu_4'] ?? 0;
                        @endphp
                        <tr>
                            <td style="text-align: center; font-weight: 700; color: #4B5563;">
                                {{ $item->coa->kode_akun ?? '-' }}
                            </td>
                            <td style="padding-left: 12px;">
                                <span style="font-weight: 700; color: #111827;">{{ $item->nama_deskripsi }}</span>
                                @if($item->coa)
                                    <div style="font-size: 11px; color: #6B7280; margin-top: 2px;">({{ $item->coa->nama_akun }})</div>
                                @endif
                            </td>
                            <td><input type="text" name="anggaran[{{ $item->id_deskripsi }}][minggu_1]" class="input-nominal out-m1" value="{{ number_format($m1, 0, ',', '.') }}" onkeyup="formatAndCalculate(this)"></td>
                            <td><input type="text" name="anggaran[{{ $item->id_deskripsi }}][minggu_2]" class="input-nominal out-m2" value="{{ number_format($m2, 0, ',', '.') }}" onkeyup="formatAndCalculate(this)"></td>
                            <td><input type="text" name="anggaran[{{ $item->id_deskripsi }}][minggu_3]" class="input-nominal out-m3" value="{{ number_format($m3, 0, ',', '.') }}" onkeyup="formatAndCalculate(this)"></td>
                            <td><input type="text" name="anggaran[{{ $item->id_deskripsi }}][minggu_4]" class="input-nominal out-m4" value="{{ number_format($m4, 0, ',', '.') }}" onkeyup="formatAndCalculate(this)"></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; color: #9CA3AF; font-style: italic;">Belum ada pos pengeluaran (Cash-Out).</td>
                        </tr>
                    @endforelse

                    <tr class="total-row">
                        <td colspan="2" style="text-align: right; padding-right: 16px;">TOTAL PENGELUARAN UANG TUNAI</td>
                        <td style="text-align: right; padding-right: 10px;" id="totOutM1">Rp0</td>
                        <td style="text-align: right; padding-right: 10px;" id="totOutM2">Rp0</td>
                        <td style="text-align: right; padding-right: 10px;" id="totOutM3">Rp0</td>
                        <td style="text-align: right; padding-right: 10px;" id="totOutM4">Rp0</td>
                    </tr>

                    <tr class="saldo-akhir-row">
                        <td colspan="2" style="text-align: right; padding-right: 16px;">SALDO AKHIR (CASH-IN MINUS CASH-OUT)</td>
                        <td style="text-align: right; padding-right: 10px;" id="saldoM1">Rp0</td>
                        <td style="text-align: right; padding-right: 10px;" id="saldoM2">Rp0</td>
                        <td style="text-align: right; padding-right: 10px;" id="saldoM3">Rp0</td>
                        <td style="text-align: right; padding-right: 10px;" id="saldoM4">Rp0</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div style="display: flex; justify-content: flex-end;">
            <button type="submit" class="btn-simpan-anggaran">Simpan Anggaran</button>
        </div>
    </form>
</div>

<!-- MODAL TAMBAH DESKRIPSI -->
<div class="modal-overlay" id="deskripsiModal">
    <div class="modal-box">
        <h3 style="font-size: 18px; font-weight: 800; color: #111827; margin-bottom: 16px;">Tambah Pos Kegiatan Baru</h3>
        <form action="{{ route('anggaran.storeDeskripsi') }}" method="POST">
            @csrf
            <div style="margin-bottom: 14px;">
                <label style="display:block; font-size:12px; font-weight:700; margin-bottom:4px;">Nama Pos Deskripsi Kegiatan</label>
                <input type="text" name="nama_deskripsi" class="input-nominal" style="text-align:left; width:100%; padding:8px;" placeholder="Contoh: Pengadaan Alat Praktik UPT" required>
            </div>

            <div style="margin-bottom: 14px;">
                <label style="display:block; font-size:12px; font-weight:700; margin-bottom:4px;">Pilih Akun Penampung (COA)</label>
                <select name="id_coa" class="input-nominal" style="text-align:left; width:100%; padding:8px;" required>
                    <option value="">-- Pilih COA Detail --</option>
                    @foreach($coas as $c)
                        <option value="{{ $c->id_coa }}">{{ $c->kode_akun }} - {{$c->nama_akun }}</option>
                    @endforeach
                </select>
            </div>

            <div style="margin-bottom: 20px;">
                <label style="display:block; font-size:12px; font-weight:700; margin-bottom:4px;">Kategori Aliran Kas</label>
                <select name="kategori" class="input-nominal" style="text-align:left; width:100%; padding:8px;" required>
                    <option value="CASH_IN">Cash-In (Penerimaan)</option>
                    <option value="CASH_OUT">Cash-Out (Pengeluaran)</option>
                </select>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" style="background:#E5E7EB; border:none; padding:10px 18px; border-radius:8px; font-weight:600; cursor:pointer;" onclick="closeModal('deskripsiModal')">Batal</button>
                <button type="submit" class="btn-add-deskripsi">Simpan Pos Baru</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openDeskripsiModal() { document.getElementById('deskripsiModal').classList.add('active'); }
    function closeModal(modalId) { document.getElementById(modalId).classList.remove('active'); }
    function filterPeriode() {
        const bln = document.getElementById('selectBulan').value;
        const thn = document.getElementById('selectTahun').value;
        window.location.href = `{{ route('anggaran.index') }}?tahun=${thn}&bulan=${bln}`;
    }
    function parseVal(str) { return !str ? 0 : parseFloat(str.replace(/\./g, '').replace(',', '.')) || 0; }
    function formatRupiah(num) { return 'Rp' + Math.round(num).toLocaleString('id-ID'); }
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
        document.getElementById('totInM1').innerText = formatRupiah(inM1);
        document.getElementById('totInM2').innerText = formatRupiah(inM2);
        document.getElementById('totInM3').innerText = formatRupiah(inM3);
        document.getElementById('totInM4').innerText = formatRupiah(inM4);

        const outM1 = sumClass('out-m1'), outM2 = sumClass('out-m2'), outM3 = sumClass('out-m3'), outM4 = sumClass('out-m4');
        document.getElementById('totOutM1').innerText = formatRupiah(outM1);
        document.getElementById('totOutM2').innerText = formatRupiah(outM2);
        document.getElementById('totOutM3').innerText = formatRupiah(outM3);
        document.getElementById('totOutM4').innerText = formatRupiah(outM4);

        document.getElementById('saldoM1').innerText = formatRupiah(inM1 - outM1);
        document.getElementById('saldoM2').innerText = formatRupiah(inM2 - outM2);
        document.getElementById('saldoM3').innerText = formatRupiah(inM3 - outM3);
        document.getElementById('saldoM4').innerText = formatRupiah(inM4 - outM4);
    }
    document.addEventListener('DOMContentLoaded', function() { calculateTotals(); });
</script>
@endsection