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
        align-items: flex-start;
        gap: 20px;
        width: 100%;
    }

    .table-responsive {
        width: 100%;
        max-height: 270px;
        overflow: auto;
    }

    .table-responsive thead {
        position: sticky;
        top: 0;
        z-index: 1;
        background: #FFFFFF;
    }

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
        justify-content: space-between; 
    }

    .floating-card:hover {
        transform: translateY(-2px);
        box-shadow: 2px 6px 14px 2px rgba(0, 0, 0, 0.16);
    }

    .metric-card {
        justify-content: space-between;
        gap: 8px;
    }

    .metric-card > div:first-child {
        min-width: 0;
    }

    .metric-card h2 {
        max-width: 100%;
        overflow-wrap: anywhere;
        font-size: clamp(18px, 2.2vw, 28px) !important;
        line-height: 1.15;
    }

    .card-footer-info {
        flex-wrap: wrap;
        white-space: normal;
        align-items: flex-start;
    }

    .card-footer-info span {
        min-width: 0;
        overflow-wrap: anywhere;
    }

    .transactions-card {
        justify-content: flex-start;
        align-self: flex-start;
        height: 380px;
        max-height: 380px;
        overflow: hidden;
    }

    .chart-card {
        height: 380px;
        justify-content: flex-start;
    }

    .negative-amount {
        color: #B91C1C !important;
        font-weight: 800;
    }

    .transactions-summary {
        margin-top: auto;
        padding-top: 12px;
        border-top: 1px solid #F3F4F6;
        color: #6B7280;
        font-size: 11px;
    }

    .metric-card-green { background-color: #ECFDF5; }
    .metric-card-red   { background-color: #FEF2F2; }
    .metric-card-blue  { background-color: #EFF6FF; }
    .metric-card-amber { background-color: #FFFBEB; }

    .period-lock-card {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 25px;
        padding: 16px 20px;
        background: #FFFFFF;
        border: 1px solid #D1D5DB;
        border-radius: 16px;
        box-shadow: 2px 4px 10px 2px rgba(0, 0, 0, 0.12);
    }

    .period-lock-status {
        color: #166534;
        font-size: 13px;
        font-weight: 700;
    }

    .period-lock-status.closed { color: #991B1B; }

    .period-lock-button {
        border: 0;
        border-radius: 8px;
        padding: 9px 14px;
        color: #FFFFFF;
        background: #A32121;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
    }

    .period-lock-button.open { background: #166534; }

    .allocation-panel {
        margin-bottom: 25px;
        padding: 16px 18px;
        border: 1px solid #D1D5DB;
        border-radius: 16px;
        background: #FFFFFF;
        box-shadow: 2px 4px 10px 2px rgba(0, 0, 0, 0.12);
    }

    .allocation-panel.alert { border-color: #FECACA; background: #FFF7F7; }
    .allocation-panel.success { border-color: #A7F3D0; background: #F0FDF4; }
    .allocation-panel.notice { border-color: #BFDBFE; background: #EFF6FF; }
    .allocation-header { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 12px; }
    .allocation-title { margin: 0; color: #111827; font-size: 16px; font-weight: 800; }
    .allocation-outcome { display: flex; align-items: center; gap: 10px; padding: 8px 12px; border-radius: 10px; background: #FFFFFF; }
    .allocation-outcome span { color: #4B5563; font-size: 11px; font-weight: 700; }
    .allocation-outcome strong { font-size: 17px; }
    .allocation-warning, .allocation-safe, .allocation-empty { margin-bottom: 12px; padding: 9px 12px; border-radius: 9px; background: #FFFFFF; font-size: 12px; font-weight: 700; }
    .allocation-warning { color: #991B1B; border-left: 4px solid #DC2626; }
    .allocation-safe { color: #166534; border-left: 4px solid #16A34A; }
    .allocation-empty { color: #1D4ED8; border-left: 4px solid #2563EB; }
    .allocation-ratios { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
    .allocation-ratio { min-width: 0; padding: 11px 13px; border: 1px solid #E5E7EB; border-left: 4px solid #9CA3AF; border-radius: 10px; background: #FFFFFF; }
    .allocation-ratio.warning { border-left-color: #DC2626; background: #FFF; }
    .allocation-ratio.ok { border-left-color: #16A34A; }
    .allocation-ratio.budget-only { border-left-color: #2563EB; }
    .allocation-ratio.unavailable { border-left-color: #D97706; }
    .allocation-ratio-head { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
    .allocation-ratio-head strong { color: #111827; font-size: 12px; }
    .allocation-status { flex: 0 0 auto; padding: 3px 7px; border-radius: 999px; font-size: 9px; font-weight: 800; }
    .allocation-ratio.warning .allocation-status { color: #991B1B; background: #FEE2E2; }
    .allocation-ratio.ok .allocation-status { color: #166534; background: #DCFCE7; }
    .allocation-ratio.budget-only .allocation-status { color: #1D4ED8; background: #DBEAFE; }
    .allocation-ratio.unavailable .allocation-status { color: #92400E; background: #FEF3C7; }
    .allocation-value { display: block; margin: 7px 0 2px; color: #111827; font-size: 21px; font-weight: 800; line-height: 1.1; }
    .allocation-detail { display: block; color: #4B5563; font-size: 10px; line-height: 1.45; }

    .text-val-green { color: #047857; }
    .text-val-red   { color: #B91C1C; }
    .text-val-blue  { color: #1D4ED8; }
    .text-val-amber { color: #B45309; }

    .card-title-container {
        min-height: 32px;
        margin-bottom: 6px;
    }

    .card-footer-info {
        border-top: 1px solid rgba(0, 0, 0, 0.08);
        padding-top: 10px;
        font-size: 11px;
        color: #4B5563;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 6px;
        white-space: nowrap; 
    }

    @media (max-width: 1100px) {
        .content-grid { grid-template-columns: 1fr; }
    }
    @media (max-width: 700px) {
        .allocation-header { align-items: flex-start; flex-direction: column; }
        .allocation-ratios { grid-template-columns: 1fr; }
    }
</style>

<h1 style="font-size: 30px; font-weight: 800; margin-bottom: 20px; color: #000000;">Dashboard</h1>

@can('manage-period-lock')
    <div class="period-lock-card">
        <div>
            <div style="font-size:15px; font-weight:800; color:#111827;">Kontrol Tutup Buku</div>
            <div class="period-lock-status {{ $periodLock?->is_closed ? 'closed' : '' }}">
                Periode {{ $periodMonthName }} {{ $periodYear }}:
                {{ $periodLock?->is_closed ? 'Tertutup' : 'Terbuka' }}
            </div>
        </div>
        <form method="GET" action="{{ route('dashboard') }}" style="display:flex; align-items:center; gap:8px;">
            <label for="period-month" style="font-size:12px; font-weight:700; color:#374151;">Bulan</label>
            <select id="period-month" name="period_month" style="border:1px solid #D1D5DB; border-radius:6px; padding:8px 10px; font-size:13px;" onchange="this.form.submit()">
                @foreach ([
                    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                ] as $monthNumber => $monthLabel)
                    <option value="{{ $monthNumber }}" @selected($periodMonth === $monthNumber)>{{ $monthLabel }}</option>
                @endforeach
            </select>
            <label for="period-year" style="font-size:12px; font-weight:700; color:#374151;">Tahun</label>
            <select id="period-year" name="period_year" style="border:1px solid #D1D5DB; border-radius:6px; padding:8px 10px; font-size:13px;" onchange="this.form.submit()">
                @foreach ($periodYears as $yearOption)
                    <option value="{{ $yearOption }}" @selected($periodYear === $yearOption)>{{ $yearOption }}</option>
                @endforeach
            </select>
        </form>
        <form method="POST" action="{{ route('dashboard.period-lock') }}">
            @csrf
            <input type="hidden" name="month" value="{{ $periodMonth }}">
            <input type="hidden" name="year" value="{{ $periodYear }}">
            <input type="hidden" name="is_closed" value="{{ $periodLock?->is_closed ? '0' : '1' }}">
            <button type="submit" class="period-lock-button {{ $periodLock?->is_closed ? 'open' : '' }}">
                {{ $periodLock?->is_closed ? 'Buka Periode' : 'Tutup Periode' }}
            </button>
        </form>
    </div>
@endcan

<section class="allocation-panel {{ ($expense < 0 || $allocationAlerts || ($allocationHasActual && !$allocationActualPercentageAvailable)) ? 'alert' : ((!$allocationHasBudget && !$allocationHasActual) ? 'notice' : 'success') }}" aria-labelledby="allocation-title">
    <div class="allocation-header">
        <h2 class="allocation-title" id="allocation-title">Proporsi Biaya ({{ $monthName }})</h2>
        <div class="allocation-outcome">
            <span>Laba/Rugi Bersih</span>
            <strong class="{{ $profitLoss < 0 ? 'text-val-red' : 'text-val-green' }}">{{ $profitLossCompact }}</strong>
        </div>
    </div>
    @if($expense < 0 || $allocationAlerts || ($allocationHasActual && !$allocationActualPercentageAvailable))
        <div class="allocation-warning" role="alert">
            @if($expense < 0)
                Beban bersih negatif; periksa transaksi kredit/retur.
            @endif
            @if($allocationAlerts)
                {{ count($allocationAlerts) }} proporsi di luar batas. Lihat indikator tiap kelompok.
            @endif
            @if($allocationHasActual && !$allocationActualPercentageAvailable)
                Total realisasi bersih nol/negatif; proporsi tidak dapat dihitung.
            @endif
        </div>
    @elseif(!$allocationHasBudget && !$allocationHasActual)
        <div class="allocation-empty">Belum ada anggaran atau realisasi biaya terpetakan.</div>
    @else
        <div class="allocation-safe">Proporsi yang tersedia berada dalam batas.</div>
    @endif
    <div class="allocation-ratios">
        @foreach($allocationSummary as $sectionCode => $section)
            <div class="allocation-ratio {{ $allocationStatuses[$sectionCode]['status'] }}">
                <div class="allocation-ratio-head">
                    <strong>{{ $section['label'] }}
                    @if($sectionCode === 'OPERASIONAL') (maks. 60%)
                    @elseif($sectionCode === 'OVERHEAD') (15-20%)
                    @else (min. 15%)
                    @endif
                    </strong>
                    <span class="allocation-status">{{ $allocationStatuses[$sectionCode]['status_label'] }}</span>
                </div>
                <strong class="allocation-value">
                    @if($allocationActualPercentageAvailable)
                        {{ number_format($section['actual_percentage'], 1, ',', '.') }}%
                    @else
                        -
                    @endif
                </strong>
                <span class="allocation-detail">Realisasi Rp{{ number_format($section['actual'], 0, ',', '.') }}</span>
                <span class="allocation-detail">
                    Anggaran:
                    @if($allocationHasBudget)
                        {{ number_format($section['budget_percentage'], 1, ',', '.') }}% | Rp{{ number_format($section['budget'], 0, ',', '.') }}
                    @else
                        -
                    @endif
                </span>
            </div>
        @endforeach
    </div>
</section>

<div class="metrics-grid">
    <div class="floating-card metric-card metric-card-green">
        <div>
            <div class="card-title-container">
                <span style="font-size: 11.5px; color: #065F46; font-weight: 700; display:block;">Total Pendapatan Laba Rugi ({{ $monthName }})</span>
            </div>
            <h2 class="text-val-green" style="font-size: 28px; font-weight: 800; margin-bottom: 10px; letter-spacing: -0.5px;">{{ $incomeCompact }}</h2>
        </div>
        <div class="card-footer-info">
            <span>Anggaran: <b style="color: #065F46;">Rp{{ number_format($incomeBudget, 0, ',', '.') }}</b></span>
            <span>Sisa:
                @if ($incomeRemaining < 0)
                    <b class="negative-amount">(Rp{{ number_format(abs($incomeRemaining), 0, ',', '.') }})</b>
                @else
                    <b style="color: #065F46;">Rp{{ number_format($incomeRemaining, 0, ',', '.') }}</b>
                @endif
            </span>
        </div>
    </div>

    <div class="floating-card metric-card metric-card-red">
        <div>
            <div class="card-title-container">
                <span style="font-size: 11.5px; color: #991B1B; font-weight: 700; display:block;">Total Beban Laba Rugi ({{ $monthName }})</span>
            </div>
            <h2 class="text-val-red" style="font-size: 28px; font-weight: 800; margin-bottom: 10px; letter-spacing: -0.5px;">{{ $expenseCompact }}</h2>
        </div>
        <div class="card-footer-info">
            <span>Anggaran: <b style="color: #991B1B;">Rp{{ number_format($expenseBudget, 0, ',', '.') }}</b></span>
            <span>Serapan:
                <b style="color: #991B1B;">{{ $expenseBudget > 0 ? $budgetAbsorption.'%' : '-' }}</b>
            </span>
        </div>
    </div>

    <div class="floating-card metric-card metric-card-amber">
        <div>
            <div class="card-title-container">
                <span style="font-size: 11.5px; color: #92400E; font-weight: 700; display:block;">Laba / Rugi Bersih ({{ $monthName }})</span>
            </div>
            <h2 class="{{ $profitLoss < 0 ? 'negative-amount' : 'text-val-green' }}" style="font-size: 28px; font-weight: 800; margin-bottom: 10px; letter-spacing: -0.5px;">{{ $profitLossCompact }}</h2>
        </div>
        <div class="card-footer-info">
            <span>Pendapatan: <b>Rp{{ number_format($income, 0, ',', '.') }}</b></span>
            <span>Beban: <b>Rp{{ number_format($expense, 0, ',', '.') }}</b></span>
        </div>
    </div>

    <div class="floating-card metric-card metric-card-blue">
        <div>
            <div class="card-title-container">
                <span style="font-size: 11.5px; color: #1E40AF; font-weight: 700; display:block;">Saldo Kas &amp; Bank ({{ $monthName }})</span>
            </div>
            <h2 class="text-val-blue" style="font-size: 28px; font-weight: 800; margin-bottom: 10px; letter-spacing: -0.5px;">{{ $totalBalanceCompact }}</h2>
        </div>
        <div class="card-footer-info">
            <span>Kas:
                @if ($cashBalance < 0)
                    <b class="negative-amount">(Rp{{ number_format(abs($cashBalance), 0, ',', '.') }})</b>
                @else
                    <b style="color: #1E40AF;">Rp{{ number_format($cashBalance, 0, ',', '.') }}</b>
                @endif
            </span>
            <span>Bank:
                @if ($bankBalance < 0)
                    <b class="negative-amount">(Rp{{ number_format(abs($bankBalance), 0, ',', '.') }})</b>
                @else
                    <b style="color: #1E40AF;">Rp{{ number_format($bankBalance, 0, ',', '.') }}</b>
                @endif
            </span>
        </div>
    </div>

</div>

<div class="content-grid">
    <div class="floating-card transactions-card">
        <h3 style="font-size: 14px; font-weight: 700; margin-bottom: 15px; display:flex; align-items:center; gap:8px;">
            <i class="fa-solid fa-clock-rotate-left" style="color:#074768;"></i> Transaksi Terbaru (Kas &amp; Bank)
        </h3>
        <div class="table-responsive">
            <table style="width: 100%; border-collapse: collapse; font-size: 13px; min-width: 300px;">
                <thead>
                    <tr style="border-bottom: 2px solid #EEE; text-align: center;">
                        <th style="padding: 10px;">Tanggal</th>
                        <th style="padding: 10px;">Sumber Dana</th>
                        <th style="padding: 10px;">Kode COA</th>
                        <th style="padding: 10px;">Deskripsi</th>
                        <th style="padding: 10px;">Debit</th>
                        <th style="padding: 10px;">Kredit</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($latestTransactions as $transaction)
                        <tr style="border-bottom: 1px solid #F3F4F6;">
                            <td style="padding: 10px;">{{ $transaction['date']->format('d/m/Y') }}</td>
                            <td>
                                <span style="background:{{ $transaction['fund'] === 'kas' ? '#E0E7FF' : '#D1FAE5' }}; color:{{ $transaction['fund'] === 'kas' ? '#3730A3' : '#065F46' }}; padding:3px 8px; border-radius:6px; font-weight:600; font-size:11px;">{{ ucfirst($transaction['fund']) }}</span>
                            </td>
                            <td style="font-weight:700; padding: 10px;">{{ $transaction['coa'] }}</td>
                            <td style="padding: 10px;">{{ $transaction['description'] }}</td>
                            <td style="font-weight:700; padding: 10px;">{{ $transaction['debit'] > 0 ? 'Rp'.number_format($transaction['debit'], 0, ',', '.') : '-' }}</td>
                            <td style="font-weight:700; padding: 10px;">{{ $transaction['credit'] > 0 ? 'Rp'.number_format($transaction['credit'], 0, ',', '.') : '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="padding: 18px; text-align: center; color: #6B7280;">Belum ada transaksi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="transactions-summary">
            Menampilkan {{ $latestTransactions->count() }} dari {{ $monthlyTransactionCount }} transaksi bulan ini
        </div>
    </div>

    <div class="floating-card chart-card">
        <h3 style="font-size: 14px; font-weight: 700; margin-bottom: 16px; color: #374151;">
            Ringkasan Laba Rugi Mingguan ({{ $monthName }})
        </h3>
        <div style="position: relative; height: 250px; width: 100%;">
            <canvas id="profitLossChart"></canvas>
        </div>
    </div>
</div>

<script>
    (function () {
        const canvas = document.getElementById('profitLossChart');
        if (!canvas) {
            return;
        }
        new Chart(canvas.getContext('2d'), {
        type: 'line',
        data: {
            labels: @json($chartLabels),
            datasets: [
                { label: 'Pendapatan', data: @json($chartIncome), borderColor: '#047857', backgroundColor: '#047857', tension: 0.3, fill: false },
                { label: 'Beban', data: @json($chartExpenses), borderColor: '#B91C1C', backgroundColor: '#B91C1C', tension: 0.3, fill: false },
                { label: 'Laba / Rugi Bersih', data: @json($chartProfitLoss), borderColor: '#074768', backgroundColor: '#074768', tension: 0.3, fill: false }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        maxTicksLimit: 6,
                        callback: value => 'Rp' + Number(value).toLocaleString('id-ID')
                    }
                }
            },
            plugins: {
                tooltip: {
                    callbacks: {
                        label: context => context.dataset.label + ': Rp' + Number(context.raw).toLocaleString('id-ID')
                    }
                }
            }
        }
        });
    })();
</script>
@endsection