@extends('layouts.app')

@section('title', 'Riwayat Aktivitas - SIMAK ATMI')

@section('content')
<style>
    /* PAGE HEADER */
    .header-section {
        margin-bottom: 24px;
    }

    .page-title {
        font-size: 32px;
        font-weight: 800;
        color: #000000;
        margin-bottom: 20px;
    }

    /* CARD CONTAINER UTAMA */
    .log-card {
        background: #FFFFFF;
        border: 1px solid #D1D5DB;
        border-radius: 16px;
        padding: 28px;
        box-shadow: 2px 4px 10px 2px rgba(0, 0, 0, 0.12);
    }

    /* FILTER BAR CONTAINER */
    .filter-action-bar {
        margin-bottom: 24px;
    }

    .filter-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 18px;
    }

    .date-filter-group {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .date-filter-label {
        font-size: 14px;
        font-weight: 700;
        color: #1F2937;
    }

    .input-date-custom {
        padding: 9px 14px;
        background-color: #FFFFFF;
        border: 1px solid #D1D5DB;
        border-radius: 10px;
        font-size: 13px;
        color: #1F2937;
        outline: none;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
    }

    /* TOMBOL TAMPILKAN & REFRESH */
    .btn-tampilkan {
        background-color: #FBAA19;
        color: #FFFFFF;
        border: none;
        padding: 9px 20px;
        border-radius: 10px;
        font-size: 13.5px;
        font-weight: 800;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 4px 10px rgba(251, 170, 25, 0.25);
        transition: opacity 0.2s;
    }

    .btn-refresh {
        background-color: #FBAA19;
        color: #FFFFFF;
        border: none;
        padding: 9px 20px;
        border-radius: 10px;
        font-size: 13.5px;
        font-weight: 800;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 4px 10px rgba(251, 170, 25, 0.25);
        transition: opacity 0.2s;
        text-decoration: none;
    }

    .btn-tampilkan:hover, .btn-refresh:hover { opacity: 0.9; }

    /* SEARCH BOX */
    .search-box-log {
        position: relative;
        width: min(100%, 360px);
    }

    .search-box-log i {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        color: #6B7280;
        font-size: 14px;
    }

    .search-input-log {
        width: 100%;
        padding: 9px 14px 9px 38px;
        background-color: #FFFFFF;
        border: 1px solid #D1D5DB;
        border-radius: 10px;
        font-size: 13px;
        outline: none;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
    }

    /* TABEL LOG AKTIVITAS */
    .table-container {
        width: 100%;
        overflow-x: auto;
        margin-bottom: 20px;
    }

    .log-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13.5px;
    }

    .log-table th {
        border-bottom: 2px solid #E5E7EB;
        padding: 12px 14px;
        text-align: left;
        font-weight: 800;
        color: #000000;
        background-color: #F9FAFB;
    }

    .log-table td {
        border-bottom: 1px solid #E5E7EB;
        padding: 12px 14px;
        color: #1F2937;
        vertical-align: middle;
    }

    .log-table tbody tr:hover {
        background-color: #F9FAFB;
    }

    /* BADGES KHUSUS AKTIVITAS & ROLE */
    .role-badge-table {
        background: #E5E7EB;
        color: #374151;
        font-size: 11px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 12px;
        display: inline-block;
    }

    .badge-action {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 8px;
        font-size: 11.5px;
        font-weight: 700;
        margin-right: 8px;
    }

    .badge-create { background-color: #D1FAE5; color: #065F46; }
    .badge-update { background-color: #DBEAFE; color: #1E40AF; }
    .badge-delete { background-color: #FEE2E2; color: #991B1B; }
    .badge-auth   { background-color: #F3F4F6; color: #374151; }

    /* PAGINASI */
    .pagination-container {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding-top: 10px;
        font-size: 13px;
        color: #4B5563;
    }

    .pagination-controls {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .btn-page {
        background-color: #E5E7EB;
        border: none;
        width: 32px;
        height: 32px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        color: #374151;
        font-size: 12px;
    }
    .btn-page:hover { background-color: #D1D5DB; }

    .page-number {
        font-weight: 700;
        padding: 0 8px;
        color: #000000;
    }

    .btn-page-link {
        text-decoration: none;
    }

    .btn-page-disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }

    .empty-log {
        padding: 28px 14px !important;
        text-align: center;
        color: #6B7280 !important;
    }

    @media (max-width: 640px) {
        .log-card { padding: 18px; }
        .filter-row { align-items: flex-start; }
        .date-filter-group { gap: 8px; }
        .input-date-custom { max-width: 145px; }
        .pagination-container { align-items: flex-start; gap: 12px; flex-direction: column; }
    }
</style>

<!-- HEADER PAGE -->
<div class="header-section">
    <h1 class="page-title">Riwayat Aktivitas</h1>
</div>

<!-- CARD CONTAINER UTAMA -->
<div class="log-card">
    <form action="{{ route('activity-log.index') }}" method="GET" class="filter-action-bar">
        <div class="filter-row">
            <div class="date-filter-group">
                <label for="start_date" class="date-filter-label">Tanggal</label>
                <input id="start_date" name="start_date" type="date" class="input-date-custom" value="{{ $filters['start_date'] ?? '' }}">
                <span aria-hidden="true" style="font-weight: 700; color: #9CA3AF;">-</span>
                <input aria-label="Tanggal akhir" name="end_date" type="date" class="input-date-custom" value="{{ $filters['end_date'] ?? '' }}">
                <button type="submit" class="btn-tampilkan">
                    <i class="fa-solid fa-check"></i> Tampilkan
                </button>
                <a class="btn-refresh" href="{{ route('activity-log.index', request()->query()) }}">
                    <i class="fa-solid fa-rotate-right"></i> Refresh
                </a>
            </div>
        </div>

        <div class="search-box-log">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input id="activity-log-search" type="search" name="search" class="search-input-log" value="{{ $filters['search'] ?? '' }}" placeholder="Cari pengguna atau aktivitas..." aria-label="Cari pengguna atau aktivitas">
        </div>
    </form>

    <!-- TABEL LOG AKTIVITAS -->
    <div class="table-container">
        <table class="log-table">
            <thead>
                <tr>
                    <th style="width: 180px;">Tanggal & Waktu</th>
                    <th style="width: 180px;">Pengguna</th>
                    <th style="width: 130px;">Peran</th>
                    <th>Aktivitas</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($activities as $activity)
                    <tr>
                        <td style="font-weight: 600; color: #4B5563;" title="{{ $activity->created_at->utc()->toIso8601String() }} UTC">
                            {{ $activity->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }}
                        </td>
                        <td style="font-weight: 700;">{{ $activity->user?->nama ?? 'Pengguna tidak diketahui' }}</td>
                        <td><span class="role-badge-table">{{ $activity->user?->peran ?: '—' }}</span></td>
                        <td>
                            <span class="badge-action {{ $activity->action_badge_class }}">
                                <i class="fa-solid {{ $activity->action_icon }}"></i> {{ $activity->action_label }}
                            </span>
                            {{ $activity->display_description }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="empty-log">Tidak ada aktivitas yang sesuai dengan filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- PAGINASI NAVIGASI -->
    <div class="pagination-container">
        <div>
            Menampilkan {{ $activities->firstItem() ?? 0 }} - {{ $activities->lastItem() ?? 0 }}
            dari {{ $activities->total() }} aktivitas
        </div>
        <div class="pagination-controls">
            @if ($activities->onFirstPage())
                <span class="btn-page btn-page-disabled" aria-disabled="true"><i class="fa-solid fa-chevron-left"></i></span>
            @else
                <a class="btn-page btn-page-link" href="{{ $activities->previousPageUrl() }}" aria-label="Halaman sebelumnya"><i class="fa-solid fa-chevron-left"></i></a>
            @endif
            <span class="page-number">{{ $activities->currentPage() }} / {{ $activities->lastPage() }}</span>
            @if ($activities->hasMorePages())
                <a class="btn-page btn-page-link" href="{{ $activities->nextPageUrl() }}" aria-label="Halaman berikutnya"><i class="fa-solid fa-chevron-right"></i></a>
            @else
                <span class="btn-page btn-page-disabled" aria-disabled="true"><i class="fa-solid fa-chevron-right"></i></span>
            @endif
        </div>
    </div>
</div>
<script>
    document.getElementById('activity-log-search').addEventListener('search', function () {
        if (!this.value.trim()) {
            this.form.requestSubmit();
        }
    });
</script>
@endsection