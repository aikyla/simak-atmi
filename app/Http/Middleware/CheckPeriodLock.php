<?php

namespace App\Http\Middleware;

use App\Models\PeriodLock;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPeriodLock
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->hasRole('Admin')) {
            return $next($request);
        }

        if ($request->routeIs('anggaran.import') && $this->validPeriod(1, $request->input('tahun'))) {
            $hasClosedPeriod = PeriodLock::query()
                ->where('year', (int) $request->input('tahun'))
                ->where('is_closed', true)
                ->exists();

            if ($hasClosedPeriod) {
                return back()->withErrors([
                    'period' => 'Periode bulan ini telah dikunci oleh Admin, data tidak dapat ditambah atau diubah.',
                ]);
            }
        }

        foreach ($this->periodsFromRequest($request) as [$month, $year]) {
            $isClosed = PeriodLock::query()
                ->where('month', $month)
                ->where('year', $year)
                ->where('is_closed', true)
                ->exists();

            if ($isClosed) {
                return back()->withErrors([
                    'period' => 'Periode bulan ini telah dikunci oleh Admin, data tidak dapat ditambah atau diubah.',
                ]);
            }
        }

        return $next($request);
    }

    /**
     * @return list<array{0:int,1:int}>
     */
    private function periodsFromRequest(Request $request): array
    {
        $periods = [];
        if ($request->routeIs('anggaran.*')) {
            $month = $request->input('bulan');
            $year = $request->input('tahun');

            if ($this->validPeriod($month, $year)) {
                $periods[] = [(int) $month, (int) $year];
            }
        }

        foreach ((array) $request->input('transactions', []) as $transaction) {
            $date = $transaction['transaction_date'] ?? null;
            $this->addDatePeriod($periods, $date);
        }

        $this->addDatePeriod($periods, $request->input('transaction_date'));

        $transaction = $request->route('transaction');
        if (is_object($transaction) && isset($transaction->tgl_transaksi)) {
            $this->addDatePeriod($periods, $transaction->tgl_transaksi);
        }

        return array_values(array_unique($periods, SORT_REGULAR));
    }

    /**
     * @param list<array{0:int,1:int}> $periods
     */
    private function addDatePeriod(array &$periods, mixed $date): void
    {
        if (! is_string($date) || ! preg_match('/^(\d{4})-(\d{1,2})-\d{1,2}/', $date, $matches)) {
            return;
        }

        if ($this->validPeriod((int) $matches[2], (int) $matches[1])) {
            $periods[] = [(int) $matches[2], (int) $matches[1]];
        }
    }

    private function validPeriod(mixed $month, mixed $year): bool
    {
        return is_numeric($month)
            && is_numeric($year)
            && (int) $month >= 1
            && (int) $month <= 12
            && (int) $year >= 2000
            && (int) $year <= 2100;
    }
}
