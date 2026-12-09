<?php

namespace Tests\Feature;

use App\Models\ChartOfAccount;
use App\Models\DetailTransaksi;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class NeracaTest extends TestCase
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
            'username' => 'neraca-test',
            'sandi' => 'test',
            'peran' => 'Admin',
        ]);
        $this->actingAs($this->user);

        $assetParent = $this->createAccount('1.000.000', 'ASET', 'DEBIT');
        $liabilityParent = $this->createAccount('2.000.000', 'LIABILITAS', 'CREDIT');
        $equityParent = $this->createAccount('3.000.000', 'EKUITAS', 'CREDIT');
        $revenueParent = $this->createAccount('4.000.000', 'PENDAPATAN', 'CREDIT');
        $expenseParent = $this->createAccount('5.000.000', 'BEBAN', 'DEBIT');

        $this->accounts = [
            'asset' => $this->createAccount('1.100.000', 'Kas', 'DEBIT', $assetParent->id_coa),
            'liability' => $this->createAccount('2.100.000', 'Hutang Usaha', 'CREDIT', $liabilityParent->id_coa),
            'equity' => $this->createAccount('3.100.000', 'Aset Neto', 'CREDIT', $equityParent->id_coa),
            'revenue' => $this->createAccount('4.100.000', 'Pendapatan Operasional', 'CREDIT', $revenueParent->id_coa),
            'expense' => $this->createAccount('5.100.000', 'Beban Operasional', 'DEBIT', $expenseParent->id_coa),
        ];
    }

    public function test_report_calculates_cumulative_balances_and_current_year_earnings(): void
    {
        $this->addDetail('2025-12-20', $this->accounts['asset'], 400, 0);
        $this->addDetail('2025-12-20', $this->accounts['liability'], 0, 100);
        $this->addDetail('2025-12-20', $this->accounts['equity'], 0, 300);
        $this->addDetail('2026-09-10', $this->accounts['asset'], 900, 0);
        $this->addDetail('2026-09-10', $this->accounts['revenue'], 0, 900);
        $this->addDetail('2026-09-15', $this->accounts['expense'], 200, 0);
        $this->addDetail('2026-09-15', $this->accounts['asset'], 0, 200);
        $this->addDetail('2026-10-10', $this->accounts['asset'], 100, 0);

        $this->get(route('laporan.neraca', ['bulan' => 9, 'tahun' => 2026]))
            ->assertOk()
            ->assertSee('Posisi per 30 September 2026')
            ->assertSee('Posisi saldo kumulatif per')
            ->assertSee('Rp1.100')
            ->assertSee('Rp100')
            ->assertSee('Rp1.000')
            ->assertSee('BALANCED')
            ->assertSee('class="metric-val text-val-green"', false)
            ->assertDontSee('(Rp0)', false)
            ->assertSee('coa_id='.$this->accounts['asset']->id_coa, false)
            ->assertSee('start_date=2026-09-01', false)
            ->assertSee('Laba / (Rugi) Periode Berjalan')
            ->assertSee('value="2025"', false);
    }

    public function test_unbalanced_report_marks_status_red_and_formats_negative_account_balances(): void
    {
        $this->addDetail('2026-10-01', $this->accounts['asset'], 0, 2000000);
        $this->addDetail('2026-10-01', $this->accounts['liability'], 0, 100);

        $this->get(route('laporan.neraca', ['bulan' => 10, 'tahun' => 2026]))
            ->assertOk()
            ->assertSee('NOT BALANCED')
            ->assertSee('class="metric-val text-val-red"', false)
            ->assertSee('class="metric-val amount-negative"', false)
            ->assertSee('class="amount-link amount-negative"', false)
            ->assertSee('(Rp2.000.100)')
            ->assertSee('(Rp2.000.000)')
            ->assertDontSee('Rp-2.000.000');
    }

    public function test_account_class_uses_its_standard_normal_balance_even_if_metadata_is_misconfigured(): void
    {
        $this->accounts['liability']->update(['normal_balance' => 'DEBIT']);
        $this->addDetail('2026-10-01', $this->accounts['liability'], 0, 1500);

        $this->get(route('laporan.neraca', ['bulan' => 10, 'tahun' => 2026]))
            ->assertOk()
            ->assertSee('Rp1.500')
            ->assertDontSee('(Rp1.500)');
    }

    public function test_linked_nominal_opens_the_selected_account_general_ledger_for_the_report_dates(): void
    {
        $this->addDetail('2026-09-10', $this->accounts['liability'], 0, 2500);

        $this->get(route('buku-kas.index', [
            'coa_id' => $this->accounts['liability']->id_coa,
            'start_date' => '2026-09-01',
            'end_date' => '2026-09-30',
        ]))
            ->assertOk()
            ->assertSee('Buku Besar Akun')
            ->assertSee('Hutang Usaha')
            ->assertSee('2026-09-01')
            ->assertSee('Rp 2.500');
    }

    public function test_excel_export_includes_filtered_report_and_account_totals(): void
    {
        $this->addDetail('2026-09-10', $this->accounts['asset'], 500, 0);
        $this->addDetail('2026-09-10', $this->accounts['liability'], 0, 200);
        $this->addDetail('2026-09-10', $this->accounts['revenue'], 0, 300);

        $this->get(route('laporan.neraca.export', [
            'bulan' => 9,
            'tahun' => 2026,
            'tanggal_mulai' => '2026-09-01',
            'tanggal_akhir' => '2026-09-15',
        ]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
            ->assertHeader('Content-Disposition', 'attachment; filename="neraca-2026-09-15.xls"')
            ->assertSee('urn:schemas-microsoft-com:office:spreadsheet', false)
            ->assertSee('Posisi per 15 September 2026')
            ->assertSee('<Column ss:Width="520"/>', false)
            ->assertSee('<Interior ss:Color="#FBAA19" ss:Pattern="Solid"/>', false)
            ->assertSee('ss:ID="Amount"', false)
            ->assertSee('ss:ID="Label1"', false)
            ->assertSee('500.00', false)
            ->assertSee('TOTAL LIABILITAS DAN EKUITAS');
    }

    private function createAccount(string $code, string $name, string $normalBalance, ?int $parentId = null): ChartOfAccount
    {
        return ChartOfAccount::create([
            'kode_akun' => $code,
            'nama_akun' => $name,
            'id_ortu' => $parentId,
            'tipe_akun' => match ($code[0]) {
                '1' => 'ASSET',
                '2' => 'LIABILITY',
                '3' => 'EQUITY',
                '4' => 'REVENUE',
                default => 'EXPENSE',
            },
            'normal_balance' => $normalBalance,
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
