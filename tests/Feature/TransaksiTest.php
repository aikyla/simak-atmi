<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Budget;
use App\Models\ChartOfAccount;
use App\Models\DetailTransaksi;
use App\Models\MasterDeskripsi;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class TransaksiTest extends TestCase
{
    private User $user;

    private ChartOfAccount $cashAccount;

    private ChartOfAccount $bankAccount;

    private array $bankAccounts;

    private ChartOfAccount $revenueAccount;

    private ChartOfAccount $expenseAccount;

    private MasterDeskripsi $incomeBudget;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('detail_transaksi');
        Schema::dropIfExists('transaksi');
        Schema::dropIfExists('budgets');
        Schema::dropIfExists('simak_migration_objects');
        Schema::dropIfExists('master_deskripsi');
        Schema::dropIfExists('coa');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->id('id_user');
            $table->string('nama');
            $table->string('username')->unique();
            $table->string('sandi');
            $table->string('peran');
            $table->timestamps();
        });
        Schema::create('coa', function (Blueprint $table) {
            $table->id('id_coa');
            $table->string('kode_akun')->unique();
            $table->string('nama_akun');
            $table->unsignedBigInteger('id_ortu')->nullable();
            $table->string('tipe_akun');
            $table->string('normal_balance');
            $table->timestamps();
        });
        Schema::create('master_deskripsi', function (Blueprint $table) {
            $table->id('id_deskripsi');
            $table->unsignedBigInteger('id_coa')->nullable();
            $table->string('nama_deskripsi');
            $table->enum('kategori', ['CASH_IN', 'CASH_OUT']);
            $table->enum('lini_usaha', ['TRAINING', 'EDUKASI', 'PRODUKSI', 'ARS'])->default('EDUKASI');
            $table->string('allocation_section', 20)->nullable();
            $table->integer('urutan')->default(0);
            $table->timestamps();
        });
        Schema::create('budgets', function (Blueprint $table) {
            $table->id('id_budget');
            $table->unsignedBigInteger('id_deskripsi');
            $table->string('tahun', 4);
            $table->tinyInteger('bulan');
            $table->decimal('minggu_1', 15, 2)->default(0);
            $table->decimal('minggu_2', 15, 2)->default(0);
            $table->decimal('minggu_3', 15, 2)->default(0);
            $table->decimal('minggu_4', 15, 2)->default(0);
            $table->decimal('total_anggaran', 15, 2)->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        $migration = require database_path('migrations/2026_09_28_000000_create_transaksi_tables.php');
        $migration->up();

        $this->user = User::create([
            'nama' => 'Test User',
            'username' => 'finance-test',
            'sandi' => 'test',
            'peran' => 'Admin',
        ]);
        $this->actingAs($this->user);

        $cashParent = $this->createAccount('1.110.200', 'KAS POLITEKNIK');
        $bankParent = $this->createAccount('1.120.200', 'BANK POLITEKNIK');
        $revenueParent = $this->createAccount('4.100.000', 'PENDAPATAN');
        $expenseParent = $this->createAccount('5.100.000', 'BEBAN');

        $this->cashAccount = $this->createAccount('1.110.210', 'Kas Besar Politeknik', $cashParent->id_coa);
        $this->createAccount('1.110.220', 'Advance Kas Besar Politeknik', $cashParent->id_coa);
        $bankAccountDefinitions = [
            ['1.120.210', 'BCA Beasiswa (8731323232)'],
            ['1.120.220', 'Bank Niaga IDR (9250100266001)'],
            ['1.120.230', 'BCA IDR (8730012111)'],
            ['1.120.240', 'BCA Virtual Account (0946514777)'],
            ['1.120.250', 'BNI (5778577872)'],
            ['1.120.260', 'Deposito Politeknik (BCA)'],
            ['1.120.270', 'Bank Mandiri (156-00-2389724-4)'],
        ];
        $this->bankAccounts = array_map(
            fn ($account) => $this->createAccount($account[0], $account[1], $bankParent->id_coa),
            $bankAccountDefinitions
        );
        $this->bankAccount = $this->bankAccounts[0];
        $this->revenueAccount = $this->createAccount('4.100.010', 'Pendapatan Kuliah', $revenueParent->id_coa);
        $this->expenseAccount = $this->createAccount('5.100.010', 'Beban Gaji', $expenseParent->id_coa);
        $this->incomeBudget = MasterDeskripsi::create([
            'id_coa' => $this->revenueAccount->id_coa,
            'nama_deskripsi' => 'Penerimaan Kuliah',
            'kategori' => 'CASH_IN',
            'urutan' => 1,
        ]);
    }

    public function test_single_transaction_creates_balanced_journal_and_activity_log(): void
    {
        $response = $this->post(route('transaksi.store'), [
            'input_mode' => 'single',
            'transactions' => [[
                'transaction_date' => '2026-09-28',
                'fund_type' => 'cash',
                'source_coa_id' => $this->cashAccount->id_coa,
                'type' => 'income',
                'counterpart_coa_id' => $this->revenueAccount->id_coa,
                'description' => 'Penerimaan kuliah',
                'id_deskripsi' => $this->incomeBudget->id_deskripsi,
                'amount' => 'Rp 1.250',
            ]],
        ]);

        $response->assertRedirect(route('transaksi.index'));
        $this->assertDatabaseHas('transaksi', [
            'sumber_dana' => 'kas',
            'id_sumber_coa' => $this->cashAccount->id_coa,
            'created_by' => $this->user->id_user,
            'id_deskripsi' => $this->incomeBudget->id_deskripsi,
        ]);
        $transaction = Transaksi::firstOrFail();
        $sourceDetail = DetailTransaksi::where('id_transaksi', $transaction->id_transaksi)
            ->where('id_coa', $transaction->id_sumber_coa)
            ->first();
        $this->assertNotNull($sourceDetail);
        $this->assertDatabaseHas('detail_transaksi', [
            'id_coa' => $this->cashAccount->id_coa,
            'debit' => 1250,
            'kredit' => 0,
        ]);
        $this->assertDatabaseHas('detail_transaksi', [
            'id_coa' => $this->revenueAccount->id_coa,
            'debit' => 0,
            'kredit' => 1250,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'id_user' => $this->user->id_user,
            'tipe_aktivitas' => 'create',
            'deskripsi' => 'Membuat transaksi kas uang masuk sebesar Rp 1.250 untuk Penerimaan Kuliah.',
        ]);
        $this->assertDatabaseMissing('activity_logs', [
            'deskripsi' => 'Membuat transaksi #'.$transaction->id_transaksi.': Penerimaan kuliah',
        ]);
    }

    public function test_transaction_is_linked_to_the_unique_rab_position_for_its_coa(): void
    {
        $trainingExpense = MasterDeskripsi::create([
            'id_coa' => $this->expenseAccount->id_coa,
            'nama_deskripsi' => 'Biaya Training',
            'kategori' => 'CASH_OUT',
            'lini_usaha' => 'TRAINING',
            'urutan' => 2,
        ]);

        $this->post(route('transaksi.store'), [
            'input_mode' => 'single',
            'transactions' => [[
                'transaction_date' => '2026-09-28',
                'fund_type' => 'cash',
                'source_coa_id' => $this->cashAccount->id_coa,
                'type' => 'expense',
                'counterpart_coa_id' => $this->expenseAccount->id_coa,
                'description' => 'Pengadaan training',
                'amount' => '2500',
            ]],
        ])
            ->assertRedirect(route('transaksi.index'));

        $this->assertDatabaseHas('transaksi', [
            'id_deskripsi' => $trainingExpense->id_deskripsi,
            'deskripsi' => 'Pengadaan training',
        ]);
    }

    public function test_transaction_requires_a_position_when_coa_maps_to_multiple_business_lines(): void
    {
        $positions = [];
        foreach (['EDUKASI', 'PRODUKSI'] as $index => $line) {
            $positions[$line] = MasterDeskripsi::create([
                'id_coa' => $this->expenseAccount->id_coa,
                'nama_deskripsi' => 'Pos biaya '.$line,
                'kategori' => 'CASH_OUT',
                'lini_usaha' => $line,
                'urutan' => $index + 2,
            ]);
        }

        $this->from(route('transaksi.index'))->post(route('transaksi.store'), [
            'input_mode' => 'single',
            'transactions' => [[
                'transaction_date' => '2026-09-28',
                'fund_type' => 'cash',
                'source_coa_id' => $this->cashAccount->id_coa,
                'type' => 'expense',
                'counterpart_coa_id' => $this->expenseAccount->id_coa,
                'description' => 'Biaya dengan COA ambigu',
                'amount' => '2500',
            ]],
        ])
            ->assertRedirect(route('transaksi.index'))
            ->assertSessionHasErrors('transactions.0.id_deskripsi');

        $this->assertDatabaseMissing('transaksi', ['deskripsi' => 'Biaya dengan COA ambigu']);

        $this->post(route('transaksi.store'), [
            'input_mode' => 'single',
            'transactions' => [[
                'transaction_date' => '2026-09-28',
                'fund_type' => 'bank',
                'source_coa_id' => $this->bankAccount->id_coa,
                'type' => 'expense',
                'counterpart_coa_id' => $this->expenseAccount->id_coa,
                'description' => 'Biaya dengan COA ambigu',
                'id_deskripsi' => $positions['PRODUKSI']->id_deskripsi,
                'amount' => '2500',
            ]],
        ])
            ->assertRedirect(route('transaksi.index'));

        $this->assertDatabaseHas('transaksi', [
            'id_deskripsi' => $positions['PRODUKSI']->id_deskripsi,
            'deskripsi' => 'Biaya dengan COA ambigu',
        ]);
    }

    public function test_bank_ledger_displays_each_transaction_as_debit_or_credit_and_admin_can_manage_it(): void
    {
        $this->post(route('transaksi.bulk'), [
            'transactions' => [
                [
                    'transaction_date' => '2026-09-28',
                    'fund_type' => 'bank',
                    'source_coa_id' => $this->bankAccount->id_coa,
                    'type' => 'income',
                    'counterpart_coa_id' => $this->revenueAccount->id_coa,
                    'description' => 'Setoran bank',
                    'amount' => '10000',
                ],
                [
                    'transaction_date' => '2026-09-29',
                    'fund_type' => 'bank',
                    'source_coa_id' => $this->bankAccount->id_coa,
                    'type' => 'expense',
                    'counterpart_coa_id' => $this->expenseAccount->id_coa,
                    'description' => 'Biaya bank',
                    'amount' => '2500',
                ],
            ],
        ])->assertRedirect(route('transaksi.index'));

        $income = Transaksi::where('deskripsi', 'Setoran bank')->firstOrFail();
        $expense = Transaksi::where('deskripsi', 'Biaya bank')->firstOrFail();
        $ledgerUrl = route('buku-kas.index', [
            'account' => $this->bankAccount->id_coa,
            'month' => 9,
            'year' => 2026,
        ]);

        $this->get($ledgerUrl)
            ->assertOk()
            ->assertSee('Aksi')
            ->assertSee('Edit')
            ->assertSee('Hapus')
            ->assertViewHas('transactions', function ($transactions) use ($income, $expense) {
                $rows = $transactions->getCollection()->keyBy('transactionId');

                return $rows[$income->id_transaksi]->debit === 10000.0
                    && $rows[$income->id_transaksi]->credit === 0.0
                    && $rows[$expense->id_transaksi]->debit === 0.0
                    && $rows[$expense->id_transaksi]->credit === 2500.0;
            });

        $this->put(route('buku-kas.transactions.update', $income), [
            'account' => $this->bankAccount->id_coa,
            'month' => 9,
            'year' => 2026,
            'transaction_date' => '2026-09-30',
            'description' => 'Setoran bank diperbarui',
            'amount' => '12500',
        ])->assertRedirect();
        $this->assertDatabaseHas('transaksi', [
            'id_transaksi' => $income->id_transaksi,
            'deskripsi' => 'Setoran bank diperbarui',
            'tgl_transaksi' => '2026-09-30',
        ]);
        $this->assertDatabaseHas('detail_transaksi', [
            'id_transaksi' => $income->id_transaksi,
            'id_coa' => $this->bankAccount->id_coa,
            'debit' => 12500,
            'kredit' => 0,
        ]);

        $this->delete(route('buku-kas.transactions.destroy', $expense), [
            'account' => $this->bankAccount->id_coa,
            'month' => 9,
            'year' => 2026,
        ])->assertRedirect();
        $this->assertDatabaseMissing('transaksi', ['id_transaksi' => $expense->id_transaksi]);
        $this->assertDatabaseHas('transaksi', ['id_transaksi' => $income->id_transaksi]);
    }

    public function test_bank_ledger_edit_can_assign_an_unmapped_transaction_to_a_business_line(): void
    {
        $productionPosition = MasterDeskripsi::create([
            'id_coa' => $this->expenseAccount->id_coa,
            'nama_deskripsi' => 'Biaya Produksi',
            'kategori' => 'CASH_OUT',
            'lini_usaha' => 'PRODUKSI',
            'urutan' => 2,
        ]);
        MasterDeskripsi::create([
            'id_coa' => $this->expenseAccount->id_coa,
            'nama_deskripsi' => 'Biaya Edukasi',
            'kategori' => 'CASH_OUT',
            'lini_usaha' => 'EDUKASI',
            'urutan' => 3,
        ]);
        $transaction = Transaksi::create([
            'no_ref' => 'TRX-OLD-001',
            'tgl_transaksi' => '2026-09-28',
            'sumber_dana' => 'bank',
            'id_sumber_coa' => $this->bankAccount->id_coa,
            'id_deskripsi' => null,
            'deskripsi' => 'Transaksi bank lama',
            'created_by' => $this->user->id_user,
        ]);
        DetailTransaksi::create([
            'id_transaksi' => $transaction->id_transaksi,
            'id_coa' => $this->bankAccount->id_coa,
            'debit' => 0,
            'kredit' => 2500,
        ]);
        DetailTransaksi::create([
            'id_transaksi' => $transaction->id_transaksi,
            'id_coa' => $this->expenseAccount->id_coa,
            'debit' => 2500,
            'kredit' => 0,
        ]);

        $this->put(route('buku-kas.transactions.update', $transaction), [
            'account' => $this->bankAccount->id_coa,
            'month' => 9,
            'year' => 2026,
            'no_ref' => 'TRX-OLD-001',
            'fund_type' => 'bank',
            'source_coa_id' => $this->bankAccount->id_coa,
            'transaction_date' => '2026-09-28',
            'description' => 'Transaksi bank lama',
            'amount' => '2500',
            'type' => 'kredit',
            'coa_id' => $this->expenseAccount->id_coa,
            'id_deskripsi' => $productionPosition->id_deskripsi,
        ])->assertRedirect(route('buku-kas.index'));

        $this->assertDatabaseHas('transaksi', [
            'id_transaksi' => $transaction->id_transaksi,
            'id_deskripsi' => $productionPosition->id_deskripsi,
        ]);

        $this->get(route('laporan.laba-rugi', [
            'bulan' => 9,
            'tahun' => 2026,
            'lini' => 'PRODUKSI',
        ]))
            ->assertOk()
            ->assertSee('Biaya Produksi')
            ->assertSee('Rp2.500');
    }

    public function test_general_ledger_parent_link_shows_transactions_posted_to_child_accounts(): void
    {
        $revenueParent = $this->createAccount('4.130.500', 'PENDAPATAN TRAINING');
        $trainingRevenue = $this->createAccount('4.130.530', 'Training', $revenueParent->id_coa);
        foreach ([
            ['45 juta', 45000000],
            ['2,5 juta', 2500000],
        ] as [$description, $amount]) {
            $transaction = Transaksi::create([
                'no_ref' => 'TRX-'.$description,
                'tgl_transaksi' => '2026-12-04',
                'sumber_dana' => 'bank',
                'id_sumber_coa' => $this->bankAccount->id_coa,
                'deskripsi' => 'Pendapatan Training '.$description,
                'created_by' => $this->user->id_user,
            ]);
            DetailTransaksi::create([
                'id_transaksi' => $transaction->id_transaksi,
                'id_coa' => $this->bankAccount->id_coa,
                'debit' => $amount,
                'kredit' => 0,
            ]);
            DetailTransaksi::create([
                'id_transaksi' => $transaction->id_transaksi,
                'id_coa' => $trainingRevenue->id_coa,
                'debit' => 0,
                'kredit' => $amount,
            ]);
        }

        $this->get(route('buku-kas.index', [
            'coa_id' => $revenueParent->id_coa,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
        ]))
            ->assertOk()
            ->assertSee('Buku Besar Akun')
            ->assertSee('Pendapatan Training 45 juta')
            ->assertSee('Pendapatan Training 2,5 juta')
            ->assertSee('Rp47.500.000')
            ->assertViewHas('transactions', fn ($transactions) => $transactions->getCollection()
                ->whereNotNull('transactionId')
                ->count() === 2);
    }

    public function test_budget_total_is_derived_from_weekly_amounts(): void
    {
        $budget = Budget::create([
            'id_deskripsi' => $this->incomeBudget->id_deskripsi,
            'tahun' => '2026',
            'bulan' => 9,
            'minggu_1' => 100.25,
            'minggu_2' => 200.25,
            'minggu_3' => 300.25,
            'minggu_4' => 400.25,
        ]);

        $this->assertEquals(1001.00, (float) $budget->fresh()->total_anggaran);
    }

    public function test_staf_can_create_budgets_but_cannot_change_existing_budget_values(): void
    {
        $existingBudget = Budget::create([
            'id_deskripsi' => $this->incomeBudget->id_deskripsi,
            'tahun' => '2026',
            'bulan' => 9,
            'minggu_1' => 100,
            'minggu_2' => 0,
            'minggu_3' => 0,
            'minggu_4' => 0,
            'created_by' => $this->user->id_user,
        ]);
        $newBudgetItem = MasterDeskripsi::create([
            'id_coa' => $this->expenseAccount->id_coa,
            'nama_deskripsi' => 'Biaya operasional baru',
            'kategori' => 'CASH_OUT',
            'urutan' => 2,
        ]);
        $this->user->update(['peran' => 'Staf']);

        $this->get(route('anggaran.index', ['tahun' => 2026, 'bulan' => 9]))
            ->assertOk()
            ->assertDontSee('Edit Pos')
            ->assertDontSee('Hapus Pos');

        $this->post(route('anggaran.store'), [
            'tahun' => 2026,
            'bulan' => 9,
            'anggaran' => [
                $this->incomeBudget->id_deskripsi => [
                    'minggu_1' => '100',
                    'minggu_2' => '0',
                    'minggu_3' => '0',
                    'minggu_4' => '0',
                ],
                $newBudgetItem->id_deskripsi => [
                    'minggu_1' => '50',
                    'minggu_2' => '0',
                    'minggu_3' => '0',
                    'minggu_4' => '0',
                ],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('budgets', [
            'id_deskripsi' => $newBudgetItem->id_deskripsi,
            'minggu_1' => 50,
        ]);

        $this->from(route('anggaran.index', ['tahun' => 2026, 'bulan' => 9]))
            ->post(route('anggaran.store'), [
                'tahun' => 2026,
                'bulan' => 9,
                'anggaran' => [
                    $this->incomeBudget->id_deskripsi => [
                        'minggu_1' => '200',
                        'minggu_2' => '0',
                        'minggu_3' => '0',
                        'minggu_4' => '0',
                    ],
                    $newBudgetItem->id_deskripsi => [
                        'minggu_1' => '50',
                        'minggu_2' => '0',
                        'minggu_3' => '0',
                        'minggu_4' => '0',
                    ],
                ],
            ])
            ->assertSessionHasErrors('anggaran');
        $this->assertSame(100.0, (float) $existingBudget->fresh()->minggu_1);
    }

    public function test_supervisor_cannot_see_or_use_copy_previous_month_structure(): void
    {
        Budget::create([
            'id_deskripsi' => $this->incomeBudget->id_deskripsi,
            'tahun' => '2026',
            'bulan' => 9,
            'minggu_1' => 100,
            'minggu_2' => 0,
            'minggu_3' => 0,
            'minggu_4' => 0,
            'created_by' => $this->user->id_user,
        ]);

        $this->user->update(['peran' => 'Supervisor']);

        // Supervisor bersifat read-only: halaman anggaran tidak dapat diakses sama sekali.
        $this->get(route('anggaran.index', ['tahun' => 2026, 'bulan' => 10]))
            ->assertForbidden();

        // Pencegahan di sisi server: parameter copy tidak berlaku walau URL ditulis manual.
        $this->get(route('anggaran.index', [
            'tahun' => 2026,
            'bulan' => 10,
            'copy_from_bulan' => 9,
            'copy_from_tahun' => 2026,
        ]))->assertForbidden();
    }

    public function test_staf_can_see_copy_previous_month_structure_button(): void
    {
        $this->user->update(['peran' => 'Staf']);

        $this->get(route('anggaran.index', ['tahun' => 2026, 'bulan' => 10]))
            ->assertOk()
            ->assertSee('Salin Struktur Bulan Lalu')
            ->assertSee('copyStructureModal');
    }

    public function test_coa_rab_and_budget_changes_are_written_to_activity_log(): void
    {
        $this->post(route('coa.store'), [
            'kode_akun' => '5.900.010',
            'nama_akun' => 'Beban Pelatihan',
        ])->assertRedirect(route('coa.index'));

        $coa = ChartOfAccount::where('kode_akun', '5.900.010')->firstOrFail();
        $this->assertDatabaseHas('activity_logs', [
            'tipe_aktivitas' => 'create',
            'deskripsi' => 'Menambahkan akun COA Beban Pelatihan dengan kode 5.900.010.',
        ]);

        $this->put(route('coa.update', $coa), [
            'kode_akun' => '5.900.011',
            'nama_akun' => 'Beban Pengembangan',
        ])->assertRedirect(route('coa.index'));
        $this->assertDatabaseHas('activity_logs', [
            'tipe_aktivitas' => 'update',
            'deskripsi' => 'Memperbarui akun COA Beban Pengembangan dengan kode 5.900.011.',
        ]);

        $this->delete(route('coa.destroy', $coa))->assertRedirect(route('coa.index'));
        $this->assertDatabaseHas('activity_logs', [
            'tipe_aktivitas' => 'delete',
            'deskripsi' => 'Menghapus akun COA Beban Pengembangan dengan kode 5.900.011.',
        ]);

        $this->post(route('anggaran.storeDeskripsi'), [
            'nama_deskripsi' => 'Kegiatan Sosialisasi',
            'id_coa' => $this->revenueAccount->id_coa,
            'kategori' => 'CASH_IN',
        ])->assertRedirect();

        $activityItem = MasterDeskripsi::where('nama_deskripsi', 'Kegiatan Sosialisasi')->firstOrFail();
        $this->assertDatabaseHas('activity_logs', [
            'tipe_aktivitas' => 'create',
            'deskripsi' => 'Menambahkan pos RAB Kegiatan Sosialisasi untuk uang masuk.',
        ]);

        $this->put(route('anggaran.deskripsi.update', $activityItem), [
            'nama_deskripsi' => 'Seminar Sosialisasi',
            'id_coa' => $this->revenueAccount->id_coa,
            'kategori' => 'CASH_IN',
        ])->assertRedirect();
        $this->assertDatabaseHas('activity_logs', [
            'tipe_aktivitas' => 'update',
            'deskripsi' => 'Mengubah nama pos RAB dari Kegiatan Sosialisasi menjadi Seminar Sosialisasi.',
        ]);

        $activityItem->refresh();
        $this->delete(route('anggaran.deskripsi.destroy', $activityItem))->assertRedirect();
        $this->assertDatabaseHas('activity_logs', [
            'tipe_aktivitas' => 'delete',
            'deskripsi' => 'Menghapus pos RAB Seminar Sosialisasi.',
        ]);

        $budgetPayload = [
            'tahun' => 2026,
            'bulan' => 9,
            'anggaran' => [
                $this->incomeBudget->id_deskripsi => [
                    'minggu_1' => '1000000',
                    'minggu_2' => '500000',
                    'minggu_3' => '0',
                    'minggu_4' => '0',
                ],
            ],
        ];
        $this->post(route('anggaran.store'), $budgetPayload)->assertRedirect();
        $this->assertDatabaseHas('activity_logs', [
            'tipe_aktivitas' => 'create',
            'deskripsi' => 'Menambahkan anggaran RAB untuk Penerimaan Kuliah sebesar Rp 1.500.000.',
        ]);

        $budgetPayload['anggaran'][$this->incomeBudget->id_deskripsi]['minggu_1'] = '2000000';

        $unchangedItem = MasterDeskripsi::create([
            'id_coa' => $this->expenseAccount->id_coa,
            'nama_deskripsi' => 'Biaya Operasional Tetap',
            'kategori' => 'CASH_OUT',
            'urutan' => 2,
        ]);
        Budget::create([
            'id_deskripsi' => $unchangedItem->id_deskripsi,
            'tahun' => 2026,
            'bulan' => 9,
            'minggu_1' => 750000,
            'minggu_2' => 0,
            'minggu_3' => 0,
            'minggu_4' => 0,
            'created_by' => $this->user->id_user,
        ]);
        $budgetPayload['anggaran'][$unchangedItem->id_deskripsi] = [
            'minggu_1' => '750000',
            'minggu_2' => '0',
            'minggu_3' => '0',
            'minggu_4' => '0',
        ];

        $this->post(route('anggaran.store'), $budgetPayload)->assertRedirect();
        $this->assertDatabaseHas('activity_logs', [
            'tipe_aktivitas' => 'update',
            'deskripsi' => 'Memperbarui anggaran RAB untuk Penerimaan Kuliah sebesar Rp 2.500.000.',
        ]);
        $this->assertSame(
            1,
            ActivityLog::where('tipe_aktivitas', 'update')
                ->where('deskripsi', 'like', 'Memperbarui anggaran RAB%')
                ->count()
        );
    }

    public function test_budget_item_with_transaction_history_cannot_be_deleted(): void
    {
        Transaksi::create([
            'tgl_transaksi' => '2026-09-28',
            'sumber_dana' => 'kas',
            'id_sumber_coa' => $this->cashAccount->id_coa,
            'id_deskripsi' => $this->incomeBudget->id_deskripsi,
            'deskripsi' => 'Penerimaan yang telah dicatat',
            'created_by' => $this->user->id_user,
        ]);

        $this->assertFalse($this->incomeBudget->delete());
        $this->assertDatabaseHas('master_deskripsi', [
            'id_deskripsi' => $this->incomeBudget->id_deskripsi,
        ]);
    }

    public function test_adding_an_existing_coa_number_returns_a_clear_validation_message(): void
    {
        $this->from(route('coa.index'))
            ->post(route('coa.store'), [
                'kode_akun' => ' '.$this->expenseAccount->kode_akun.' ',
                'nama_akun' => 'Akun Duplikat',
            ])
            ->assertRedirect(route('coa.index'))
            ->assertSessionHasErrors([
                'kode_akun' => 'No. COA ini sudah terdaftar. Silakan gunakan nomor COA lain agar tidak terjadi duplikasi.',
            ]);

        $this->assertDatabaseMissing('coa', [
            'nama_akun' => 'Akun Duplikat',
        ]);
    }

    public function test_input_page_shows_cash_and_bank_accounts_from_the_coa(): void
    {
        $this->get(route('transaksi.index'))
            ->assertOk()
            ->assertSee('Single Input')
            ->assertSee('Buku Bank')
            ->assertSee('1.120.210 - BCA Beasiswa (8731323232)')
            ->assertSee('1.120.270 - Bank Mandiri (156-00-2389724-4)')
            ->assertDontSee('BNI (5778577872)')
            ->assertSee('1.110.210 - Kas Besar Politeknik')
            ->assertSee('1.110.220 - Advance Kas Besar Politeknik')
            ->assertSee('8.190.000 - Pendapatan (Beban) Hasil Rekonsiliasi')
            ->assertSee('Kode & Nama COA', false)
            ->assertSee('transaction-counterpart-select', false)
            ->assertSee('transaction-coa-search-input', false)
            ->assertDontSee('TomSelect', false)
            ->assertDontSee('tom-select@', false)
            ->assertSee('Pos menghubungkan realisasi ke lini usaha')
            ->assertSee('Pendapatan Kuliah')
            ->assertSee('Sumber Kas / Rekening Bank')
            ->assertDontSee('Tanggal Transaksi Default')
            ->assertDontSee('COA Sumber')
            ->assertDontSee('1.120.110 - BCA Yayasan')
            ->assertDontSee('KAS YKA');
    }

    public function test_bulk_transaction_saves_all_rows_and_rejects_mismatched_source_category(): void
    {
        $rows = [
            [
                'transaction_date' => '2026-09-28',
                'fund_type' => 'cash',
                'source_coa_id' => $this->cashAccount->id_coa,
                'type' => 'income',
                'counterpart_coa_id' => $this->revenueAccount->id_coa,
                'description' => 'Kas masuk',
                'amount' => '10000',
            ],
            [
                'transaction_date' => '2026-09-28',
                'fund_type' => 'bank',
                'source_coa_id' => $this->bankAccount->id_coa,
                'type' => 'expense',
                'counterpart_coa_id' => $this->expenseAccount->id_coa,
                'description' => 'Pembayaran beban',
                'amount' => '2500',
            ],
        ];

        $this->post(route('transaksi.bulk'), ['transactions' => $rows])
            ->assertRedirect(route('transaksi.index'));

        $this->assertDatabaseCount('transaksi', 2);
        $this->assertDatabaseCount('detail_transaksi', 4);
        $this->assertDatabaseCount('activity_logs', 2);
        foreach (Transaksi::with('details')->get() as $transaction) {
            $this->assertEquals(
                (float) $transaction->details->sum('debit'),
                (float) $transaction->details->sum('kredit')
            );
        }
        $this->assertDatabaseHas('transaksi', [
            'sumber_dana' => 'bank',
            'id_sumber_coa' => $this->bankAccount->id_coa,
        ]);

        $rows[0]['fund_type'] = 'bank';
        $rows[0]['source_coa_id'] = $this->cashAccount->id_coa;
        $this->from(route('transaksi.index'))
            ->post(route('transaksi.bulk'), ['transactions' => [$rows[0]]])
            ->assertSessionHasErrors('transactions.0.source_coa_id');

        $this->assertDatabaseCount('transaksi', 2);
    }

    public function test_excel_import_creates_transaction_from_template_columns(): void
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['tanggal', 'sumber', 'jenis', 'kode coa sumber', 'kode coa lawan', 'deskripsi', 'nominal', 'pos rab'],
            ['2026-09-28', 'kas', 'uang masuk', '1.110.210', '4.100.010', 'Import Excel', 'Rp 3.500', 'Penerimaan Kuliah'],
        ]);

        $path = tempnam(sys_get_temp_dir(), 'transaksi-test-');
        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        try {
            $file = new UploadedFile(
                $path,
                'transaksi.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            );

            $this->post(route('transaksi.import'), ['file' => $file])
                ->assertRedirect(route('transaksi.index'));
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }

        $this->assertDatabaseCount('transaksi', 1);
        $this->assertDatabaseCount('detail_transaksi', 2);
        $this->assertDatabaseHas('transaksi', [
            'id_deskripsi' => $this->incomeBudget->id_deskripsi,
        ]);
        $this->assertDatabaseHas('detail_transaksi', [
            'id_coa' => $this->cashAccount->id_coa,
            'debit' => 3500,
        ]);
    }

    public function test_book_views_and_exports_format_deficits_and_show_period_totals(): void
    {
        $this->createBookTransaction('2026-08-31', 'income', 100, 'Saldo pembuka');
        $this->createBookTransaction('2026-09-02', 'income', 20, 'Penerimaan periode');
        $this->createBookTransaction('2026-09-03', 'expense', 150, 'Pengeluaran defisit', true);
        for ($index = 1; $index <= 20; $index++) {
            $this->createBookTransaction('2026-09-04', 'income', 0, 'Transaksi cetak lengkap '.$index);
        }

        $parameters = ['account' => (string) $this->bankAccount->id_coa, 'month' => 9, 'year' => 2026];
        $this->get(route('buku-kas.index', $parameters))
            ->assertOk()
            ->assertSee('BCA Beasiswa')
            ->assertSee('#FBAA19')
            ->assertSee('background-color: #074768')
            ->assertSee('Cetak PDF')
            ->assertSee('onclick="window.print()"', false)
            ->assertSee('(Rp 30)')
            ->assertSee('Defisit / Overdrawn')
            ->assertSee('Rp 150')
            ->assertSee('text-red-600')
            ->assertSee('Transaksi cetak lengkap 20')
            ->assertSee('<td style="text-align: right;">Rp 150</td>', false)
            ->assertSee('TOTAL MUTASI PERIODE INI')
            ->assertSee('.print-heading, .buku-table tfoot, .print-ledger-rows { display: none; }', false)
            ->assertSee('.buku-table tfoot { display: table-footer-group !important; }', false);

        $this->get(route('buku-kas.print', $parameters))
            ->assertOk()
            ->assertSee('TOTAL MUTASI PERIODE INI')
            ->assertSee('colspan="4"', false)
            ->assertSee('background-color: #FBAA19 !important')
            ->assertSee('print-color-adjust: exact')
            ->assertSee('(Rp 30)')
            ->assertSee('Rp 150');

        $response = $this->get(route('buku-kas.export', $parameters));
        $response->assertOk();
        $path = tempnam(sys_get_temp_dir(), 'buku-kas-export-test-');
        file_put_contents($path, $response->streamedContent());

        try {
            $spreadsheet = IOFactory::load($path);
            $sheet = $spreadsheet->getActiveSheet();
            $this->assertSame('Judul Buku', $sheet->getCell('A1')->getValue());
            $this->assertSame('Buku Bank', $sheet->getCell('B1')->getValue());
            $this->assertSame('INFORMASI REKENING', $sheet->getCell('A2')->getValue());
            $this->assertSame('BCA Beasiswa (8731323232)', $sheet->getCell('B3')->getValue());
            $this->assertSame('Periode', $sheet->getCell('A4')->getValue());
            $this->assertSame('Saldo Awal', $sheet->getCell('A5')->getValue());
            $this->assertSame('No. Ref', $sheet->getCell('A10')->getValue());
            $this->assertSame('TOTAL MUTASI PERIODE INI', $sheet->getCell('A33')->getValue());
            $this->assertSame(20.0, $sheet->getCell('E33')->getValue());
            $this->assertSame(150.0, $sheet->getCell('F33')->getValue());
            $this->assertSame(-30.0, $sheet->getCell('G33')->getValue());
            $this->assertStringContainsString('[Red]', $sheet->getStyle('G12')->getNumberFormat()->getFormatCode());
            $this->assertStringContainsString('("Rp" #,##0)', $sheet->getStyle('G12')->getNumberFormat()->getFormatCode());
            $spreadsheet->disconnectWorksheets();
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    private function createBookTransaction(
        string $date,
        string $type,
        int $amount,
        string $description,
        bool $negativeSourceAmount = false
    ): Transaksi {
        $transaction = Transaksi::create([
            'tgl_transaksi' => $date,
            'sumber_dana' => 'bank',
            'id_sumber_coa' => $this->bankAccount->id_coa,
            'deskripsi' => $description,
            'created_by' => $this->user->id_user,
        ]);
        DetailTransaksi::create([
            'id_transaksi' => $transaction->id_transaksi,
            'id_coa' => $this->bankAccount->id_coa,
            'debit' => $type === 'income' ? $amount : 0,
            'kredit' => $type === 'expense' ? ($negativeSourceAmount ? -$amount : $amount) : 0,
        ]);
        DetailTransaksi::create([
            'id_transaksi' => $transaction->id_transaksi,
            'id_coa' => $type === 'income' ? $this->revenueAccount->id_coa : $this->expenseAccount->id_coa,
            'debit' => $type === 'expense' ? $amount : 0,
            'kredit' => $type === 'income' ? $amount : 0,
        ]);

        return $transaction;
    }

    private function createAccount(string $code, string $name, ?int $parentId = null): ChartOfAccount
    {
        return ChartOfAccount::create([
            'kode_akun' => $code,
            'nama_akun' => $name,
            'id_ortu' => $parentId,
            'tipe_akun' => str_starts_with($code, '4') ? 'REVENUE' : 'ASSET',
            'normal_balance' => str_starts_with($code, '4') ? 'CREDIT' : 'DEBIT',
        ]);
    }
}
