<?php

namespace Tests\Feature;

use App\Models\ChartOfAccount;
use App\Models\DetailTransaksi;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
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
        Schema::create('transaksi', function (Blueprint $table) {
            $table->id('id_transaksi');
            $table->date('tgl_transaksi');
            $table->string('sumber_dana');
            $table->unsignedBigInteger('id_sumber_coa');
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
            ->assertSee('1–30 September 2026')
            ->assertSee('Rp1.000')
            ->assertSee('Rp100')
            ->assertSee('Rp30')
            ->assertSee('Rp680')
            ->assertSee('LABA / RUGI BERSIH SETELAH PAJAK')
            ->assertDontSee('LABA / (RUGI)')
            ->assertSee('value="2025"', false)
            ->assertSee('2025</option>', false)
            ->assertDontSee('Rp1.500')
            ->assertDontSee('Rp1.900');
    }

    public function test_excel_export_contains_the_filtered_report_and_summary(): void
    {
        $this->addDetail('2026-09-10', $this->accounts['revenue'], 0, 1000);
        $this->addDetail('2026-09-10', $this->accounts['cost'], 200, 0);
        $this->addDetail('2026-09-10', $this->accounts['expense'], 100, 0);
        $this->addDetail('2026-09-10', $this->accounts['tax'], 50, 0);
        $this->addDetail('2026-09-10', $this->accounts['other_income'], 0, 40);
        $this->addDetail('2026-09-10', $this->accounts['other_expense'], 10, 0);

        $response = $this->get(route('laporan.laba-rugi.export', [
            'bulan' => 9,
            'tahun' => 2026,
            'tanggal_mulai' => '2026-09-01',
            'tanggal_akhir' => '2026-09-15',
        ]));

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
            ->assertHeader('Content-Disposition', 'attachment; filename="laba-rugi-2026-09.xls"')
            ->assertSee('urn:schemas-microsoft-com:office:spreadsheet', false)
            ->assertSee('Periode: 1–15 September 2026')
            ->assertSee('680.00', false)
            ->assertSee('<Borders>', false)
            ->assertSee('<Column ss:Width="460"/>', false)
            ->assertSee('#FDE68A', false)
            ->assertSee('#D1D5DB', false)
            ->assertSee('LABA / RUGI BERSIH SETELAH PAJAK')
            ->assertDontSee('Total Pendapatan', false);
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
            ->assertSee('1–15 September 2026')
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
}
