<?php

namespace Tests\Feature;

use App\Models\Budget;
use App\Models\ChartOfAccount;
use App\Models\DetailTransaksi;
use App\Models\MasterDeskripsi;
use App\Models\Transaksi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    private User $user;

    private ChartOfAccount $cashAccount;

    private ChartOfAccount $bankAccount;

    private ChartOfAccount $revenueAccount;

    private ChartOfAccount $expenseAccount;

    private MasterDeskripsi $incomeItem;

    private MasterDeskripsi $expenseItem;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::create(2026, 9, 18));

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
            'nama' => 'Dashboard Test',
            'username' => 'dashboard-test',
            'sandi' => 'test',
            'peran' => 'Admin',
        ]);
        $this->actingAs($this->user);

        $cashParent = $this->createAccount('1.110.200', 'Kas');
        $bankParent = $this->createAccount('1.120.200', 'Bank');
        $revenueParent = $this->createAccount('4.100.000', 'Pendapatan');
        $expenseParent = $this->createAccount('5.100.000', 'Beban');
        $this->cashAccount = $this->createAccount('1.110.210', 'Kas Utama', $cashParent->id_coa);
        $this->bankAccount = $this->createAccount('1.120.210', 'Bank Utama', $bankParent->id_coa);
        $this->revenueAccount = $this->createAccount('4.100.010', 'Pendapatan Kuliah', $revenueParent->id_coa);
        $this->expenseAccount = $this->createAccount('5.100.010', 'Beban Operasional', $expenseParent->id_coa);
        $this->incomeItem = MasterDeskripsi::create([
            'id_coa' => $this->revenueAccount->id_coa,
            'nama_deskripsi' => 'Penerimaan Kuliah',
            'kategori' => 'CASH_IN',
            'urutan' => 1,
        ]);
        $this->expenseItem = MasterDeskripsi::create([
            'id_coa' => $this->expenseAccount->id_coa,
            'nama_deskripsi' => 'Beban Operasional',
            'kategori' => 'CASH_OUT',
            'urutan' => 2,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_dashboard_displays_current_month_income_statement_and_weekly_profit_loss_data(): void
    {
        Budget::create([
            'id_deskripsi' => $this->incomeItem->id_deskripsi,
            'tahun' => '2026',
            'bulan' => 9,
            'minggu_1' => 1000,
            'minggu_2' => 1000,
            'minggu_3' => 1000,
            'minggu_4' => 1000,
        ]);
        Budget::create([
            'id_deskripsi' => $this->expenseItem->id_deskripsi,
            'tahun' => '2026',
            'bulan' => 9,
            'minggu_1' => 500,
            'minggu_2' => 500,
            'minggu_3' => 500,
            'minggu_4' => 500,
        ]);

        $this->recordTransaction('2026-08-31', $this->cashAccount, $this->incomeItem, 'income', 100, 'Saldo awal kas');
        $this->recordTransaction('2026-09-01', $this->cashAccount, $this->incomeItem, 'income', 1000, 'Pendapatan kas');
        $this->recordTransaction('2026-09-05', $this->cashAccount, $this->expenseItem, 'expense', 300, 'Pengeluaran kas');
        $this->recordTransaction('2026-09-10', $this->bankAccount, $this->incomeItem, 'income', 2000, 'Pendapatan bank');
        $this->recordTransaction('2026-09-15', $this->bankAccount, $this->expenseItem, 'expense', 500, 'Pengeluaran bank');

        $response = $this->get(route('dashboard'));

        $response->assertOk()
            ->assertViewHas('monthName', 'September')
            ->assertViewHas('income', 3000.0)
            ->assertViewHas('expense', 800.0)
            ->assertViewHas('profitLoss', 2200.0)
            ->assertViewHas('cashBalance', 800.0)
            ->assertViewHas('bankBalance', 1500.0)
            ->assertViewHas('totalBalance', 2300.0)
            ->assertViewHas('budgetAbsorption', 40)
            ->assertViewHas('budgetRealizedExpense', 800.0)
            ->assertViewHas('allocationAlerts', function (array $alerts) {
                return in_array('Anggaran Laba Rugi: Overhead masih di bawah batas minimal 15%.', $alerts, true)
                    && in_array('Anggaran Laba Rugi: Investasi masih di bawah batas minimal 15%.', $alerts, true)
                    && in_array('Realisasi Laba Rugi: Operasional melebihi batas maksimal 60%.', $alerts, true);
            })
            ->assertViewHas('allocationStatuses', fn (array $statuses) => $statuses['OPERASIONAL']['status'] === 'warning')
            ->assertViewHas('allocationSummary', function (array $summary) {
                return $summary['OPERASIONAL']['budget_percentage'] === 100.0;
            })
            ->assertViewHas('incomeCompact', 'Rp3rb')
            ->assertViewHas('expenseCompact', 'Rp800')
            ->assertViewHas('profitLossCompact', 'Rp2,2rb')
            ->assertViewHas('totalBalanceCompact', 'Rp2,3rb')
            ->assertViewHas('monthlyTransactionCount', 4)
            ->assertViewHas('chartIncome', [1000.0, 2000.0, 0.0, 0.0])
            ->assertViewHas('chartExpenses', [300.0, 500.0, 0.0, 0.0])
            ->assertViewHas('chartProfitLoss', [700.0, 1500.0, 0.0, 0.0])
            ->assertSee('Total Pendapatan Laba Rugi (September)')
            ->assertSee('Pendapatan bank')
            ->assertSee('Rp3.000');
        $this->assertSame(4, substr_count($response->getContent(), 'class="floating-card metric-card'));
    }

    public function test_dashboard_marks_expense_allocation_percentages_unavailable_when_net_expense_is_not_positive(): void
    {
        $expense = Transaksi::create([
            'tgl_transaksi' => '2026-09-10',
            'sumber_dana' => 'kas',
            'id_sumber_coa' => $this->cashAccount->id_coa,
            'id_deskripsi' => $this->expenseItem->id_deskripsi,
            'deskripsi' => 'Pembayaran biaya',
            'created_by' => $this->user->id_user,
        ]);
        DetailTransaksi::create([
            'id_transaksi' => $expense->id_transaksi,
            'id_coa' => $this->cashAccount->id_coa,
            'debit' => 0,
            'kredit' => 100,
        ]);
        DetailTransaksi::create([
            'id_transaksi' => $expense->id_transaksi,
            'id_coa' => $this->expenseAccount->id_coa,
            'debit' => 100,
            'kredit' => 0,
        ]);
        $refund = Transaksi::create([
            'tgl_transaksi' => '2026-09-11',
            'sumber_dana' => 'kas',
            'id_sumber_coa' => $this->cashAccount->id_coa,
            'id_deskripsi' => $this->expenseItem->id_deskripsi,
            'deskripsi' => 'Pengembalian biaya',
            'created_by' => $this->user->id_user,
        ]);
        DetailTransaksi::create([
            'id_transaksi' => $refund->id_transaksi,
            'id_coa' => $this->cashAccount->id_coa,
            'debit' => 150,
            'kredit' => 0,
        ]);
        DetailTransaksi::create([
            'id_transaksi' => $refund->id_transaksi,
            'id_coa' => $this->expenseAccount->id_coa,
            'debit' => 0,
            'kredit' => 150,
        ]);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('allocationHasActual', true)
            ->assertViewHas('allocationActualPercentageAvailable', false)
            ->assertViewHas('allocationSummary', function (array $summary) {
                return $summary['OPERASIONAL']['actual'] === -50.0
                    && $summary['OPERASIONAL']['actual_percentage'] === null;
            })
            ->assertSee('Total realisasi bersih nol/negatif; proporsi tidak dapat dihitung.');
    }

    public function test_dashboard_warns_when_expense_allocation_is_approaching_a_limit(): void
    {
        $this->expenseItem->update(['allocation_section' => 'OPERASIONAL']);
        $overheadAccount = $this->createAccount('5.100.020', 'Beban Overhead');
        $overheadItem = MasterDeskripsi::create([
            'id_coa' => $overheadAccount->id_coa,
            'nama_deskripsi' => 'Beban Overhead',
            'kategori' => 'CASH_OUT',
            'lini_usaha' => 'EDUKASI',
            'allocation_section' => 'OVERHEAD',
            'urutan' => 3,
        ]);
        $investmentAccount = $this->createAccount('5.100.030', 'Beban Investasi');
        $investmentItem = MasterDeskripsi::create([
            'id_coa' => $investmentAccount->id_coa,
            'nama_deskripsi' => 'Beban Investasi',
            'kategori' => 'CASH_OUT',
            'lini_usaha' => 'EDUKASI',
            'allocation_section' => 'INVESTASI',
            'urutan' => 4,
        ]);
        foreach ([
            [$this->expenseItem, 580],
            [$overheadItem, 200],
            [$investmentItem, 220],
        ] as [$item, $amount]) {
            Budget::create([
                'id_deskripsi' => $item->id_deskripsi,
                'tahun' => '2026',
                'bulan' => 9,
                'minggu_1' => $amount,
            ]);
        }

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('allocationStatuses', function (array $statuses) {
                return $statuses['OPERASIONAL']['status'] === 'near'
                    && $statuses['OVERHEAD']['status'] === 'near'
                    && $statuses['INVESTASI']['status'] === 'ok';
            })
            ->assertSee('MENDEKATI BATAS');
    }

    public function test_latest_transactions_are_empty_when_current_month_has_no_transactions(): void
    {
        $this->recordTransaction('2026-09-30', $this->cashAccount, $this->incomeItem, 'income', 1000, 'Transaksi bulan lalu');
        Carbon::setTestNow(Carbon::create(2026, 10, 6));

        $response = $this->get(route('dashboard'));

        $response->assertOk()
            ->assertViewHas('monthName', 'Oktober')
            ->assertViewHas('latestTransactions', fn ($transactions) => $transactions->isEmpty())
            ->assertViewHas('monthlyTransactionCount', 0)
            ->assertDontSee('Transaksi bulan lalu')
            ->assertSee('Belum ada transaksi.')
            ->assertSee('Menampilkan 0 dari 0 transaksi bulan ini');
    }

    public function test_dashboard_counts_unlinked_transactions_when_their_coa_mapping_is_unique(): void
    {
        Budget::create([
            'id_deskripsi' => $this->expenseItem->id_deskripsi,
            'tahun' => '2026',
            'bulan' => 9,
            'minggu_1' => 100,
            'minggu_2' => 100,
            'minggu_3' => 100,
            'minggu_4' => 100,
        ]);
        $this->expenseItem->update(['allocation_section' => 'OVERHEAD']);
        $transaction = Transaksi::create([
            'tgl_transaksi' => '2026-09-12',
            'sumber_dana' => 'kas',
            'id_sumber_coa' => $this->cashAccount->id_coa,
            'id_deskripsi' => null,
            'deskripsi' => 'Pengeluaran tanpa pos RAB',
            'created_by' => $this->user->id_user,
        ]);
        DetailTransaksi::create([
            'id_transaksi' => $transaction->id_transaksi,
            'id_coa' => $this->cashAccount->id_coa,
            'debit' => 0,
            'kredit' => 250,
        ]);
        DetailTransaksi::create([
            'id_transaksi' => $transaction->id_transaksi,
            'id_coa' => $this->expenseAccount->id_coa,
            'debit' => 250,
            'kredit' => 0,
        ]);
        $refund = Transaksi::create([
            'tgl_transaksi' => '2026-09-12',
            'sumber_dana' => 'kas',
            'id_sumber_coa' => $this->cashAccount->id_coa,
            'id_deskripsi' => $this->expenseItem->id_deskripsi,
            'deskripsi' => 'Pengembalian biaya',
            'created_by' => $this->user->id_user,
        ]);
        DetailTransaksi::create([
            'id_transaksi' => $refund->id_transaksi,
            'id_coa' => $this->cashAccount->id_coa,
            'debit' => 50,
            'kredit' => 0,
        ]);
        DetailTransaksi::create([
            'id_transaksi' => $refund->id_transaksi,
            'id_coa' => $this->expenseAccount->id_coa,
            'debit' => 0,
            'kredit' => 50,
        ]);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('chartExpenses', [0.0, 200.0, 0.0, 0.0])
            ->assertViewHas('chartProfitLoss', [0.0, -200.0, 0.0, 0.0])
            ->assertViewHas('budgetRealizedExpense', 200.0)
            ->assertViewHas('allocationSummary', function (array $summary) {
                return $summary['OVERHEAD']['budget'] === 400.0
                    && $summary['OVERHEAD']['actual'] === 200.0;
            });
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

    private function recordTransaction(
        string $date,
        ChartOfAccount $source,
        MasterDeskripsi $item,
        string $type,
        int $amount,
        string $description
    ): void {
        $transaction = Transaksi::create([
            'tgl_transaksi' => $date,
            'sumber_dana' => $source->id_coa === $this->cashAccount->id_coa ? 'kas' : 'bank',
            'id_sumber_coa' => $source->id_coa,
            'id_deskripsi' => $item->id_deskripsi,
            'deskripsi' => $description,
            'created_by' => $this->user->id_user,
        ]);
        $isIncome = $type === 'income';
        DetailTransaksi::create([
            'id_transaksi' => $transaction->id_transaksi,
            'id_coa' => $source->id_coa,
            'debit' => $isIncome ? $amount : 0,
            'kredit' => $isIncome ? 0 : $amount,
        ]);
        DetailTransaksi::create([
            'id_transaksi' => $transaction->id_transaksi,
            'id_coa' => $isIncome ? $this->revenueAccount->id_coa : $this->expenseAccount->id_coa,
            'debit' => $isIncome ? 0 : $amount,
            'kredit' => $isIncome ? $amount : 0,
        ]);
    }
}
