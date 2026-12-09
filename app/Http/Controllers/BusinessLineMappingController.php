<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ChartOfAccount;
use App\Models\MasterDeskripsi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BusinessLineMappingController extends Controller
{
    private const CATEGORIES = [
        'CASH_IN' => 'Uang Masuk',
        'CASH_OUT' => 'Uang Keluar',
    ];

    public function index(Request $request)
    {
        $lineFilter = $request->query('lini', 'ALL');
        if ($lineFilter !== 'ALL' && ! isset(MasterDeskripsi::BUSINESS_LINES[$lineFilter])) {
            $lineFilter = 'ALL';
        }

        $search = trim((string) $request->query('search', ''));
        $categoryFilter = $request->query('kategori', 'ALL');
        if ($categoryFilter !== 'ALL' && ! isset(self::CATEGORIES[$categoryFilter])) {
            $categoryFilter = 'ALL';
        }

        $items = MasterDeskripsi::query()
            ->with('coa:id_coa,kode_akun,nama_akun')
            ->withCount(['budgets', 'transaksi'])
            ->when($lineFilter !== 'ALL', fn ($query) => $query->where('lini_usaha', $lineFilter))
            ->when($categoryFilter !== 'ALL', fn ($query) => $query->where('kategori', $categoryFilter))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('nama_deskripsi', 'like', '%'.$search.'%')
                        ->orWhereHas('coa', function ($coaQuery) use ($search) {
                            $coaQuery->where('kode_akun', 'like', '%'.$search.'%')
                                ->orWhere('nama_akun', 'like', '%'.$search.'%');
                        });
                });
            })
            ->orderBy('lini_usaha')
            ->orderBy('kategori')
            ->orderBy('urutan')
            ->orderBy('nama_deskripsi')
            ->get();

        $accounts = ChartOfAccount::query()
            ->whereNotNull('id_ortu')
            ->where('kode_akun', '!=', '1.120.250')
            ->whereDoesntHave('children')
            ->orderBy('kode_akun')
            ->get(['id_coa', 'kode_akun', 'nama_akun']);

        return view('business-lines.index', [
            'items' => $items,
            'accounts' => $accounts,
            'businessLines' => MasterDeskripsi::BUSINESS_LINES,
            'categories' => self::CATEGORIES,
            'lineFilter' => $lineFilter,
            'categoryFilter' => $categoryFilter,
            'search' => $search,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validatedMapping($request);
        $data['urutan'] = (int) MasterDeskripsi::max('urutan') + 1;
        $mapping = MasterDeskripsi::create($data);

        ActivityLog::record(
            'create',
            "Menambahkan pemetaan COA {$mapping->coa?->kode_akun} ke lini "
                .MasterDeskripsi::BUSINESS_LINES[$mapping->lini_usaha]." melalui pos {$mapping->nama_deskripsi}"
                .($mapping->kategori === 'CASH_OUT' ? ' pada kelompok biaya '.MasterDeskripsi::ALLOCATION_SECTIONS[$mapping->allocation_section] : '')
                .'.'
        );

        return redirect()->route('business-lines.index')
            ->with('success', 'Pemetaan COA ke lini usaha berhasil ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        $mapping = MasterDeskripsi::findOrFail($id);
        $data = $this->validatedMapping($request);
        $previousLine = MasterDeskripsi::BUSINESS_LINES[$mapping->lini_usaha]
            ?? MasterDeskripsi::BUSINESS_LINES[MasterDeskripsi::DEFAULT_BUSINESS_LINE];
        $previousAccountCode = $mapping->coa?->kode_akun ?? 'tanpa COA';
        $previousAllocationSection = $mapping->kategori === 'CASH_OUT'
            ? MasterDeskripsi::allocationSection(
                $mapping->coa?->kode_akun,
                $mapping->lini_usaha,
                $mapping->allocation_section
            )
            : null;

        $mapping->update($data);
        $currentAllocationSection = $mapping->kategori === 'CASH_OUT'
            ? MasterDeskripsi::ALLOCATION_SECTIONS[$mapping->allocation_section]
            : 'tidak berlaku';
        $allocationSectionLog = ($previousAllocationSection !== null || $mapping->kategori === 'CASH_OUT')
            ? ' / kelompok biaya '
                .($previousAllocationSection
                    ? MasterDeskripsi::ALLOCATION_SECTIONS[$previousAllocationSection]
                    : 'tidak berlaku')
                .' menjadi '.$currentAllocationSection
            : '';

        ActivityLog::record(
            'update',
            "Memperbarui pemetaan pos {$mapping->nama_deskripsi}: COA {$previousAccountCode} / {$previousLine} menjadi COA "
                .($mapping->coa?->kode_akun ?? 'tanpa COA').' / '.MasterDeskripsi::BUSINESS_LINES[$mapping->lini_usaha]
                .$allocationSectionLog
                .'.'
        );

        return redirect()->route('business-lines.index', [
            'lini' => $request->input('lini'),
            'kategori' => $request->input('filter_kategori', $request->input('kategori')),
            'search' => $request->input('search'),
        ])
            ->with('success', 'Pemetaan COA berhasil diperbarui.');
    }

    public function destroy(Request $request, int $id)
    {
        $mappingDetails = MasterDeskripsi::with('coa')->findOrFail($id);
        $deleted = DB::transaction(function () use ($id): bool {
            $mapping = MasterDeskripsi::query()
                ->whereKey($id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($mapping->budgets()->exists() || $mapping->transaksi()->exists()) {
                return false;
            }

            return (bool) $mapping->delete();
        });

        if (! $deleted) {
            return redirect()->route('business-lines.index', $request->only(['lini', 'kategori', 'search']))
                ->with('error', 'Pos tidak dapat dihapus karena sudah memiliki anggaran atau digunakan transaksi.');
        }

        ActivityLog::record(
            'delete',
            "Menghapus pemetaan pos {$mappingDetails->nama_deskripsi} pada COA "
                .($mappingDetails->coa?->kode_akun ?? 'tanpa COA').'.'
        );

        return redirect()->route('business-lines.index', $request->only(['lini', 'kategori', 'search']))
            ->with('success', 'Pemetaan COA berhasil dihapus.');
    }

    private function validatedMapping(Request $request): array
    {
        $data = $request->validate([
            'nama_deskripsi' => ['required', 'string', 'max:255'],
            'id_coa' => ['required', 'integer', 'exists:coa,id_coa'],
            'kategori' => ['required', 'in:'.implode(',', array_keys(self::CATEGORIES))],
            'lini_usaha' => ['required', 'in:'.implode(',', array_keys(MasterDeskripsi::BUSINESS_LINES))],
            'allocation_section' => ['nullable', 'in:'.implode(',', array_keys(MasterDeskripsi::ALLOCATION_SECTIONS))],
        ]);

        $account = ChartOfAccount::query()
            ->whereKey($data['id_coa'])
            ->whereNotNull('id_ortu')
            ->where('kode_akun', '!=', '1.120.250')
            ->whereDoesntHave('children')
            ->first(['id_coa', 'kode_akun']);
        if (! $account) {
            throw ValidationException::withMessages([
                'id_coa' => 'Pilih COA detail yang dapat digunakan sebagai akun lawan transaksi.',
            ]);
        }

        $data['nama_deskripsi'] = trim($data['nama_deskripsi']);
        $data['allocation_section'] = $data['kategori'] === 'CASH_OUT'
            ? ($data['allocation_section'] ?? MasterDeskripsi::allocationSection($account->kode_akun, $data['lini_usaha']))
            : null;

        return $data;
    }
}
