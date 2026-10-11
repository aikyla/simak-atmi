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
use PhpOffice\PhpSpreadsheet\Style\Border;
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
            'deskripsi' => 'Membuat transaksi kas uang masuk sebesar Rp 1.250 untuk Penerimaan Kuliah pada 28/09/2026.',
        ]);
        $this->assertDatabaseMissing('activity_logs', [
            'deskripsi' => 'Membuat transaksi #'.$transaction->id_transaksi.': Penerimaan kuliah',
        ]);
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
            'deskripsi' => 'Menambahkan anggaran RAB untuk Penerimaan Kuliah bulan September 2026 sebesar Rp 1.500.000.',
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
            'deskripsi' => 'Memperbarui anggaran RAB untuk Penerimaan Kuliah bulan September 2026 sebesar Rp 2.500.000.',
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

    public function test_input_page_shows_cash_and_bank_accounts_from_the_coa(): void
    {
        $this->get(route('transaksi.index'))
            ->assertOk()
            ->assertSee('Single Input')
            ->assertSee('Buku Bank')
            ->assertSee('1.120.210 - BCA Beasiswa (8731323232)')
            ->assertSee('1.120.270 - Bank Mandiri (156-00-2389724-4)')
            ->assertSee('1.110.210 - Kas Besar Politeknik')
            ->assertSee('1.110.220 - Advance Kas Besar Politeknik')
            ->assertSee('Kode & Nama COA', false)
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

    public function test_cash_and_bank_books_show_filtered_transactions_and_dynamic_balances(): void
    {
        $this->createLedgerTransaction($this->bankAccount, $this->revenueAccount, 'income', 1000, 'Saldo sebelumnya', '2026-08-31');
        $income = $this->createLedgerTransaction($this->bankAccount, $this->revenueAccount, 'income', 500, 'Pembayaran mahasiswa', '2026-09-02');
        $this->createLedgerTransaction($this->bankAccount, $this->expenseAccount, 'expense', 200, 'Biaya operasional', '2026-09-04');
        $this->createLedgerTransaction($this->bankAccounts[1], $this->revenueAccount, 'income', 700, 'Transaksi bank lain', '2026-09-05');
        $this->createLedgerTransaction($this->bankAccount, $this->revenueAccount, 'income', 50, 'Pembayaran vendor', '2026-09-06');

        $url = route('buku-kas.index', [
            'account' => $this->bankAccount->id_coa,
            'month' => 9,
            'year' => 2026,
        ]);
        $this->get($url)
            ->assertOk()
            ->assertSee('BCA Beasiswa (8731323232)')
            ->assertSee('Bank Niaga IDR')
            ->assertSee('TRX-'.str_pad((string) $income->id_transaksi, 6, '0', STR_PAD_LEFT))
            ->assertSee('Rp 1.000')
            ->assertSee('Rp 550')
            ->assertSee('Rp 200')
            ->assertSee('Rp 1.350')
            ->assertSee('Pembayaran mahasiswa')
            ->assertSee('Biaya operasional')
            ->assertSee('Pembayaran vendor')
            ->assertDontSee('Transaksi bank lain')
            ->assertDontSee('Saldo sebelumnya');

        $this->get($url.'&q='.urlencode('Pembayaran'))
            ->assertOk()
            ->assertSee('Pembayaran mahasiswa')
            ->assertSee('Pembayaran vendor')
            ->assertSee('style="text-align: right; font-weight: 700;">Rp 1.350</td>', false)
            ->assertDontSee('Biaya operasional');

        $this->get(route('buku-kas.print', [
            'account' => $this->bankAccount->id_coa,
            'month' => 9,
            'year' => 2026,
        ]))
            ->assertOk()
            ->assertSee('window.print()', false)
            ->assertSee('Biaya operasional');

        $excel = $this->get(route('buku-kas.export', [
            'account' => $this->bankAccount->id_coa,
            'month' => 9,
            'year' => 2026,
        ]));
        $excel->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->assertHeader('content-disposition');
        $excelContent = $excel->streamedContent();
        $this->assertSame('PK', substr($excelContent, 0, 2));
        $path = tempnam(sys_get_temp_dir(), 'buku-kas-test-');
        file_put_contents($path, $excelContent);
        try {
            $exportedSpreadsheet = IOFactory::load($path);
            $exportedSheet = $exportedSpreadsheet->getActiveSheet();
            $this->assertNotNull($exportedSheet->getTableByName('BukuKasBank'));
            $this->assertSame(
                Border::BORDER_THIN,
                $exportedSheet->getStyle('A9')->getBorders()->getTop()->getBorderStyle()
            );
            $this->assertSame(1000.0, $exportedSheet->getCell('B3')->getValue());
            $exportedSpreadsheet->disconnectWorksheets();

            $emptyBookExcel = $this->get(route('buku-kas.export', [
                'account' => $this->bankAccounts[2]->id_coa,
                'month' => 9,
                'year' => 2026,
            ]));
            file_put_contents($path, $emptyBookExcel->streamedContent());
            $emptyBookSpreadsheet = IOFactory::load($path);
            $this->assertSame(0.0, $emptyBookSpreadsheet->getActiveSheet()->getCell('B3')->getValue());
            $emptyBookSpreadsheet->disconnectWorksheets();
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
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

    private function createLedgerTransaction(
        ChartOfAccount $source,
        ChartOfAccount $counterpart,
        string $type,
        int $amount,
        string $description,
        string $date
    ): Transaksi {
        $transaction = Transaksi::create([
            'tgl_transaksi' => $date,
            'sumber_dana' => $source->id_coa === $this->cashAccount->id_coa ? 'kas' : 'bank',
            'id_sumber_coa' => $source->id_coa,
            'deskripsi' => $description,
            'created_by' => $this->user->id_user,
        ]);
        DetailTransaksi::create([
            'id_transaksi' => $transaction->id_transaksi,
            'id_coa' => $source->id_coa,
            'debit' => $type === 'income' ? $amount : 0,
            'kredit' => $type === 'expense' ? $amount : 0,
        ]);
        DetailTransaksi::create([
            'id_transaksi' => $transaction->id_transaksi,
            'id_coa' => $counterpart->id_coa,
            'debit' => $type === 'expense' ? $amount : 0,
            'kredit' => $type === 'income' ? $amount : 0,
        ]);

        return $transaction;
    }
}
