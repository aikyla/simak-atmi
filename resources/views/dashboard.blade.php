@extends('layouts.app')

@section('title', 'Dashboard - SIMAK ATMI')

@section('content')
<style>
    .metrics-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 16px;
        margin-bottom: 25px;
        width: 100%;
    }

    .content-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        width: 100%;
    }

    .table-responsive {
        width: 100%;
        overflow-x: auto;
    }

    /* 🟢 DITAMBAHKAN FLEXBOX PADA CARD UNTUK MENJAGA ELEMEN TERATUR */
    .floating-card {
        background: #FFFFFF;
        border: 1px solid #D1D5DB;
        border-radius: 16px;
        padding: 20px;
        box-shadow: 2px 4px 10px 2px rgba(0, 0, 0, 0.12);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        min-width: 0;
        display: flex;
        flex-direction: column;
        justify-content: space-between; /* Memaksa footer berada di posisi paling bawah yang sejajar */
    }

    .floating-card:hover {
        transform: translateY(-2px);
        box-shadow: 2px 6px 14px 2px rgba(0, 0, 0, 0.16);
    }

    /* 🟢 MENYAMAKAN TINGGI AREA JUDUL AGAR NOMINAL SELALU SEJAJAR HORIZONTAL */
    .card-title-container {
        min-height: 32px;
        margin-bottom: 6px;
    }

    @media (max-width: 1100px) {
        .content-grid { grid-template-columns: 1fr; }
    }
</style>

<h1 style="font-size: 30px; font-weight: 800; margin-bottom: 20px; color: #000000;">Dashboard</h1>

<!-- 4 TOP METRICS CARDS FLOATING -->
<div class="metrics-grid">
    <!-- Card 1 -->
    <div class="floating-card">
        <div>
            <div class="card-title-container">
                <span style="font-size: 11px; color: #4B5563; font-weight: 600; display:block;">Total Realisasi Pendapatan (September)</span>
            </div>
            <h2 style="font-size: 26px; font-weight: 800; margin-bottom: 10px; color: #000000;">Rp99 M</h2>
        </div>
        <div style="border-top: 1px solid #E5E7EB; padding-top: 8px; font-size: 11px; color: #6B7280; display:flex; justify-content:space-between;">
            <span>Target: <b>Rp999 M</b></span>
            <span>Sisa: <b>Rp900 M</b></span>
        </div>
    </div>

    <!-- Card 2 -->
    <div class="floating-card">
        <div>
            <div class="card-title-container">
                <span style="font-size: 11px; color: #4B5563; font-weight: 600; display:block;">Total Realisasi Pengeluaran (September)</span>
            </div>
            <h2 style="font-size: 26px; font-weight: 800; margin-bottom: 10px; color: #000000;">Rp99 M</h2>
        </div>
        <div style="border-top: 1px solid #E5E7EB; padding-top: 8px; font-size: 11px; color: #6B7280; display:flex; justify-content:space-between;">
            <span>Budget: <b>Rp999 M</b></span>
            <span>Sisa: <b>Rp900 M</b></span>
        </div>
    </div>

    <!-- Card 3 (SALDO KAS & BANK SEJAJAR) -->
    <div class="floating-card">
        <div>
            <div class="card-title-container">
                <span style="font-size: 11px; color: #4B5563; font-weight: 600; display:block;">Saldo Kas & Bank (September)</span>
            </div>
            <h2 style="font-size: 26px; font-weight: 800; margin-bottom: 10px; color: #000000;">Rp99 M</h2>
        </div>
        <div style="border-top: 1px solid #E5E7EB; padding-top: 8px; font-size: 11px; color: #6B7280; display:flex; justify-content:space-between;">
            <span>Kas: <b>Rp99 M</b></span>
            <span>Bank: <b>Rp99 M</b></span>
        </div>
    </div>

    <!-- Card 4 -->
    <div class="floating-card">
        <div>
            <div class="card-title-container">
                <span style="font-size: 11px; color: #4B5563; font-weight: 600; display:block;">% Serapan Anggaran RAB (September)</span>
            </div>
            <h2 style="font-size: 26px; font-weight: 800; margin-bottom: 10px; color: #000000;">68%</h2>
        </div>
        <div style="border-top: 1px solid #E5E7EB; padding-top: 8px; font-size: 11px; color: #6B7280; display:flex; justify-content:space-between;">
            <span>Terpakai: <b>Rp67,32 M</b></span>
            <span>Target: <b>Rp99 M</b></span>
        </div>
    </div>
</div>

<!-- KONTEN BAWAH FLOATING CARDS -->
<div class="content-grid">
    <!-- Tabel 5 Transaksi Terbaru -->
    <div class="floating-card">
        <h3 style="font-size: 14px; font-weight: 700; margin-bottom: 15px; display:flex; align-items:center; gap:8px;">
            <i class="fa-solid fa-clock-rotate-left" style="color:#074768;"></i> Transaksi Terbaru (Kas & Bank)
        </h3>
        <div class="table-responsive">
            <table style="width: 100%; border-collapse: collapse; font-size: 13px; min-width: 300px;">
                <thead>
                    <tr style="border-bottom: 2px solid #EEE; text-align: left;">
                        <th style="padding: 10px;">Tanggal</th>
                        <th style="padding: 10px;">Sumber Dana</th>
                        <th style="padding: 10px;">Kode COA</th>
                        <th style="padding: 10px;">Deskripsi</th>
                        <th style="padding: 10px;">Debit</th>
                        <th style="padding: 10px;">Kredit</th>
                    </tr>
                </thead>
                <tbody>
                    <tr style="border-bottom: 1px solid #F3F4F6;">
                        <td style="padding: 10px;">17/09/2026</td>
                        <td><span style="background:#E0E7FF; color:#3730A3; padding:3px 8px; border-radius:6px; font-weight:600; font-size:11px;"><i class="fa-solid fa-wallet"></i> Kas</span></td>
                        <td style="font-weight:700;">1-1001</td>
                        <td style="padding: 10px;">Pembayaran Vendor</td>
                        <td style="font-weight:700;">Rp 100.000</td>
                        <td style="font-weight:700;">-</td>
                    </tr>
                    <tr style="border-bottom: 1px solid #F3F4F6;">
                        <td style="padding: 10px;">16/09/2026</td>
                        <td><span style="background:#D1FAE5; color:#065F46; padding:3px 8px; border-radius:6px; font-weight:600; font-size:11px;"><i class="fa-solid fa-building-columns"></i> Bank</span></td>
                        <td style="font-weight:700;">1-1002</td>
                        <td style="padding: 10px;">Pembelian Perlengkapan</td>
                        <td style="font-weight:700;">Rp 2.500.000</td>
                        <td style="font-weight:700;">-</td>
                    </tr>
                    <tr style="border-bottom: 1px solid #F3F4F6;">
                        <td style="padding: 10px;">15/09/2026</td>
                        <td><span style="background:#D1FAE5; color:#065F46; padding:3px 8px; border-radius:6px; font-weight:600; font-size:11px;"><i class="fa-solid fa-building-columns"></i> Bank</span></td>
                        <td style="font-weight:700;">1-1002</td>
                        <td style="padding: 10px;">Pembayaran Gaji</td>
                        <td style="font-weight:700;">Rp 50.000.000</td>
                        <td style="font-weight:700;">-</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="floating-card">
        <h3 style="font-size: 14px; font-weight: 700; margin-bottom: 16px; color: #374151;">
            Komparasi Anggaran RAB vs Realisasi Pengeluaran per Bulan
        </h3>
        <div style="position: relative; height: 250px; width: 100%;">
            <canvas id="rabChart"></canvas>
        </div>
    </div>
</div>

<script>
    const ctx = document.getElementById('rabChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul'],
            datasets: [
                { label: 'Anggaran RAB', data: [80, 85, 90, 85, 95, 100, 90], borderColor: '#09354C', backgroundColor: '#09354C', tension: 0.3, fill: false },
                { label: 'Realisasi Pengeluaran', data: [60, 70, 65, 80, 75, 85, 70], borderColor: '#FBAA19', backgroundColor: '#FBAA19', tension: 0.3, fill: false }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });
</script>
@endsection