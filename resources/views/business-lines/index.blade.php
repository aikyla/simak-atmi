@extends('layouts.app')

@section('title', 'Pemetaan COA & Lini Usaha - SIMAK ATMI')

@section('content')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/css/tom-select.css">
<style>
    .mapping-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; margin-bottom: 20px; flex-wrap: wrap; }
    .mapping-title { margin: 0 0 8px; color: #111827; font-size: 30px; font-weight: 800; }
    .mapping-card { margin-bottom: 20px; padding: 22px; border: 1px solid #D1D5DB; border-radius: 14px; background: #FFF; box-shadow: 2px 4px 10px rgba(0, 0, 0, .08); }
    .mapping-card h2 { margin: 0 0 14px; color: #111827; font-size: 17px; font-weight: 800; }
    .mapping-note { margin: 12px 0 0; padding: 12px 14px; border-left: 4px solid #FBAA19; border-radius: 7px; color: #713F12; background: #FFFBEB; font-size: 12px; line-height: 1.6; }
    .mapping-alert { margin-bottom: 16px; padding: 12px 16px; border-radius: 8px; font-size: 13px; }
    .mapping-alert.success { color: #166534; background: #DCFCE7; }
    .mapping-alert.error { color: #991B1B; background: #FEE2E2; }
    .mapping-form-grid { display: grid; grid-template-columns: minmax(0, 1.4fr) minmax(0, 1.7fr) minmax(0, .9fr) minmax(0, 1fr) minmax(0, 1fr) 40px; gap: 10px; align-items: end; }
    .mapping-field { display: grid; gap: 6px; min-width: 0; }
    .mapping-field label { color: #374151; font-size: 11px; font-weight: 700; }
    .mapping-control { width: 100%; min-height: 40px; padding: 8px 10px; border: 1px solid #D1D5DB; border-radius: 7px; color: #1F2937; background: #FFF; font-size: 12px; }
    .mapping-button { min-height: 40px; padding: 8px 14px; border: 0; border-radius: 7px; color: #FFF; background: #074768; font-size: 12px; font-weight: 700; cursor: pointer; white-space: nowrap; }
    .mapping-button:hover { opacity: .9; }
    .mapping-add-button { display: inline-flex; box-sizing: border-box; width: 38px; height: 38px; min-height: 38px; align-items: center; justify-content: center; justify-self: center; align-self: end; padding: 0; }
    .mapping-add-icon { font-size: 19px; line-height: 1; }
    .mapping-card .ts-wrapper { width: 100%; min-width: 0; }
    .mapping-card .ts-wrapper.mapping-control { min-height: 0; padding: 0; border: 0; border-radius: 0; background: transparent; }
    .mapping-card .ts-control { box-sizing: border-box; width: 100%; height: 40px; min-height: 40px; padding: 8px 10px; border-color: #D1D5DB; border-radius: 7px; color: #1F2937; font-size: 12px; box-shadow: none; }
    .mapping-card .ts-wrapper.single .ts-control > .item { display: block; min-width: 0; max-width: calc(100% - 16px); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .mapping-card .ts-control input { font-size: 12px; }
    .ts-dropdown { z-index: 9999; }
    .mapping-button.danger { background: #B91C1C; }
    .mapping-button:disabled { opacity: .45; cursor: not-allowed; }
    .mapping-action-save, .mapping-action-delete { display: inline-flex; width: 32px; height: 32px; align-items: center; justify-content: center; border: 0; border-radius: 6px; cursor: pointer; font-size: 14px; }
    .mapping-action-save { color: #15803D; background: rgba(34, 197, 94, .18); }
    .mapping-action-delete { color: #F10000; background: rgba(255, 107, 107, .21); }
    .mapping-action-save:hover, .mapping-action-delete:hover { opacity: .75; }
    .mapping-action-delete:disabled { opacity: .45; cursor: not-allowed; }
    .mapping-filter { display: flex; gap: 10px; align-items: end; flex-wrap: wrap; margin-bottom: 16px; }
    .mapping-filter .mapping-field { min-width: 170px; }
    .mapping-table-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }
    .mapping-table-wrap.scrollable-table-container { max-height: none !important; overflow-y: hidden !important; }
    .mapping-table { width: 100%; min-width: 1080px; table-layout: fixed; border-collapse: collapse; font-size: 12px; }
    .mapping-table th, .mapping-table td { padding: 9px 8px; border: 1px solid #D1D5DB; text-align: left; vertical-align: middle; }
    .mapping-table th:nth-child(1), .mapping-table td:nth-child(1) { width: 17%; }
    .mapping-table th:nth-child(2), .mapping-table td:nth-child(2) { width: 19%; }
    .mapping-table th:nth-child(3), .mapping-table td:nth-child(3) { width: 12%; }
    .mapping-table th:nth-child(4), .mapping-table td:nth-child(4) { width: 16%; }
    .mapping-table th:nth-child(5), .mapping-table td:nth-child(5) { width: 13%; }
    .mapping-table th:nth-child(6), .mapping-table td:nth-child(6) { width: 14%; }
    .mapping-table th:nth-child(7), .mapping-table td:nth-child(7) { width: 9%; }
    .mapping-table td .mapping-control { box-sizing: border-box; min-width: 0; }
    .mapping-table th { color: #111827; background: #FBAA19; font-weight: 800; }
    .mapping-table .actions { display: flex; gap: 6px; align-items: center; }
    .mapping-count { margin: 0 0 10px; color: #6B7280; font-size: 12px; }
    .empty-row { padding: 24px !important; color: #6B7280; text-align: center !important; }
    @media (max-width: 1100px) {
        .mapping-form-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }
    @media (max-width: 760px) {
        .mapping-form-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 560px) {
        .mapping-card { padding: 16px; }
        .mapping-form-grid { grid-template-columns: 1fr; }
        .mapping-add-button { justify-self: center; }
        .mapping-filter .mapping-field { width: 100%; }
        .mapping-filter .mapping-control { width: 100%; }
        .mapping-title { font-size: 25px; }
    }
</style>

<header class="mapping-header">
    <div>
        <h1 class="mapping-title">Pemetaan COA &amp; Lini Usaha</h1>
    </div>
</header>

@if (session('success'))
    <div class="mapping-alert success" role="status">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="mapping-alert error" role="alert">{{ session('error') }}</div>
@endif
@if ($errors->any())
    <div class="mapping-alert error" role="alert">
        <strong>Perubahan belum disimpan:</strong>
        <ul style="margin: 6px 0 0 18px;">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<section class="mapping-card" aria-labelledby="create-mapping-title">
    <h2 id="create-mapping-title">Tambah pemetaan</h2>
    @php
        $newLine = old('lini_usaha', 'EDUKASI');
        $newAccount = $accounts->firstWhere('id_coa', old('id_coa'));
        $newSection = old('allocation_section', $newAccount
            ? \App\Models\MasterDeskripsi::allocationSection($newAccount->kode_akun, $newLine)
            : 'OPERASIONAL');
    @endphp
    <form method="POST" action="{{ route('business-lines.store') }}">
        @csrf
        <div class="mapping-form-grid">
            <div class="mapping-field">
                <label for="new-coa">COA</label>
                <select class="mapping-control mapping-coa-select" id="new-coa" name="id_coa" required>
                    <option value="">Pilih COA</option>
                    @foreach ($accounts as $account)
                        <option value="{{ $account->id_coa }}" data-code="{{ $account->kode_akun }}" @selected(old('id_coa') == $account->id_coa)>
                            {{ $account->kode_akun }} - {{ $account->nama_akun }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="mapping-field">
                <label for="new-name">Nama pos anggaran</label>
                <input class="mapping-control" id="new-name" name="nama_deskripsi" value="{{ old('nama_deskripsi') }}" maxlength="255" required>
            </div>
            <div class="mapping-field">
                <label for="new-category">Kategori transaksi</label>
                <select class="mapping-control" id="new-category" name="kategori" required>
                    @foreach ($categories as $categoryCode => $categoryLabel)
                        <option value="{{ $categoryCode }}" @selected(old('kategori', 'CASH_OUT') === $categoryCode)>{{ $categoryLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="mapping-field">
                <label for="new-line">Lini usaha</label>
                <select class="mapping-control" id="new-line" name="lini_usaha" required>
                    @foreach ($businessLines as $lineCode => $lineLabel)
                        <option value="{{ $lineCode }}" @selected(old('lini_usaha', 'EDUKASI') === $lineCode)>{{ $lineLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="mapping-field" data-create-allocation-field>
                <label for="new-allocation-section">Kelompok biaya</label>
                <select class="mapping-control" id="new-allocation-section" name="allocation_section" data-manual-selection="{{ old('allocation_section') !== null ? 'true' : 'false' }}">
                    @foreach (\App\Models\MasterDeskripsi::ALLOCATION_SECTIONS as $sectionCode => $sectionLabel)
                        <option value="{{ $sectionCode }}" @selected($newSection === $sectionCode)>{{ $sectionLabel }}</option>
                    @endforeach
                </select>
            </div>
            <button class="mapping-button mapping-add-button" type="submit" aria-label="Tambah pemetaan" title="Tambah pemetaan"><i class="fa-solid fa-plus mapping-add-icon" aria-hidden="true"></i></button>
        </div>
    </form>
    <p class="mapping-note">
        Kelompok biaya berlaku pada pos dan lini usaha ini, serta digunakan di Laporan Laba Rugi, Rekap RAB, dan ringkasan dashboard. Pengelompokan awal mengikuti COA; Anda dapat mengubahnya tanpa mengubah lini lain. Perubahan pemetaan dapat mengubah pengelompokan laporan historis.
        Jika COA yang sama dipetakan ke beberapa pos dengan kategori sama, transaksi tidak akan dipetakan otomatis; pilih pos yang tepat pada form transaksi.
    </p>
</section>

<section class="mapping-card" aria-labelledby="mapping-list-title">
    <h2 id="mapping-list-title">Daftar pemetaan</h2>
    <form class="mapping-filter" method="GET" action="{{ route('business-lines.index') }}">
        <div class="mapping-field">
            <label for="filter-line">Lini usaha</label>
            <select class="mapping-control" id="filter-line" name="lini">
                <option value="ALL" @selected($lineFilter === 'ALL')>Semua lini</option>
                @foreach ($businessLines as $lineCode => $lineLabel)
                    <option value="{{ $lineCode }}" @selected($lineFilter === $lineCode)>{{ $lineLabel }}</option>
                @endforeach
            </select>
        </div>
        <div class="mapping-field">
            <label for="filter-category">Kategori</label>
            <select class="mapping-control" id="filter-category" name="kategori">
                <option value="ALL" @selected($categoryFilter === 'ALL')>Semua kategori</option>
                @foreach ($categories as $categoryCode => $categoryLabel)
                    <option value="{{ $categoryCode }}" @selected($categoryFilter === $categoryCode)>{{ $categoryLabel }}</option>
                @endforeach
            </select>
        </div>
        <div class="mapping-field" style="min-width: 240px;">
            <label for="filter-search">Cari COA atau pos</label>
            <input class="mapping-control" id="filter-search" name="search" value="{{ $search }}" placeholder="Kode, nama COA, atau nama pos">
        </div>
        <button class="mapping-button" type="submit">Terapkan filter</button>
    </form>

    <p class="mapping-count">{{ $items->count() }} pemetaan ditemukan</p>
    <div class="mapping-table-wrap scrollable-table-container">
        <table class="mapping-table">
            <thead>
                <tr>
                    <th>COA</th>
                    <th>Nama pos anggaran</th>
                    <th>Kategori</th>
                    <th>Lini usaha</th>
                    <th>Kelompok biaya</th>
                    <th>Penggunaan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $item)
                    <tr data-mapping-row>
                        <td>
                            <form id="update-mapping-{{ $item->id_deskripsi }}" method="POST" action="{{ route('business-lines.update', $item->id_deskripsi) }}">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="lini" value="{{ $lineFilter }}">
                                <input type="hidden" name="filter_kategori" value="{{ $categoryFilter }}">
                                <input type="hidden" name="search" value="{{ $search }}">
                            </form>
                            <select class="mapping-control mapping-coa-select" id="coa-{{ $item->id_deskripsi }}" name="id_coa" form="update-mapping-{{ $item->id_deskripsi }}" required>
                                @foreach ($accounts as $account)
                                    <option value="{{ $account->id_coa }}" @selected((int) $item->id_coa === (int) $account->id_coa)>
                                        {{ $account->kode_akun }} - {{ $account->nama_akun }}
                                    </option>
                                @endforeach
                            </select>
                        </td>
                        <td>
                            <input class="mapping-control" id="name-{{ $item->id_deskripsi }}" name="nama_deskripsi" form="update-mapping-{{ $item->id_deskripsi }}" value="{{ $item->nama_deskripsi }}" maxlength="255" required>
                        </td>
                        <td>
                            <select class="mapping-control" id="category-{{ $item->id_deskripsi }}" name="kategori" form="update-mapping-{{ $item->id_deskripsi }}" required>
                                @foreach ($categories as $categoryCode => $categoryLabel)
                                    <option value="{{ $categoryCode }}" @selected($item->kategori === $categoryCode)>{{ $categoryLabel }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td>
                            <select class="mapping-control" id="line-{{ $item->id_deskripsi }}" name="lini_usaha" form="update-mapping-{{ $item->id_deskripsi }}" required>
                                @foreach ($businessLines as $lineCode => $lineLabel)
                                    <option value="{{ $lineCode }}" @selected($item->lini_usaha === $lineCode)>{{ $lineLabel }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td data-row-allocation-field>
                            @php
                                $resolvedSection = \App\Models\MasterDeskripsi::allocationSection(
                                    $item->coa?->kode_akun,
                                    $item->lini_usaha,
                                    $item->allocation_section
                                );
                            @endphp
                            <select class="mapping-control" name="allocation_section" form="update-mapping-{{ $item->id_deskripsi }}" @disabled($item->kategori !== 'CASH_OUT') @if($item->kategori !== 'CASH_OUT') hidden @endif>
                                @foreach (\App\Models\MasterDeskripsi::ALLOCATION_SECTIONS as $sectionCode => $sectionLabel)
                                    <option value="{{ $sectionCode }}" @selected($resolvedSection === $sectionCode)>{{ $sectionLabel }}</option>
                                @endforeach
                            </select>
                            <span data-no-allocation @if($item->kategori === 'CASH_OUT') hidden @endif>-</span>
                        </td>
                        <td>
                            <span style="color:#4B5563;font-size:11px;">{{ $item->budgets_count }} anggaran · {{ $item->transaksi_count }} transaksi</span>
                        </td>
                        <td>
                            <div class="actions">
                                <button class="mapping-action-save" type="submit" form="update-mapping-{{ $item->id_deskripsi }}" title="Simpan perubahan" aria-label="Simpan perubahan pemetaan">
                                    <i class="fa-solid fa-check" aria-hidden="true"></i>
                                </button>
                                <form method="POST" action="{{ route('business-lines.destroy', $item->id_deskripsi) }}" onsubmit="return confirm('Hapus pemetaan ini? Pos yang sudah memiliki anggaran atau transaksi tidak dapat dihapus.');">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="lini" value="{{ $lineFilter }}">
                                    <input type="hidden" name="kategori" value="{{ $categoryFilter }}">
                                    <input type="hidden" name="search" value="{{ $search }}">
                                    <button class="mapping-action-delete" type="submit" title="Hapus pemetaan" aria-label="Hapus pemetaan" @disabled($item->budgets_count > 0 || $item->transaksi_count > 0)>
                                        <i class="fa-regular fa-trash-can" aria-hidden="true"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td class="empty-row" colspan="7">Belum ada pemetaan yang sesuai filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
<script>
    (function () {
        const newCategory = document.getElementById('new-category');
        const newCoa = document.getElementById('new-coa');
        const newLine = document.getElementById('new-line');
        const newAllocationField = document.querySelector('[data-create-allocation-field]');
        const newAllocationSelect = document.getElementById('new-allocation-section');
        if (newCategory && newCoa && newLine && newAllocationField && newAllocationSelect) {
            let allocationWasManuallySelected = newAllocationSelect.dataset.manualSelection === 'true';
            const updateDefaultAllocation = function () {
                if (allocationWasManuallySelected) {
                    return;
                }

                const selectedAccountOption = newCoa.options[newCoa.selectedIndex];
                const accountCode = selectedAccountOption ? selectedAccountOption.dataset.code || '' : '';
                const section = accountCode.startsWith('1.')
                    ? 'INVESTASI'
                    : (!['PRODUKSI', 'ARS'].includes(newLine.value) && accountCode.startsWith('6.')
                        ? 'OVERHEAD'
                        : 'OPERASIONAL');
                newAllocationSelect.value = section;
            };
            const toggleNewAllocation = function () {
                const isExpense = newCategory.value === 'CASH_OUT';
                newAllocationField.hidden = !isExpense;
                newAllocationSelect.disabled = !isExpense;
                updateDefaultAllocation();
            };
            newAllocationSelect.addEventListener('change', function () {
                allocationWasManuallySelected = true;
            });
            newCoa.addEventListener('change', toggleNewAllocation);
            newLine.addEventListener('change', toggleNewAllocation);
            newCategory.addEventListener('change', toggleNewAllocation);
            toggleNewAllocation();
        }

        document.querySelectorAll('tr[data-mapping-row]').forEach(function (row) {
            const category = row.querySelector('select[id^="category-"]');
            const select = row.querySelector('[name="allocation_section"]');
            const emptyState = row.querySelector('[data-no-allocation]');
            if (!category || !select || !emptyState) {
                return;
            }
            const toggleRowAllocation = function () {
                const isExpense = category.value === 'CASH_OUT';
                select.disabled = !isExpense;
                select.hidden = !isExpense;
                emptyState.hidden = isExpense;
            };
            category.addEventListener('change', toggleRowAllocation);
            toggleRowAllocation();
        });

        const selects = document.querySelectorAll('.mapping-coa-select');
        if (!selects.length) {
            return;
        }

        function initializeSearchableSelects() {
            selects.forEach(function (select) {
                function initializeSelect() {
                    if (select.tomselect) {
                        return;
                    }
                    const searchableSelect = new TomSelect(select, {
                        create: false,
                        maxOptions: null,
                        placeholder: 'Ketik kode atau nama COA...',
                        searchField: ['text'],
                        dropdownParent: 'body',
                    });
                    searchableSelect.focus();
                    searchableSelect.open();
                }

                select.addEventListener('focus', initializeSelect, { once: true });
                select.addEventListener('pointerdown', function (event) {
                    event.preventDefault();
                    initializeSelect();
                }, { once: true });
                select.addEventListener('mousedown', function (event) {
                    event.preventDefault();
                    initializeSelect();
                }, { once: true });
            });
        }

        if (window.TomSelect) {
            initializeSearchableSelects();
            return;
        }

        if (!window.tomSelectLoadPromise) {
            window.tomSelectLoadPromise = new Promise(function (resolve, reject) {
                const script = document.createElement('script');
                script.src = 'https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/js/tom-select.complete.min.js';
                script.onload = function () {
                    if (window.TomSelect) {
                        resolve();
                    } else {
                        reject(new Error('Tom Select did not initialize.'));
                    }
                };
                script.onerror = function () {
                    reject(new Error('Tom Select could not be loaded.'));
                };
                document.head.appendChild(script);
            });
        }

        window.tomSelectLoadPromise.then(initializeSearchableSelects).catch(function (error) {
            console.error('Pencarian COA tidak dapat dimuat:', error);
            if (!document.querySelector('.mapping-coa-search-error')) {
                const alert = document.createElement('div');
                alert.className = 'mapping-alert error mapping-coa-search-error';
                alert.setAttribute('role', 'alert');
                alert.textContent = 'Fitur pencarian COA tidak dapat dimuat. COA tetap dapat dipilih dari daftar.';
                document.querySelector('.mapping-card').prepend(alert);
            }
        });
    })();
</script>
@endsection
