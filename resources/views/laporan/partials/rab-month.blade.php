@php
    $report = $monthReport['data'];
    $tahun = $monthReport['year'];
    $bulan = $monthReport['month'];
    $items = $report['items'];
    $totals = $report['totals'];
    $endingBalance = $report['endingBalance'];
    $weekRanges = $report['weekRanges'];
    $monthName = $monthReport['label'];
    $rangeParameters = [
        'tanggal_mulai' => $monthReport['start'],
        'tanggal_akhir' => $monthReport['end'],
    ];
    $formatPrintAmount = fn ($amount) => $amount < 0
        ? '(Rp'.number_format(abs($amount), 0, ',', '.').')'
        : 'Rp'.number_format($amount, 0, ',', '.');
@endphp
<section class="monthly-rab-detail">
    <h2 class="monthly-rab-heading">{{ $monthName }}</h2>
    @if (! $monthReport['full_month'])
        <p class="table-note">Realisasi dibatasi pada tanggal {{ $monthReport['start'] }}–{{ $monthReport['end'] }}; anggaran tetap memakai nilai penuh bulan ini.</p>
    @endif
    <div class="table-container">
        <div class="scrollable-table-container" style="width: 100%; cursor: grab; overflow-x: auto; -webkit-overflow-scrolling: touch;">
        <table class="rab-table rab-detail-screen-table">
            <thead>
                <tr>
                    <th rowspan="2" style="min-width: 260px; vertical-align: middle;">COA / Pos Anggaran</th>
                    @for($week = 1; $week <= 4; $week++)
                        <th colspan="2">Minggu {{ $week }} ({{ $weekRanges[$week - 1][0] }}-{{ $weekRanges[$week - 1][1] }})</th>
                    @endfor
                    <th rowspan="2" style="vertical-align: middle;">Total Anggaran Bulanan</th>
                    <th rowspan="2" style="vertical-align: middle;">Sisa Anggaran</th>
                    <th rowspan="2" style="vertical-align: middle;">Persentase Riil</th>
                </tr>
                <tr>
                    @for($week = 1; $week <= 4; $week++)
                        <th style="width: 120px;">Planing</th>
                        <th style="width: 120px;">Riil</th>
                    @endfor
                </tr>
            </thead>
            <tbody>
                @foreach([
                    'CASH_IN' => $liniUsaha === 'ARS' ? 'PENDAPATAN RECYCLE' : 'Penerimaan Uang Tunai (Cash-In)',
                    'CASH_OUT' => $liniUsaha === 'ARS' ? 'BIAYA RECYCLE' : 'Pengeluaran Uang Tunai (Cash-Out)'
                ] as $category => $categoryLabel)
                    <tr class="category-header-row"><td colspan="12">{{ $categoryLabel }}</td></tr>
                    @forelse($items[$category] as $item)
                        <tr>
                            <td>
                                <span class="coa-code">{{ $item['kode_akun'] }}{{ $item['nama_akun'] ? ' - '.$item['nama_akun'] : '' }}</span>
                                {{ $item['nama_deskripsi'] }}
                            </td>
                            @for($week = 0; $week < 4; $week++)
                                <td class="amount-cell">
                                    <a class="amount-link" title="Buka anggaran {{ $item['nama_deskripsi'] }} · Minggu {{ $week + 1 }}"
                                       href="{{ route('anggaran.index', ['tahun' => $tahun, 'bulan' => $bulan]) }}">
                                        Rp{{ number_format($item['plan'][$week], 0, ',', '.') }}
                                    </a>
                                </td>
                                <td class="amount-cell">
                                    <a class="amount-link" title="Lihat transaksi {{ $item['nama_deskripsi'] }} · Minggu {{ $week + 1 }}"
                                       href="{{ route('laporan.rab.detail', [...$rangeParameters, 'tahun' => $tahun, 'bulan' => $bulan, 'id_deskripsi' => $item['id_deskripsi'], 'minggu' => $week + 1, 'lini' => $liniUsaha]) }}">
                                        Rp{{ number_format($item['actual'][$week], 0, ',', '.') }}
                                    </a>
                                </td>
                            @endfor
                            <td class="amount-cell">Rp{{ number_format($item['budget_total'], 0, ',', '.') }}</td>
                            <td class="amount-cell{{ $item['remaining_budget'] < 0 ? ' amount-negative' : '' }}">
                                @if($item['remaining_budget'] < 0)
                                    (Rp{{ number_format(abs($item['remaining_budget']), 0, ',', '.') }})
                                @else
                                    Rp{{ number_format($item['remaining_budget'], 0, ',', '.') }}
                                @endif
                            </td>
                            <td class="amount-cell">{{ number_format($item['realization_percentage'], 2, ',', '.') }}%</td>
                        </tr>
                    @empty
                        <tr><td colspan="13" class="empty-row">Belum ada pos anggaran untuk kategori ini.</td></tr>
                    @endforelse
                    <tr class="total-row">
                        <td>{{ $category === 'CASH_IN' ? ($liniUsaha === 'ARS' ? 'TOTAL PENDAPATAN RECYCLE' : 'TOTAL PENERIMAAN UANG TUNAI') : ($liniUsaha === 'ARS' ? 'TOTAL BIAYA RECYCLE' : 'TOTAL PENGELUARAN UANG TUNAI') }}</td>
                        @for($week = 0; $week < 4; $week++)
                            <td class="amount-cell">
                                <a class="amount-link" href="{{ route('anggaran.index', ['tahun' => $tahun, 'bulan' => $bulan]) }}">
                                    Rp{{ number_format($totals[$category]['plan'][$week], 0, ',', '.') }}
                                </a>
                            </td>
                            <td class="amount-cell">
                                <a class="amount-link" href="{{ route('laporan.rab.detail', [...$rangeParameters, 'tahun' => $tahun, 'bulan' => $bulan, 'kategori' => $category, 'minggu' => $week + 1, 'lini' => $liniUsaha]) }}">
                                    Rp{{ number_format($totals[$category]['actual'][$week], 0, ',', '.') }}
                                </a>
                            </td>
                        @endfor
                        <td class="amount-cell">Rp{{ number_format($totals[$category]['budget_total'], 0, ',', '.') }}</td>
                        <td class="amount-cell{{ $totals[$category]['remaining_budget'] < 0 ? ' amount-negative' : '' }}">
                            @if($totals[$category]['remaining_budget'] < 0)
                                (Rp{{ number_format(abs($totals[$category]['remaining_budget']), 0, ',', '.') }})
                            @else
                                Rp{{ number_format($totals[$category]['remaining_budget'], 0, ',', '.') }}
                            @endif
                        </td>
                        <td class="amount-cell">{{ number_format($totals[$category]['realization_percentage'], 2, ',', '.') }}%</td>
                    </tr>
                @endforeach
                <tr class="saldo-akhir-row">
                    <td>SALDO AKHIR (KUMULATIF)</td>
                    @for($week = 0; $week < 4; $week++)
                        <td class="amount-cell">
                            <a class="amount-link{{ $endingBalance['plan'][$week] < 0 ? ' amount-negative' : '' }}" href="{{ route('anggaran.index', ['tahun' => $tahun, 'bulan' => $bulan]) }}">
                                @if($endingBalance['plan'][$week] < 0)
                                    (Rp{{ number_format(abs($endingBalance['plan'][$week]), 0, ',', '.') }})
                                @else
                                    Rp{{ number_format($endingBalance['plan'][$week], 0, ',', '.') }}
                                @endif
                            </a>
                        </td>
                        <td class="amount-cell">
                            <a class="amount-link{{ $endingBalance['actual'][$week] < 0 ? ' amount-negative' : '' }}" href="{{ route('laporan.rab.detail', [...$rangeParameters, 'tahun' => $tahun, 'bulan' => $bulan, 'minggu' => $week + 1, 'lini' => $liniUsaha]) }}">
                                @if($endingBalance['actual'][$week] < 0)
                                    (Rp{{ number_format(abs($endingBalance['actual'][$week]), 0, ',', '.') }})
                                @else
                                    Rp{{ number_format($endingBalance['actual'][$week], 0, ',', '.') }}
                                @endif
                            </a>
                        </td>
                    @endfor
                </tr>
            </tbody>
        </table>
        <table class="rab-table rab-print-table">
            <thead>
                <tr>
                    <th>COA / Pos Anggaran</th>
                    @for($week = 1; $week <= 4; $week++)
                        <th>Minggu {{ $week }} ({{ $weekRanges[$week - 1][0] }}-{{ $weekRanges[$week - 1][1] }})</th>
                    @endfor
                    <th>Total Anggaran</th>
                    <th>Sisa Anggaran</th>
                    <th>Persentase Riil</th>
                </tr>
            </thead>
            <tbody>
                @foreach([
                    'CASH_IN' => $liniUsaha === 'ARS' ? 'PENDAPATAN RECYCLE' : 'Penerimaan Uang Tunai (Cash-In)',
                    'CASH_OUT' => $liniUsaha === 'ARS' ? 'BIAYA RECYCLE' : 'Pengeluaran Uang Tunai (Cash-Out)'
                ] as $category => $categoryLabel)
                    <tr class="category-header-row"><td colspan="8">{{ $categoryLabel }}</td></tr>
                    @forelse($items[$category] as $item)
                        <tr>
                            <td>
                                <span class="coa-code">{{ $item['kode_akun'] }}{{ $item['nama_akun'] ? ' - '.$item['nama_akun'] : '' }}</span>
                                {{ $item['nama_deskripsi'] }}
                            </td>
                            @for($week = 0; $week < 4; $week++)
                                <td>
                                    <span class="print-week-value">RAB: {{ $formatPrintAmount($item['plan'][$week]) }}</span>
                                    <span class="print-week-value">Riil: {{ $formatPrintAmount($item['actual'][$week]) }}</span>
                                </td>
                            @endfor
                            <td class="amount-cell">{{ $formatPrintAmount($item['budget_total']) }}</td>
                            <td class="amount-cell">{{ $formatPrintAmount($item['remaining_budget']) }}</td>
                            <td class="amount-cell">{{ number_format($item['realization_percentage'], 2, ',', '.') }}%</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="empty-row">Belum ada pos anggaran untuk kategori ini.</td></tr>
                    @endforelse
                    <tr class="total-row">
                        <td>{{ $category === 'CASH_IN' ? ($liniUsaha === 'ARS' ? 'TOTAL PENDAPATAN RECYCLE' : 'TOTAL PENERIMAAN UANG TUNAI') : ($liniUsaha === 'ARS' ? 'TOTAL BIAYA RECYCLE' : 'TOTAL PENGELUARAN UANG TUNAI') }}</td>
                        @for($week = 0; $week < 4; $week++)
                            <td>
                                <span class="print-week-value">RAB: {{ $formatPrintAmount($totals[$category]['plan'][$week]) }}</span>
                                <span class="print-week-value">Riil: {{ $formatPrintAmount($totals[$category]['actual'][$week]) }}</span>
                            </td>
                        @endfor
                        <td class="amount-cell">{{ $formatPrintAmount($totals[$category]['budget_total']) }}</td>
                        <td class="amount-cell">{{ $formatPrintAmount($totals[$category]['remaining_budget']) }}</td>
                        <td class="amount-cell">{{ number_format($totals[$category]['realization_percentage'], 2, ',', '.') }}%</td>
                    </tr>
                @endforeach
                <tr class="saldo-akhir-row">
                    <td>SALDO AKHIR (KUMULATIF)</td>
                    @for($week = 0; $week < 4; $week++)
                        <td>
                            <span class="print-week-value">RAB: {{ $formatPrintAmount($endingBalance['plan'][$week]) }}</span>
                            <span class="print-week-value">Riil: {{ $formatPrintAmount($endingBalance['actual'][$week]) }}</span>
                        </td>
                    @endfor
                    <td colspan="3"></td>
                </tr>
            </tbody>
        </table>
        </div>
    </div>
    <p class="table-note">Batas minggu: tanggal 1-9, 10-16, 17-23, dan 24 sampai akhir bulan. Saldo akhir adalah saldo berjalan dari penerimaan dikurangi pengeluaran pada bulan tersebut.</p>
</section>
