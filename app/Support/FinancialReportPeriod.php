<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class FinancialReportPeriod
{
    private const MONTHS = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public static function resolve(Request $request): array
    {
        $filters = $request->validate([
            'periode_mode' => ['nullable', 'in:dates,months'],
            'tanggal_mulai' => ['nullable', 'required_if:periode_mode,dates', 'required_with:tanggal_akhir', 'date_format:Y-m-d'],
            'tanggal_akhir' => ['nullable', 'required_if:periode_mode,dates', 'required_with:tanggal_mulai', 'date_format:Y-m-d'],
            'bulan_mulai' => ['nullable', 'required_if:periode_mode,months', 'date_format:Y-m'],
            'bulan_akhir' => ['nullable', 'required_if:periode_mode,months', 'date_format:Y-m'],
            'bulan' => ['sometimes', 'integer', 'between:1,12'],
            'tahun' => ['sometimes', 'integer', 'between:1900,2100'],
        ]);

        if (($filters['periode_mode'] ?? null) === 'months') {
            $start = Carbon::createFromFormat('Y-m', $filters['bulan_mulai'])->startOfMonth();
            $end = Carbon::createFromFormat('Y-m', $filters['bulan_akhir'])->endOfMonth();
        } elseif (
            ($filters['periode_mode'] ?? null) === 'dates'
            || isset($filters['tanggal_mulai'])
            || isset($filters['tanggal_akhir'])
        ) {
            if (empty($filters['tanggal_mulai']) || empty($filters['tanggal_akhir'])) {
                throw ValidationException::withMessages([
                    'tanggal_mulai' => 'Isi tanggal mulai dan tanggal akhir untuk laporan.',
                ]);
            }

            $start = Carbon::createFromFormat('Y-m-d', $filters['tanggal_mulai'])->startOfDay();
            $end = Carbon::createFromFormat('Y-m-d', $filters['tanggal_akhir'])->endOfDay();
        } else {
            $year = (int) ($filters['tahun'] ?? now()->year);
            $month = (int) ($filters['bulan'] ?? now()->month);
            $start = Carbon::create($year, $month, 1)->startOfMonth();
            $end = $start->copy()->endOfMonth();
        }

        if ($start->greaterThan($end)) {
            throw ValidationException::withMessages([
                'tanggal_mulai' => 'Tanggal mulai tidak boleh melewati tanggal akhir.',
                'bulan_mulai' => 'Bulan mulai tidak boleh melewati bulan akhir.',
            ]);
        }

        $months = [];
        $month = $start->copy()->startOfMonth();
        while ($month->lessThanOrEqualTo($end)) {
            $monthStart = $month->copy()->startOfMonth();
            $monthEnd = $month->copy()->endOfMonth();
            $segmentStart = $monthStart->greaterThan($start) ? $monthStart : $start->copy();
            $segmentEnd = $monthEnd->lessThan($end) ? $monthEnd : $end->copy();
            $months[] = [
                'year' => $month->year,
                'month' => $month->month,
                'start' => $segmentStart->toDateString(),
                'end' => $segmentEnd->toDateString(),
                'full_month' => $segmentStart->isSameDay($monthStart) && $segmentEnd->isSameDay($monthEnd),
                'label' => self::MONTHS[$month->month].' '.$month->year,
            ];
            $month->addMonth();
        }

        $fullMonthRange = collect($months)->every(fn (array $period) => $period['full_month']);
        $period = $fullMonthRange
            ? $months[0]['label'].($months[0]['label'] === $months[count($months) - 1]['label']
                ? ''
                : ' – '.$months[count($months) - 1]['label'])
            : ($start->isSameDay($end)
                ? self::formatDate($start)
                : self::formatDate($start).' – '.self::formatDate($end));

        return [
            'start' => $start->toDateString(),
            'end' => $end->toDateString(),
            'month' => $end->month,
            'year' => $end->year,
            'months' => $months,
            'period' => $period,
            'full_month_range' => $fullMonthRange,
            'mode' => $fullMonthRange ? 'months' : 'dates',
        ];
    }

    private static function formatDate(Carbon $date): string
    {
        return $date->day.' '.self::MONTHS[$date->month].' '.$date->year;
    }
}
