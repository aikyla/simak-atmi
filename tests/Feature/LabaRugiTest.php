<?php

namespace Tests\Feature;

use App\Models\ChartOfAccount;
use App\Models\DetailTransaksi;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Border;
use Tests\TestCase;

class LabaRugiTest extends TestCase
{
    private User $user;

    private array $accounts;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('detail_transaksi');
        Schema::dropIfExists('transaksi');
        Schema::dropIfExists('budgets');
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
            $table->string('kategori');
            $table->string('lini_usaha')->default('EDUKASI');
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
        Schema::create('transaksi', function (Blueprint $table) {
            $table->id('id_transaksi');
            $table->date('tgl_transaksi');
            $table->string('sumber_dana');
            $table->unsignedBigInteger('id_sumber_coa');
            $table->unsignedBigInteger('id_deskripsi')->nullable();
            $table->text('deskripsi');
            $table->unsignedBigInteger('created_by');
            $table->timestamps();
        });
        Schema::create('detail_transaksi', function (Blueprint $table) {
            $table->id('id_detail');
            $table->unsignedBigInteger('id_transaksi');
            $table->unsignedBigInteger('id_coa');
            $table->decimal('debit', 15, 2)->default(0);
            $table->decimal('kredit', 15, 2)->default(0);
        });

        $this->user = User::create([
            'nama' => 'Test User',
            'username' => 'laba-rugi-test',
            'sandi' => 'test',
            'peran' => 'Admin',
        ]);
        $this->actingAs($this->user);

        $revenue = $this->createAccount('4.100.000', 'PENDAPATAN');
        $costOfSales = $this->createAccount('5.100.000', 'HARGA POKOK');
        $operatingExpenses = $this->createAccount('6.100.000', 'BIAYA OPERASIONAL');
        $otherIncome = $this->createAccount('7.100.000', 'PENDAPATAN NON OPERASIONAL');
        $otherExpenses = $this->createAccount('8.100.000', 'BIAYA NON OPERASIONAL');

        $this->accounts = [
            'revenue' => $this->createAccount('4.110.100', 'Pendapatan Kuliah', $revenue->id_coa),
            'cost' => $this->createAccount('5.110.120', 'Biaya Laboratorium', $costOfSales->id_coa),
            'expense' => $this->createAccount('6.220.110', 'Biaya Operasional Kantor', $operatingExpenses->id_coa),
            'tax' => $this->createAccount('6.260.200', 'PPh Final', $operatingExpenses->id_coa),
            'other_income' => $this->createAccount('7.110.000', 'Pendapatan Jasa Giro', $otherIncome->id_coa),
            'other_expense' => $this->createAccount('8.110.000', 'Biaya Bunga Pinjaman', $otherExpenses->id_coa),
        ];
    }

    public function test_report_filters_by_month_and_calculates_income_statement_totals(): void
    {
        $this->addDetail('2026-09-10', $this->accounts['revenue'], 0, 1000);
        $this->addDetail('2026-09-10', $this->accounts['cost'], 200, 0);
        $this->addDetail('2026-09-10', $this->accounts['expense'], 100, 0);
        $this->addDetail('2026-09-10', $this->accounts['tax'], 50, 0);
        $this->addDetail('2026-09-10', $this->accounts['other_income'], 0, 40);
        $this->addDetail('2026-09-10', $this->accounts['other_expense'], 10, 0);
        $this->addDetail('2026-10-10', $this->accounts['revenue'], 0, 500);
        $this->addDetail('2025-11-10', $this->accounts['revenue'], 0, 900);

        $response = $this->get(route('laporan.laba-rugi', ['bulan' => 9, 'tahun' => 2026]));

        $response->assertOk()
            ->assertSee('September 2026')
            ->assertSee('Rp1.000')
            ->assertSee('Rp100')
            ->assertSee('Rp30')
            ->assertSee('Rp680')
            ->assertSee('LABA / RUGI BERSIH SETELAH PAJAK')
            ->assertDontSee('LABA / (RUGI)')
            ->assertSee('Laba Rugi Umum')
            ->assertSee('Ringkasan')
            ->assertSee('Detail')
            ->assertSee('data-report-view-panel="detail" hidden', false)
            ->assertSee('lini=TRAINING', false)
            ->assertSee('lini=EDUKASI', false)
            ->assertSee('lini=PRODUKSI', false)
            ->assertSee('lini=ARS', false)
            ->assertSee('Training')
            ->assertSee('Edukasi')
            ->assertSee('Produksi')
            ->assertSee('ARS (ATMI Recycle Studio)')
            ->assertDontSee('Rp1.500')
            ->assertDontSee('Rp1.900');

        $content = $response->getContent();
        $this->assertSame(4, substr_count($content, 'class="metric-item-card'));
        $this->assertLessThan(
            strpos($content, 'class="report-view-navigation"'),
            strpos($content, 'class="metrics-grid-4"')
        );
    }

    public function test_custom_date_range_shows_monthly_subtotals_and_full_month_selection(): void
    {
        $this->addDetail('2026-02-04', $this->accounts['revenue'], 0, 1000);
        $this->addDetail('2026-02-05', $this->accounts['revenue'], 0, 500);
        $this->addDetail('2026-04-01', $this->accounts['revenue'], 0, 700);
        $this->addDetail('2026-08-08', $this->accounts['revenue'], 0, 300);
        $this->addDetail('2026-08-09', $this->accounts['revenue'], 0, 900);

        $this->get(route('laporan.laba-rugi', [
            'tanggal_mulai' => '2026-02-05',
            'tanggal_akhir' => '2026-08-08',
        ]))
            ->assertOk()
            ->assertSee('5 Februari 2026 – 8 Agustus 2026')
            ->assertSee('5 Februari 2026')
            ->assertSee('8 Agustus 2026')
            ->assertSee('TOTAL AKUMULASI PERIODE')
            ->assertDontSee('name="periode_mode"', false)
            ->assertViewHas('monthlySummary', function (array $summary) {
                return count($summary) === 7
                    && $summary[0]['totals']['revenue'] === 500.0
                    && $summary[2]['totals']['revenue'] === 700.0
                    && $summary[6]['totals']['revenue'] === 300.0;
            })
            ->assertViewHas('totals', fn (array $totals) => $totals['revenue'] === 1500.0);

        $this->get(route('laporan.laba-rugi', [
            'periode_mode' => 'months',
            'bulan_mulai' => '2026-02',
            'bulan_akhir' => '2026-08',
        ]))
            ->assertOk()
            ->assertSee('1 Februari 2026 – 31 Agustus 2026')
            ->assertViewHas('totals', fn (array $totals) => $totals['revenue'] === 3400.0);
    }

    public function test_business_line_range_sums_full_month_budgets_and_partial_date_actuals(): void
    {
        $cash = $this->createAccount('1.110.101', 'Kas Training');
        $incomeItemId = DB::table('master_deskripsi')->insertGetId([
            'id_coa' => $this->accounts['revenue']->id_coa,
            'nama_deskripsi' => 'Pendapatan Training',
            'kategori' => 'CASH_IN',
            'lini_usaha' => 'TRAINING',
            'urutan' => 1,
        ]);
        $expenseItemId = DB::table('master_deskripsi')->insertGetId([
            'id_coa' => $this->accounts['expense']->id_coa,
            'nama_deskripsi' => 'Biaya Training',
            'kategori' => 'CASH_OUT',
            'lini_usaha' => 'TRAINING',
            'urutan' => 2,
        ]);
        foreach ([
            [$incomeItemId, 2, 1000],
            [$incomeItemId, 8, 2000],
            [$expenseItemId, 2, 300],
            [$expenseItemId, 8, 400],
        ] as [$itemId, $month, $amount]) {
            DB::table('budgets')->insert([
                'id_deskripsi' => $itemId,
                'tahun' => '2026',
                'bulan' => $month,
                'minggu_1' => $amount,
                'created_by' => $this->user->id_user,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->addBalancedDetail('2026-02-04', $cash, $this->accounts['revenue'], 1000, true, $incomeItemId);
        $this->addBalancedDetail('2026-02-05', $cash, $this->accounts['revenue'], 100, true, $incomeItemId);
        $this->addBalancedDetail('2026-03-01', $cash, $this->accounts['expense'], 20, false, $expenseItemId);
        $this->addBalancedDetail('2026-08-08', $cash, $this->accounts['expense'], 30, false, $expenseItemId);
        $this->addBalancedDetail('2026-08-09', $cash, $this->accounts['expense'], 500, false, $expenseItemId);

        $this->get(route('laporan.laba-rugi', [
            'tanggal_mulai' => '2026-02-05',
            'tanggal_akhir' => '2026-08-08',
            'lini' => 'TRAINING',
        ]))
            ->assertOk()
            ->assertViewHas('businessLineReport', function (array $report) {
                return $report['totals']['income_budget'] === 3000.0
                    && $report['totals']['income_actual'] === 100.0
                    && $report['totals']['expense_budget'] === 700.0
                    && $report['totals']['expense_actual'] === 50.0
                    && count($report['monthlySummary']) === 7;
            });
    }

    public function test_training_laba_rugi_shows_its_rab_actuals_and_expense_sections(): void
    {
        $trainingRevenue = $this->createAccount('4.130.650', 'Pendapatan Training');
        $trainingExpense = $this->createAccount('5.130.570', 'Biaya Pengadaan Training');
        $trainingInventory = $this->createAccount('1.500.190', 'Inventaris Training');
        $descriptionIds = [];
        foreach ([
            [$trainingRevenue, 'Pendapatan Training', 'CASH_IN', 'TRAINING', 2000],
            [$trainingExpense, 'Biaya Pengadaan Training', 'CASH_OUT', 'TRAINING', 400],
            [$trainingInventory, 'Inventaris Training', 'CASH_OUT', 'TRAINING', 200],
            [$trainingRevenue, 'Pendapatan Edukasi', 'CASH_IN', 'EDUKASI', 0],
        ] as $index => [$account, $name, $category, $line, $budget]) {
            $id = DB::table('master_deskripsi')->insertGetId([
                'id_coa' => $account->id_coa,
                'nama_deskripsi' => $name,
                'kategori' => $category,
                'lini_usaha' => $line,
                'allocation_section' => $name === 'Biaya Pengadaan Training' ? 'OVERHEAD' : null,
                'urutan' => $index + 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $descriptionIds[$name] = $id;
            if ($budget > 0) {
                DB::table('budgets')->insert([
                    'id_deskripsi' => $id,
                    'tahun' => '2026',
                    'bulan' => 9,
                    'minggu_1' => $budget,
                    'minggu_2' => 0,
                    'minggu_3' => 0,
                    'minggu_4' => 0,
                    'total_anggaran' => $budget,
                    'created_by' => $this->user->id_user,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        $cash = $this->createAccount('1.110.101', 'Kas Training');
        $this->addBalancedDetail('2026-09-10', $cash, $trainingRevenue, 1500, true, $descriptionIds['Pendapatan Training']);
        $this->addBalancedDetail('2026-09-10', $cash, $trainingExpense, 300, false, $descriptionIds['Biaya Pengadaan Training']);
        $this->addBalancedDetail('2026-09-10', $cash, $trainingInventory, 100, false, $descriptionIds['Inventaris Training']);
        $this->addBalancedDetail('2026-09-10', $cash, $trainingRevenue, 9000, true, $descriptionIds['Pendapatan Edukasi']);

        $response = $this->get(route('laporan.laba-rugi', [
            'bulan' => 9,
            'tahun' => 2026,
            'lini' => 'TRAINING',
        ]));

        $response->assertOk()
            ->assertSee('Pilih tampilan Laba Rugi lini usaha')
            ->assertSee('data-report-view-panel="detail" hidden', false)
            ->assertSee('RAB Bulanan')
            ->assertSee('Pendapatan Training')
            ->assertSee('Biaya Pengadaan Training')
            ->assertSee('Inventaris Training')
            ->assertSee('TOTAL BIAYA TRAINING')
            ->assertSee('PROFIT / LOSS')
            ->assertSee('Rp2.000')
            ->assertSee('Rp1.500')
            ->assertSee('Rp600')
            ->assertSee('Rp400')
            ->assertSee('75,00%')
            ->assertSee('50,00%')
            ->assertSee('66,67%')
            ->assertSee('Rp1.100')
            ->assertDontSee('Pendapatan Edukasi')
            ->assertDontSee('Rp9.000')
            ->assertViewHas('businessLineReport', function (array $report) {
                $labels = array_column($report['rows'], 'label');
                $section = array_search('Overhead', $labels, true);
                $expense = array_search('Biaya Pengadaan Training', $labels, true);
                $subtotal = array_search('TOTAL Overhead', $labels, true);

                return $section !== false
                    && $section < $expense
                    && $expense < $subtotal
                    && $report['rows'][$subtotal]['percentage'] === 75.0
                    && $report['rows'][array_search('Pendapatan Training', $labels, true)]['percentage'] === 75.0
                    && $report['rows'][array_search('Inventaris Training', $labels, true)]['percentage'] === 50.0;
            });

        $export = $this->get(route('laporan.laba-rugi.export', [
            'bulan' => 9,
            'tahun' => 2026,
            'lini' => 'TRAINING',
        ]));
        $export->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename=laba-rugi-training-2026-09.xlsx');

        $path = tempnam(sys_get_temp_dir(), 'laba-rugi-training-');
        try {
            file_put_contents($path, $export->streamedContent());
            $sheet = IOFactory::load($path)->getActiveSheet();
            $this->assertSame('Laporan Laba Rugi - Training', $sheet->getCell('A1')->getValue());
            $this->assertSame('RAB Bulanan', $sheet->getCell('B3')->getValue());
            $profitLossRow = null;
            for ($row = 4; $row <= $sheet->getHighestRow(); $row++) {
                if ($sheet->getCell('A'.$row)->getValue() === 'PROFIT / LOSS') {
                    $profitLossRow = $row;
                    break;
                }
            }
            $this->assertNotNull($profitLossRow);
            $this->assertSame(1100, (int) $sheet->getCell('C'.$profitLossRow)->getCalculatedValue());
            $revenueRow = null;
            $overheadRow = null;
            $investmentRow = null;
            $totalExpenseRow = null;
            for ($row = 4; $row <= $sheet->getHighestRow(); $row++) {
                match ($sheet->getCell('A'.$row)->getValue()) {
                    '4.130.650 - Pendapatan Training' => $revenueRow = $row,
                    'TOTAL Overhead' => $overheadRow = $row,
                    'TOTAL Investasi' => $investmentRow = $row,
                    'TOTAL BIAYA TRAINING' => $totalExpenseRow = $row,
                    default => null,
                };
            }
            foreach ([$revenueRow, $overheadRow, $investmentRow, $totalExpenseRow] as $row) {
                $this->assertSame(
                    '=IF(B'.$row.'=0,"-",ROUND(IFERROR(C'.$row.'/B'.$row.'*100,0),2))',
                    $sheet->getCell('E'.$row)->getValue()
                );
            }
            $this->assertSame('7E57C2', $sheet->getStyle('B3')->getFill()->getStartColor()->getRGB());
            $this->assertSame('EC4899', $sheet->getStyle('C3')->getFill()->getStartColor()->getRGB());
            $this->assertEmpty($sheet->getCell('C'.$revenueRow)->getHyperlink()->getUrl());
        } finally {
            unlink($path);
        }
    }

    public function test_training_cash_in_credit_to_expense_coa_reduces_line_expense_realization(): void
    {
        $trainingExpense = $this->createAccount('5.130.570', 'Biaya Pengadaan Training');
        DB::table('master_deskripsi')->insert([
            'id_coa' => $trainingExpense->id_coa,
            'nama_deskripsi' => 'Biaya Pengadaan Training',
            'kategori' => 'CASH_OUT',
            'lini_usaha' => 'TRAINING',
            'urutan' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $cash = $this->createAccount('1.110.101', 'Kas Training');
        $this->addBalancedDetail('2026-12-09', $cash, $trainingExpense, 2500000, true, null);

        $this->get(route('laporan.laba-rugi', [
            'bulan' => 12,
            'tahun' => 2026,
            'lini' => 'TRAINING',
        ]))
            ->assertOk()
            ->assertSee('(Rp2.500.000)')
            ->assertViewHas('businessLineReport', fn (array $report) => $report['totals']['expense_actual'] === -2500000.0
                && $report['totals']['profit_loss_actual'] === 2500000.0
                && ! array_key_exists('percentage', collect($report['rows'])
                    ->firstWhere('label', 'TOTAL BIAYA TRAINING') ?? []));
    }

    public function test_training_line_includes_unlinked_transactions_for_the_mapped_training_coa(): void
    {
        $revenueParent = $this->createAccount('4.130.500', 'PENDAPATAN TRAINING');
        $trainingRevenue = $this->createAccount('4.130.530', 'Training', $revenueParent->id_coa);
        DB::table('master_deskripsi')->insert([
            'id_coa' => $trainingRevenue->id_coa,
            'nama_deskripsi' => 'Pendapatan Training',
            'kategori' => 'CASH_IN',
            'lini_usaha' => 'TRAINING',
            'urutan' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $bank = $this->createAccount('1.120.210', 'BCA');
        $this->addBalancedDetail('2026-12-04', $bank, $trainingRevenue, 47500000, true, null);

        $this->get(route('laporan.laba-rugi', [
            'bulan' => 12,
            'tahun' => 2026,
            'lini' => 'TRAINING',
        ]))
            ->assertOk()
            ->assertSee('Pendapatan Training')
            ->assertSee('4.130.530')
            ->assertSee('Rp47.500.000')
            ->assertViewHas('businessLineReport', function (array $report) {
                return $report['totals']['income_actual'] === 47500000.0;
            });
    }

    public function test_unlinked_coa_shared_by_business_lines_is_not_double_counted(): void
    {
        $sharedAccount = $this->createAccount('4.130.535', 'Pendapatan Bersama');
        foreach (['TRAINING', 'EDUKASI'] as $index => $line) {
            DB::table('master_deskripsi')->insert([
                'id_coa' => $sharedAccount->id_coa,
                'nama_deskripsi' => 'Pendapatan '.$line,
                'kategori' => 'CASH_IN',
                'lini_usaha' => $line,
                'urutan' => $index + 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $bank = $this->createAccount('1.120.211', 'Bank Bersama');
        $this->addBalancedDetail('2026-12-04', $bank, $sharedAccount, 1000000, true, null);

        foreach (['TRAINING', 'EDUKASI'] as $line) {
            $this->get(route('laporan.laba-rugi', [
                'bulan' => 12,
                'tahun' => 2026,
                'lini' => $line,
            ]))
                ->assertOk()
                ->assertViewHas('businessLineReport', fn (array $report) => $report['totals']['income_actual'] === 0.0);
        }
    }

    public function test_each_business_line_has_its_own_laba_rugi_report_and_export(): void
    {
        $businessLines = [
            'TRAINING' => 'Training',
            'EDUKASI' => 'Edukasi',
            'PRODUKSI' => 'Produksi',
            'ARS' => 'ARS (ATMI Recycle Studio)',
        ];
        $accountNumber = 651;
        foreach ($businessLines as $lineCode => $lineName) {
            $account = $this->createAccount('4.130.'.$accountNumber, 'Pendapatan '.$lineName);
            DB::table('master_deskripsi')->insert([
                'id_coa' => $account->id_coa,
                'nama_deskripsi' => 'Pos Pendapatan '.$lineName,
                'kategori' => 'CASH_IN',
                'lini_usaha' => $lineCode,
                'urutan' => $accountNumber,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $accountNumber++;
        }

        foreach ($businessLines as $lineCode => $lineName) {
            $otherLineName = $lineCode === 'ARS' ? 'Training' : 'ARS (ATMI Recycle Studio)';
            $this->get(route('laporan.laba-rugi', [
                'bulan' => 9,
                'tahun' => 2026,
                'lini' => $lineCode,
            ]))
                ->assertOk()
                ->assertSee($lineName)
                ->assertSee('Pos Pendapatan '.$lineName)
                ->assertSee('TOTAL BIAYA '.$lineCode)
                ->assertDontSee('Pos Pendapatan '.$otherLineName);
        }

        $export = $this->get(route('laporan.laba-rugi.export', [
            'bulan' => 9,
            'tahun' => 2026,
            'lini' => 'ARS',
        ]));
        $export->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename=laba-rugi-ars-2026-09.xlsx');

        $path = tempnam(sys_get_temp_dir(), 'laba-rugi-ars-');
        try {
            file_put_contents($path, $export->streamedContent());
            $spreadsheet = IOFactory::load($path);
            $sheet = $spreadsheet->getActiveSheet();
            $this->assertSame('ARS (ATMI Recycle Studio)', $sheet->getTitle());
            $this->assertSame('Laporan Laba Rugi - ARS (ATMI Recycle Studio)', $sheet->getCell('A1')->getValue());
            $this->assertSame('FBAA19', $sheet->getStyle('A3')->getFill()->getStartColor()->getRGB());
            $this->assertSame('FBAA19', $sheet->getStyle('B3')->getFill()->getStartColor()->getRGB());
            $detailRow = null;
            for ($row = 4; $row <= $sheet->getHighestRow(); $row++) {
                if (str_contains((string) $sheet->getCell('A'.$row)->getValue(), 'Pos Pendapatan ARS')) {
                    $detailRow = $row;
                    break;
                }
            }
            $this->assertNotNull($detailRow);
            $this->assertSame('F3E8FF', $sheet->getStyle('B'.$detailRow)->getFill()->getStartColor()->getRGB());
            $this->assertSame('FCE7F3', $sheet->getStyle('C'.$detailRow)->getFill()->getStartColor()->getRGB());
            $spreadsheet->disconnectWorksheets();
        } finally {
            unlink($path);
        }
    }

    public function test_report_formats_losses_as_red_accounting_amounts_and_links_account_balances(): void
    {
        $this->addDetail('2026-09-10', $this->accounts['revenue'], 0, 10);
        $this->addDetail('2026-09-10', $this->accounts['expense'], 20, 0);

        $response = $this->get(route('laporan.laba-rugi', [
            'bulan' => 9,
            'tahun' => 2026,
            'tanggal_mulai' => '2026-09-01',
            'tanggal_akhir' => '2026-09-15',
        ]));

        $response->assertOk()
            ->assertSee('(Rp10)')
            ->assertSee('amount-negative', false)
            ->assertSee('coa_id='.$this->accounts['revenue']->id_coa, false)
            ->assertSee('start_date=2026-09-01', false)
            ->assertSee('end_date=2026-09-15', false);
    }

    public function test_metric_cards_abbreviate_large_nominal_values(): void
    {
        $this->addDetail('2026-09-10', $this->accounts['revenue'], 0, 16_560_000);
        $this->addDetail('2026-09-10', $this->accounts['expense'], 25_750_000, 0);
        $this->addDetail('2026-09-10', $this->accounts['other_income'], 0, 100_000);

        $response = $this->get(route('laporan.laba-rugi', [
            'bulan' => 9,
            'tahun' => 2026,
        ]));

        $response->assertOk()
            ->assertSee('Rp16,56jt')
            ->assertSee('Rp25,75jt')
            ->assertSee('Rp100rb')
            ->assertSee('(Rp9,09jt)')
            ->assertSee('Rp16.560.000');
    }

    public function test_excel_export_contains_formulas_without_account_drill_down_links(): void
    {
        $this->addDetail('2026-09-10', $this->accounts['revenue'], 0, 1000);
        $this->addDetail('2026-09-10', $this->accounts['cost'], 200, 0);
        $this->addDetail('2026-09-10', $this->accounts['expense'], 100, 0);
        $this->addDetail('2026-09-10', $this->accounts['tax'], 50, 0);
        $this->addDetail('2026-09-10', $this->accounts['other_income'], 0, 40);
        $this->addDetail('2026-09-10', $this->accounts['other_expense'], 10, 0);
        $this->addDetail('2026-09-11', $this->accounts['expense'], 2000, 0);

        $response = $this->get(route('laporan.laba-rugi.export', [
            'bulan' => 9,
            'tahun' => 2026,
            'tanggal_mulai' => '2026-09-01',
            'tanggal_akhir' => '2026-09-15',
        ]));

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->assertHeader('Content-Disposition', 'attachment; filename=laba-rugi-2026-09.xlsx');

        $path = tempnam(sys_get_temp_dir(), 'laba-rugi-');
        try {
            file_put_contents($path, $response->streamedContent());
            $sheet = IOFactory::load($path)->getActiveSheet();

            $this->assertSame('Laporan Laba Rugi', $sheet->getCell('A1')->getValue());
            $this->assertSame('Periode: 1 September 2026 – 15 September 2026', $sheet->getCell('A2')->getValue());
            $this->assertSame('Chart of Accounts', $sheet->getCell('A3')->getValue());
            $this->assertSame('FBAA19', $sheet->getStyle('A3')->getFill()->getStartColor()->getRGB());
            $this->assertNotSame(
                Border::BORDER_NONE,
                $sheet->getStyle('A3')->getBorders()->getAllBorders()->getBorderStyle()
            );

            $revenueRow = null;
            for ($row = 4; $row <= $sheet->getHighestRow(); $row++) {
                if ($sheet->getCell('A'.$row)->getValue() === 'Pendapatan Kuliah') {
                    $revenueRow = $row;
                    break;
                }
            }
            $this->assertNotNull($revenueRow);
            $this->assertSame(1000, (int) $sheet->getCell('B'.$revenueRow)->getValue());
            $this->assertEmpty($sheet->getCell('B'.$revenueRow)->getHyperlink()->getUrl());
            $this->assertSame('none', $sheet->getStyle('B'.$revenueRow)->getFont()->getUnderline());

            $netIncomeRow = null;
            for ($row = 4; $row <= $sheet->getHighestRow(); $row++) {
                if ($sheet->getCell('A'.$row)->getValue() === 'LABA / RUGI BERSIH SETELAH PAJAK') {
                    $netIncomeRow = $row;
                    break;
                }
            }
            $this->assertNotNull($netIncomeRow);
            $this->assertStringStartsWith('=B', $sheet->getCell('B'.$netIncomeRow)->getValue());
            $this->assertSame(-1320, (int) $sheet->getCell('B'.$netIncomeRow)->getCalculatedValue());
            $this->assertSame('FFDC2626', $sheet->getStyle('B'.$netIncomeRow)->getFont()->getColor()->getARGB());
            $this->assertStringContainsString('[Red]', $sheet->getStyle('B'.$netIncomeRow)->getNumberFormat()->getFormatCode());
        } finally {
            unlink($path);
        }
    }

    public function test_report_table_uses_pagination_without_losing_the_selected_period(): void
    {
        $revenueParent = ChartOfAccount::where('kode_akun', '4.100.000')->firstOrFail();
        for ($account = 1; $account <= 40; $account++) {
            $this->createAccount(
                '4.100.'.str_pad((string) $account, 3, '0', STR_PAD_LEFT),
                'Akun paginasi '.$account,
                $revenueParent->id_coa
            );
        }

        $response = $this->get(route('laporan.laba-rugi', [
            'bulan' => 9,
            'tahun' => 2026,
            'tanggal_mulai' => '2026-09-01',
            'tanggal_akhir' => '2026-09-15',
            'page' => 2,
        ]));

        $response->assertOk()
            ->assertSee('1 September 2026 – 15 September 2026')
            ->assertSee('Akun paginasi 1')
            ->assertSee('Akun paginasi 40')
            ->assertSee('Menampilkan 31–')
            ->assertSee('page=1')
            ->assertSee('aria-current="page">2', false);
    }

    private function createAccount(string $code, string $name, ?int $parentId = null): ChartOfAccount
    {
        return ChartOfAccount::create([
            'kode_akun' => $code,
            'nama_akun' => $name,
            'id_ortu' => $parentId,
            'tipe_akun' => str_starts_with($code, '4') || str_starts_with($code, '7') ? 'REVENUE' : 'EXPENSE',
            'normal_balance' => str_starts_with($code, '4') || str_starts_with($code, '7') ? 'CREDIT' : 'DEBIT',
        ]);
    }

    private function addDetail(string $date, ChartOfAccount $account, float $debit, float $credit): void
    {
        $transaction = Transaksi::create([
            'tgl_transaksi' => $date,
            'sumber_dana' => 'kas',
            'id_sumber_coa' => $account->id_coa,
            'deskripsi' => 'Transaksi uji',
            'created_by' => $this->user->id_user,
        ]);

        DetailTransaksi::create([
            'id_transaksi' => $transaction->id_transaksi,
            'id_coa' => $account->id_coa,
            'debit' => $debit,
            'kredit' => $credit,
        ]);
    }

    private function addBalancedDetail(
        string $date,
        ChartOfAccount $sourceAccount,
        ChartOfAccount $counterpartAccount,
        float $amount,
        bool $income,
        ?int $descriptionId
    ): void {
        $transaction = Transaksi::create([
            'tgl_transaksi' => $date,
            'sumber_dana' => 'kas',
            'id_sumber_coa' => $sourceAccount->id_coa,
            'id_deskripsi' => $descriptionId,
            'deskripsi' => 'Transaksi uji lini usaha',
            'created_by' => $this->user->id_user,
        ]);

        DetailTransaksi::create([
            'id_transaksi' => $transaction->id_transaksi,
            'id_coa' => $sourceAccount->id_coa,
            'debit' => $income ? $amount : 0,
            'kredit' => $income ? 0 : $amount,
        ]);
        DetailTransaksi::create([
            'id_transaksi' => $transaction->id_transaksi,
            'id_coa' => $counterpartAccount->id_coa,
            'debit' => $income ? 0 : $amount,
            'kredit' => $income ? $amount : 0,
        ]);
    }
}
