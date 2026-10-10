<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $activities = ActivityLog::query()
            ->with('user:id_user,nama,peran')
            ->when($filters['start_date'] ?? null, function ($query, $startDate) {
                $start = CarbonImmutable::parse($startDate, 'Asia/Jakarta')->startOfDay()->utc();
                $query->where('created_at', '>=', $start);
            })
            ->when($filters['end_date'] ?? null, function ($query, $endDate) {
                $endExclusive = CarbonImmutable::parse($endDate, 'Asia/Jakarta')
                    ->addDay()
                    ->startOfDay()
                    ->utc();
                $query->where('created_at', '<', $endExclusive);
            })
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->whereHas('user', function ($query) use ($search) {
                        $query->where('nama', 'like', "%{$search}%")
                            ->orWhere('peran', 'like', "%{$search}%");
                    })
                        ->orWhere('tipe_aktivitas', 'like', "%{$search}%")
                        ->orWhere('deskripsi', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id_log')
            ->paginate(15)
            ->withQueryString();

        return view('activity-log.index', [
            'activities' => $activities,
            'filters' => $filters,
        ]);
    }
}
