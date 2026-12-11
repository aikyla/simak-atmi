<?php

namespace Tests\Feature;

use App\Models\Budget;
use App\Models\ChartOfAccount;
use App\Models\DetailTransaksi;
use App\Models\MasterDeskripsi;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class LaporanRabTest extends TestCase
{
    private User $user;

    private ChartOfAccount $cashAccount;

    private ChartOfAccount $incomeAccount;

    private ChartOfAccount $expenseAccount;

    private MasterDeskripsi $incomeItem;

    private MasterDeskripsi $expenseItem;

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
            $table->decimal('opening_balance', 15, 2)->default(0);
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
            'nama' => 'Finance Test',
            'username' => 'finance-rab-test',
            'sandi' => 'test',
            'peran' => 'Admin',
        ]);
        $this->actingAs($this->user);

        $this->cashAccount = $this->createAccount('1.110.210', 'Kas Utama');
        $this->incomeAccount = $this->createAccount('4.100.010', 'Pendapatan Kuliah');
        $this->expenseAccount = $this->createAccount('5.100.010', 'Beban Operasional');
        $this->incomeItem = MasterDeskripsi::create([
            'id_coa' => $this->incomeAccount->id_coa,
            'nama_deskripsi' => 'Penerimaan Kuliah',
            'kategori' => 'CASH_IN',
            'urutan' => 1,
        ]);
        $this->expenseItem = MasterDeskripsi::create([
            'id_coa' => $this->expenseAccount->id_coa,
            'nama_deskripsi' => 'Biaya Operasional',
            'kategori' => 'CASH_OUT',
            'urutan' => 2,
        ]);
    }

    public function test_report_sums_plan_actuals_and_cumulative_balance_by_week(): void
    {
        Budget::create([
            'id_deskripsi' => $this->incomeItem->id_deskripsi,
            'tahun' => '2026',
            'bulan' => 9,
            'minggu_1' => 100,
            'minggu_2' => 200,
            'minggu_3' => 300,
            'minggu_4' => 400,
        ]);
        Budget::create([
            'id_deskripsi' => $this->expenseItem->id_deskripsi,
            'tahun' => '2026',
            'bulan' => 9,
            'minggu_1' => 10,
            'minggu_2' => 20,
            'minggu_3' => 30,
            'minggu_4' => 40,
        ]);

        $this->recordTransaction('2026-09-01', $this->incomeItem, 100, 'Penerimaan minggu satu');
        $this->recordTransaction('2026-09-10', $this->incomeItem, 250, 'Penerimaan minggu dua');
        $this->recordTransaction('2026-09-20', $this->incomeItem, 80, 'Penerimaan minggu tiga');
        $this->recordTransaction('2026-09-30', $this->incomeItem, 60, 'Penerimaan minggu empat');
        $this->recordTransaction('2026-09-09', $this->expenseItem, 40, 'Pengeluaran minggu satu');
        $this->recordTransaction('2026-09-24', $this->expenseItem, 25, 'Pengeluaran minggu empat');
        $this->recordTransaction('2026-10-01', $this->incomeItem, 999, 'Di luar periode');
        $this->assertTrue(Transaksi::whereDate('tgl_transaksi', '2026-09-30')
            ->where('deskripsi', 'Penerimaan minggu empat')
            ->exists());

        $this->get(route('laporan.rab.detail', [
            'tahun' => 2026,
            'bulan' => 9,
            'id_deskripsi' => $this->incomeItem->id_deskripsi,
            'minggu' => 4,
        ]))
            ->assertSee('Penerimaan minggu empat')
            ->assertSee('Rp60');

        $this->get(route('laporan.rab', ['tahun' => 2026, 'bulan' => 9]))
            ->assertOk()
            ->assertSee('Periode laporan:')
            ->assertSee('September 2026')
            ->assertSee('Penerimaan Kuliah')
            ->assertSee('Biaya Operasional')
            ->assertSee('Rp250')
            ->assertSee('Rp425')
            ->assertSee('49,00%')
            ->assertSee('65,00%')
            ->assertSee('Rp510')
            ->assertSee('Rp35')
            ->assertDontSee('Rp999');
    }

    public function test_date_range_reports_monthly_totals_and_keeps_each_month_budget_whole(): void
    {
        foreach ([
            [$this->incomeItem, 2, 1000],
            [$this->incomeItem, 8, 2000],
            [$this->expenseItem, 2, 300],
            [$this->expenseItem, 8, 400],
        ] as [$item, $month, $amount]) {
            Budget::create([
                'id_deskripsi' => $item->id_deskripsi,
                'tahun' => '2026',
                'bulan' => $month,
                'minggu_1' => $amount,
                'total_anggaran' => $amount,
            ]);
        }
        $this->recordTransaction('2026-02-04', $this->incomeItem, 1000, 'Di luar rentang awal');
        $this->recordTransaction('2026-02-05', $this->incomeItem, 100, 'Pendapatan awal');
        $this->recordTransaction('2026-03-01', $this->expenseItem, 20, 'Biaya tengah periode');
        $this->recordTransaction('2026-08-08', $this->expenseItem, 30, 'Biaya akhir');
        $this->recordTransaction('2026-08-09', $this->expenseItem, 500, 'Di luar rentang akhir');

        $this->get(route('laporan.rab', [
            'tanggal_mulai' => '2026-02-05',
            'tanggal_akhir' => '2026-08-08',
        ]))
            ->assertOk()
            ->assertSee('RAB Penerimaan')
            ->assertSee('Realisasi Penerimaan')
            ->assertSee('RAB Pengeluaran')
            ->assertSee('Realisasi Pengeluaran')
            ->assertSee('Rp3rb')
            ->assertSee('data-report-view-tab="rab-month-2026-02"', false)
            ->assertSee('data-report-view-panel="rab-month-2026-02" hidden', false)
            ->assertSee('5 Februari 2026 – 8 Agustus 2026')
            ->assertSee('5 Februari 2026')
            ->assertSee('8 Agustus 2026')
            ->assertSee('TOTAL AKUMULASI PERIODE')
            ->assertDontSee('Untuk rentang parsial')
            ->assertDontSee('Realisasi dibatasi pada tanggal')
            ->assertDontSee('name="periode_mode"', false)
            ->assertViewHas('periodTotals', function (array $totals) {
                return $totals['income_budget'] === 3000.0
                    && $totals['income_actual'] === 100.0
                    && $totals['expense_budget'] === 700.0
                    && $totals['expense_actual'] === 50.0;
            })
            ->assertViewHas('monthlyReports', function ($reports) {
                return $reports->count() === 7
                    && $reports->first()['full_month'] === false
                    && $reports->last()['full_month'] === false;
            });

        $response = $this->get(route('laporan.rab.export', [
            'tanggal_mulai' => '2026-02-05',
            'tanggal_akhir' => '2026-08-08',
        ]));
        $response->assertOk()->assertDownload('laporan-rab-2026-02-05-sampai-2026-08-08.xlsx');

        $path = tempnam(sys_get_temp_dir(), 'laporan-rab-range-');
        try {
            file_put_contents($path, $response->streamedContent());
            $spreadsheet = IOFactory::load($path);
            $this->assertCount(8, $spreadsheet->getAllSheets());
            $this->assertSame('Ringkasan Periode', $spreadsheet->getSheet(0)->getTitle());
            $this->assertSame('=ROUND(SUM(C5:C11),2)', $spreadsheet->getSheet(0)->getCell('C12')->getValue());
            $this->assertSame(3000, (int) $spreadsheet->getSheet(0)->getCell('C12')->getCalculatedValue());
            $this->assertSame('1 Februari 2026 – 28 Februari 2026', $spreadsheet->getSheet(1)->getCell('A2')->getValue());
            $this->assertSame('=ROUND(D5-E5,2)', $spreadsheet->getSheet(1)->getCell('F5')->getValue());
            $this->assertSame('=ROUND(IFERROR(E5/D5*100,0),2)', $spreadsheet->getSheet(1)->getCell('G5')->getValue());
        } finally {
            if (isset($spreadsheet)) {
                $spreadsheet->disconnectWorksheets();
            }
            unlink($path);
        }
    }

    public function test_zero_budget_shows_zero_realization_percentage_without_dividing_by_zero(): void
    {
        $this->recordTransaction('2026-09-03', $this->expenseItem, 500, 'Pembayaran tanpa pagu');

        $this->get(route('laporan.rab', ['tahun' => 2026, 'bulan' => 9]))
            ->assertOk()
            ->assertSee('0,00%')
            ->assertSee('(Rp500)');
    }

    public function test_business_line_filter_scopes_report_and_excel_export(): void
    {
        $arsAccount = $this->createAccount('4.130.661', 'Jasa ARS');
        $arsItem = MasterDeskripsi::create([
            'id_coa' => $arsAccount->id_coa,
            'nama_deskripsi' => 'Jasa ARS',
            'kategori' => 'CASH_IN',
            'lini_usaha' => 'ARS',
            'urutan' => 3,
        ]);
        Budget::create([
            'id_deskripsi' => $arsItem->id_deskripsi,
            'tahun' => '2026',
            'bulan' => 9,
            'minggu_1' => 100,
        ]);
        $this->recordTransaction('2026-09-03', $arsItem, 50, 'Pendapatan jasa recycle');
        $this->recordTransaction('2026-09-04', $arsItem, 25, 'Pendapatan jasa recycle tanpa pos');
        Transaksi::query()
            ->where('deskripsi', 'Pendapatan jasa recycle tanpa pos')
            ->update(['id_deskripsi' => null]);
        $this->recordTransaction('2026-09-03', $this->incomeItem, 40, 'Penerimaan edukasi');

        $this->get(route('laporan.rab', ['tahun' => 2026, 'bulan' => 9, 'lini' => 'ARS']))
            ->assertOk()
            ->assertSee('Report ARS.')
            ->assertSee('Jasa ARS')
            ->assertSee('Rp75')
            ->assertDontSee('Penerimaan Kuliah')
            ->assertDontSee('Biaya Operasional');

        $this->get(route('laporan.rab.detail', [
            'tahun' => 2026,
            'bulan' => 9,
            'kategori' => 'CASH_IN',
            'lini' => 'ARS',
        ]))
            ->assertOk()
            ->assertSee('Pendapatan jasa recycle')
            ->assertSee('Pendapatan jasa recycle tanpa pos')
            ->assertDontSee('Penerimaan edukasi');

        $response = $this->get(route('laporan.rab.export', [
            'tahun' => 2026,
            'bulan' => 9,
            'lini' => 'ARS',
        ]));
        $response->assertOk()->assertDownload('laporan-rab-2026-09-ars.xlsx');

        $path = tempnam(sys_get_temp_dir(), 'laporan-rab-ars-');
        file_put_contents($path, $response->streamedContent());

        try {
            $spreadsheet = IOFactory::load($path);
            $sheet = $spreadsheet->getActiveSheet();
            $this->assertSame(
                'Periode laporan: 1 September 2026 – 30 September 2026 | Lini usaha: ARS (ATMI Recycle Studio)',
                $sheet->getCell('A2')->getValue()
            );
            $this->assertStringContainsString('Jasa ARS', $sheet->getCell('A6')->getValue());
            $this->assertStringNotContainsString('Penerimaan Kuliah', $sheet->getCell('A6')->getValue());
            $spreadsheet->disconnectWorksheets();
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function test_line_report_shows_expense_mix_and_computes_operating_and_investment_percentages(): void
    {
        $arsRevenue = $this->createAccount('4.130.661', 'Jasa ARS');
        $arsOperating = $this->createAccount('5.130.631', 'Biaya ARS');
        $arsInvestment = $this->createAccount('1.500.170', 'Inventaris ARS');
        $incomeItem = MasterDeskripsi::create([
            'id_coa' => $arsRevenue->id_coa,
            'nama_deskripsi' => 'Jasa ARS',
            'kategori' => 'CASH_IN',
            'lini_usaha' => 'ARS',
            'urutan' => 3,
        ]);
        $operatingItem = MasterDeskripsi::create([
            'id_coa' => $arsOperating->id_coa,
            'nama_deskripsi' => 'Biaya Operasional ARS',
            'kategori' => 'CASH_OUT',
            'lini_usaha' => 'ARS',
            'allocation_section' => 'OVERHEAD',
            'urutan' => 4,
        ]);
        $investmentItem = MasterDeskripsi::create([
            'id_coa' => $arsInvestment->id_coa,
            'nama_deskripsi' => 'Investasi ARS',
            'kategori' => 'CASH_OUT',
            'lini_usaha' => 'ARS',
            'urutan' => 5,
        ]);

        Budget::create([
            'id_deskripsi' => $incomeItem->id_deskripsi,
            'tahun' => '2026',
            'bulan' => 9,
            'minggu_1' => 1000,
        ]);
        Budget::create([
            'id_deskripsi' => $operatingItem->id_deskripsi,
            'tahun' => '2026',
            'bulan' => 9,
            'minggu_1' => 60,
        ]);
        Budget::create([
            'id_deskripsi' => $investmentItem->id_deskripsi,
            'tahun' => '2026',
            'bulan' => 9,
            'minggu_1' => 40,
        ]);
        $this->recordTransaction('2026-09-03', $incomeItem, 1000, 'Pendapatan ARS');
        $this->recordTransaction('2026-09-03', $operatingItem, 30, 'Biaya operasional ARS');
        $this->recordTransaction('2026-09-03', $investmentItem, 20, 'Investasi ARS');

        $this->get(route('laporan.rab', ['tahun' => 2026, 'bulan' => 9, 'lini' => 'ARS']))
            ->assertOk()
            ->assertSee('Ringkasan ARS')
            ->assertSee('Operasional')
            ->assertSee('Investasi')
            ->assertViewHas('allocationSummary', function (array $summary) {
                return $summary['OVERHEAD']['budget_percentage'] === 60.0
                    && $summary['OVERHEAD']['realization_percentage'] === 60.0
                    && $summary['INVESTASI']['budget_percentage'] === 40.0
                    && $summary['INVESTASI']['realization_percentage'] === 40.0;
            });
    }

    public function test_cash_in_to_an_expense_mapping_reduces_rab_expense_realization(): void
    {
        $this->recordTransaction('2026-09-10', $this->expenseItem, 1000, 'Pembayaran biaya');
        $transaction = Transaksi::create([
            'tgl_transaksi' => '2026-09-11',
            'sumber_dana' => 'kas',
            'id_sumber_coa' => $this->cashAccount->id_coa,
            'id_deskripsi' => $this->expenseItem->id_deskripsi,
            'deskripsi' => 'Pengembalian biaya',
            'created_by' => $this->user->id_user,
        ]);
        DetailTransaksi::create([
            'id_transaksi' => $transaction->id_transaksi,
            'id_coa' => $this->cashAccount->id_coa,
            'debit' => 200,
            'kredit' => 0,
        ]);
        DetailTransaksi::create([
            'id_transaksi' => $transaction->id_transaksi,
            'id_coa' => $this->expenseAccount->id_coa,
            'debit' => 0,
            'kredit' => 200,
        ]);

        $this->get(route('laporan.rab', ['tahun' => 2026, 'bulan' => 9, 'lini' => 'EDUKASI']))
            ->assertOk()
            ->assertViewHas('totals', function (array $totals) {
                return $totals['CASH_OUT']['realization_total'] === 800.0;
            });
    }

    public function test_actual_amount_links_to_the_filtered_transaction_details(): void
    {
        $this->recordTransaction('2026-09-24', $this->expenseItem, 2500, 'Pembayaran listrik');
        $this->recordTransaction('2026-09-23', $this->expenseItem, 1000, 'Pembayaran sebelumnya');

        $this->get(route('laporan.rab.detail', [
            'tahun' => 2026,
            'bulan' => 9,
            'id_deskripsi' => $this->expenseItem->id_deskripsi,
            'minggu' => 4,
        ]))
            ->assertOk()
            ->assertSee('Rincian Realisasi RAB')
            ->assertSee('Pembayaran listrik')
            ->assertDontSee('Pembayaran sebelumnya')
            ->assertSee('Rp2.500');
    }

    public function test_negative_ending_balance_uses_accounting_format_and_red_highlight(): void
    {
        Budget::create([
            'id_deskripsi' => $this->expenseItem->id_deskripsi,
            'tahun' => '2026',
            'bulan' => 9,
            'minggu_1' => 500,
            'minggu_2' => 0,
            'minggu_3' => 0,
            'minggu_4' => 0,
        ]);
        $this->recordTransaction('2026-09-03', $this->expenseItem, 1250000, 'Pembayaran operasional');

        $this->get(route('laporan.rab', ['tahun' => 2026, 'bulan' => 9]))
            ->assertOk()
            ->assertSee('(Rp500)')
            ->assertSee('(Rp1.250.000)')
            ->assertSee('amount-negative');
    }

    public function test_excel_export_contains_the_report_and_calculation_formulas(): void
    {
        Budget::create([
            'id_deskripsi' => $this->incomeItem->id_deskripsi,
            'tahun' => '2026',
            'bulan' => 9,
            'minggu_1' => 100,
            'minggu_2' => 200,
            'minggu_3' => 300,
            'minggu_4' => 400,
        ]);
        Budget::create([
            'id_deskripsi' => $this->expenseItem->id_deskripsi,
            'tahun' => '2026',
            'bulan' => 9,
            'minggu_1' => 150,
            'minggu_2' => 0,
            'minggu_3' => 0,
            'minggu_4' => 0,
        ]);
        $this->recordTransaction('2026-09-01', $this->incomeItem, 100, 'Penerimaan kuliah');
        $this->recordTransaction('2026-09-03', $this->expenseItem, 200, 'Pembayaran operasional');

        $response = $this->get(route('laporan.rab.export', ['tahun' => 2026, 'bulan' => 9]));
        $response->assertOk()
            ->assertDownload('laporan-rab-2026-09.xlsx');

        $path = tempnam(sys_get_temp_dir(), 'laporan-rab-');
        file_put_contents($path, $response->streamedContent());

        try {
            $spreadsheet = IOFactory::load($path);
            $sheet = $spreadsheet->getActiveSheet();
            $this->assertSame('LAPORAN RENCANA ANGGARAN BIAYA', $sheet->getCell('A1')->getValue());
            $this->assertSame(
                'Periode laporan: 1 September 2026 – 30 September 2026 | Lini usaha: Semua Lini Usaha',
                $sheet->getCell('A2')->getValue()
            );
            $this->assertSame('=SUM(B6:B6)', $sheet->getCell('B7')->getValue());
            $this->assertSame('=ROUND(B7-B10,2)', $sheet->getCell('B11')->getValue());
            $this->assertSame('=ROUND(B11+D7-D10,2)', $sheet->getCell('D11')->getValue());
            $this->assertSame('=ROUND(SUM(B6,D6,F6,H6),2)', $sheet->getCell('J6')->getValue());
            $this->assertSame('=ROUND(J6-SUM(C6,E6,G6,I6),2)', $sheet->getCell('K6')->getValue());
            $this->assertSame('=ROUND(IFERROR(SUM(C6,E6,G6,I6)/J6*100,0),2)', $sheet->getCell('L6')->getValue());
            $this->assertSame('=ROUND(J9-SUM(C9,E9,G9,I9),2)', $sheet->getCell('K9')->getValue());
            $this->assertSame('=ROUND(IFERROR(SUM(C9,E9,G9,I9)/J9*100,0),2)', $sheet->getCell('L9')->getValue());
            $this->assertEquals(1000, $sheet->getCell('J6')->getCalculatedValue());
            $this->assertEquals(10, $sheet->getCell('L6')->getCalculatedValue());
            $this->assertEquals(-50, $sheet->getCell('K9')->getCalculatedValue());
            $this->assertEquals(133.33, $sheet->getCell('L9')->getCalculatedValue());
            $this->assertSame('FBAA19', $sheet->getStyle('A3')->getFill()->getStartColor()->getRGB());
            $this->assertSame('E5E7EB', $sheet->getStyle('A5')->getFill()->getStartColor()->getRGB());
            $this->assertSame('CBD5E1', $sheet->getStyle('A7')->getFill()->getStartColor()->getRGB());
            $this->assertSame('FBAA19', $sheet->getStyle('A11')->getFill()->getStartColor()->getRGB());
            $this->assertSame('"Rp" #,##0;[Red]("Rp" #,##0);-', $sheet->getStyle('B11')->getNumberFormat()->getFormatCode());
            $this->assertSame('0.00"%"', $sheet->getStyle('L6')->getNumberFormat()->getFormatCode());
            $this->assertSame('F3E8FF', $sheet->getStyle('B6')->getFill()->getStartColor()->getRGB());
            $this->assertSame('D8B4FE', $sheet->getStyle('C6')->getFill()->getStartColor()->getRGB());
            $spreadsheet->disconnectWorksheets();
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    private function createAccount(string $code, string $name): ChartOfAccount
    {
        return ChartOfAccount::create([
            'kode_akun' => $code,
            'nama_akun' => $name,
            'tipe_akun' => str_starts_with($code, '4') ? 'REVENUE' : 'ASSET',
            'normal_balance' => str_starts_with($code, '4') ? 'CREDIT' : 'DEBIT',
        ]);
    }

    private function recordTransaction(string $date, MasterDeskripsi $item, int $amount, string $description): void
    {
        $isIncome = $item->kategori === 'CASH_IN';
        $transaction = Transaksi::create([
            'tgl_transaksi' => $date,
            'sumber_dana' => 'kas',
            'id_sumber_coa' => $this->cashAccount->id_coa,
            'id_deskripsi' => $item->id_deskripsi,
            'deskripsi' => $description,
            'created_by' => $this->user->id_user,
        ]);

        DetailTransaksi::create([
            'id_transaksi' => $transaction->id_transaksi,
            'id_coa' => $this->cashAccount->id_coa,
            'debit' => $isIncome ? $amount : 0,
            'kredit' => $isIncome ? 0 : $amount,
        ]);
        DetailTransaksi::create([
            'id_transaksi' => $transaction->id_transaksi,
            'id_coa' => $item->id_coa,
            'debit' => $isIncome ? 0 : $amount,
            'kredit' => $isIncome ? $amount : 0,
        ]);
    }
}
