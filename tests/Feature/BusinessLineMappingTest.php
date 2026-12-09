<?php

namespace Tests\Feature;

use App\Models\ChartOfAccount;
use App\Models\MasterDeskripsi;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BusinessLineMappingTest extends TestCase
{
    private User $financeUser;

    private ChartOfAccount $detailAccount;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['activity_logs', 'transaksi', 'budgets', 'master_deskripsi', 'coa', 'users'] as $table) {
            Schema::dropIfExists($table);
        }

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
            $table->timestamps();
        });
        Schema::create('transaksi', function (Blueprint $table) {
            $table->id('id_transaksi');
            $table->unsignedBigInteger('id_deskripsi')->nullable();
            $table->timestamps();
        });
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id('id_log');
            $table->unsignedBigInteger('id_user')->nullable();
            $table->string('tipe_aktivitas');
            $table->text('deskripsi');
            $table->string('ip_address')->nullable();
            $table->timestamps();
        });

        $this->financeUser = User::create([
            'nama' => 'Finance User',
            'username' => 'mapping-finance',
            'sandi' => 'test',
            'peran' => 'Staff Finance',
        ]);
        $this->actingAs($this->financeUser);

        $parent = ChartOfAccount::create([
            'kode_akun' => '4.130.000',
            'nama_akun' => 'Pendapatan',
            'id_ortu' => null,
            'tipe_akun' => 'REVENUE',
            'normal_balance' => 'CREDIT',
        ]);
        $this->detailAccount = ChartOfAccount::create([
            'kode_akun' => '4.130.650',
            'nama_akun' => 'Pendapatan Training',
            'id_ortu' => $parent->id_coa,
            'tipe_akun' => 'REVENUE',
            'normal_balance' => 'CREDIT',
        ]);
    }

    public function test_finance_user_can_create_a_business_line_mapping(): void
    {
        $response = $this->post(route('business-lines.store'), [
            'nama_deskripsi' => 'Pendapatan Training',
            'id_coa' => $this->detailAccount->id_coa,
            'kategori' => 'CASH_IN',
            'lini_usaha' => 'TRAINING',
        ]);

        $response->assertRedirect(route('business-lines.index'));
        $this->assertDatabaseHas('master_deskripsi', [
            'nama_deskripsi' => 'Pendapatan Training',
            'id_coa' => $this->detailAccount->id_coa,
            'kategori' => 'CASH_IN',
            'lini_usaha' => 'TRAINING',
        ]);
        $this->assertDatabaseHas('activity_logs', ['tipe_aktivitas' => 'create']);
    }

    public function test_expense_mapping_can_be_assigned_to_a_custom_allocation_section(): void
    {
        $parent = ChartOfAccount::create([
            'kode_akun' => '5.130.000',
            'nama_akun' => 'Biaya',
            'id_ortu' => null,
            'tipe_akun' => 'EXPENSE',
            'normal_balance' => 'DEBIT',
        ]);
        $expenseAccount = ChartOfAccount::create([
            'kode_akun' => '5.130.570',
            'nama_akun' => 'Biaya Pengadaan Training',
            'id_ortu' => $parent->id_coa,
            'tipe_akun' => 'EXPENSE',
            'normal_balance' => 'DEBIT',
        ]);

        $this->post(route('business-lines.store'), [
            'nama_deskripsi' => 'Biaya Pengadaan Training',
            'id_coa' => $expenseAccount->id_coa,
            'kategori' => 'CASH_OUT',
            'lini_usaha' => 'TRAINING',
            'allocation_section' => 'OVERHEAD',
        ])->assertRedirect(route('business-lines.index'));

        $mapping = MasterDeskripsi::query()->where('id_coa', $expenseAccount->id_coa)->firstOrFail();
        $this->assertSame('OVERHEAD', $mapping->allocation_section);

        $this->put(route('business-lines.update', $mapping->id_deskripsi), [
            'nama_deskripsi' => $mapping->nama_deskripsi,
            'id_coa' => $expenseAccount->id_coa,
            'kategori' => 'CASH_OUT',
            'lini_usaha' => 'TRAINING',
            'allocation_section' => 'INVESTASI',
            'lini' => 'ALL',
            'filter_kategori' => 'ALL',
        ])->assertRedirect(route('business-lines.index', ['lini' => 'ALL', 'kategori' => 'ALL']));

        $this->assertDatabaseHas('master_deskripsi', [
            'id_deskripsi' => $mapping->id_deskripsi,
            'allocation_section' => 'INVESTASI',
        ]);
    }

    public function test_line_mapping_page_is_limited_to_finance_and_admin_roles(): void
    {
        $response = $this->get(route('business-lines.index'));
        $response->assertOk()
            ->assertSee('Pemetaan COA &amp; Lini Usaha', false)
            ->assertSee('Pendapatan Training')
            ->assertDontSee('Urutan');

        $supervisor = User::create([
            'nama' => 'Supervisor',
            'username' => 'mapping-supervisor',
            'sandi' => 'test',
            'peran' => 'Kepala Bagian',
        ]);
        $this->actingAs($supervisor)
            ->get(route('business-lines.index'))
            ->assertForbidden();
    }

    public function test_mapping_in_use_cannot_be_deleted(): void
    {
        $mapping = MasterDeskripsi::create([
            'nama_deskripsi' => 'Pendapatan Training',
            'id_coa' => $this->detailAccount->id_coa,
            'kategori' => 'CASH_IN',
            'lini_usaha' => 'TRAINING',
            'urutan' => 1,
        ]);
        DB::table('transaksi')->insert([
            'id_deskripsi' => $mapping->id_deskripsi,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->delete(route('business-lines.destroy', $mapping->id_deskripsi))
            ->assertRedirect(route('business-lines.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('master_deskripsi', ['id_deskripsi' => $mapping->id_deskripsi]);
    }

    public function test_multiple_budget_mappings_can_use_the_same_coa(): void
    {
        foreach (['Pendapatan Training Sesi Umum', 'Pendapatan Training Sesi Khusus'] as $name) {
            $this->post(route('business-lines.store'), [
                'nama_deskripsi' => $name,
                'id_coa' => $this->detailAccount->id_coa,
                'kategori' => 'CASH_IN',
                'lini_usaha' => 'TRAINING',
            ])->assertRedirect(route('business-lines.index'));
        }

        $this->assertDatabaseCount('master_deskripsi', 2);
        $this->assertSame(
            2,
            MasterDeskripsi::query()->where('id_coa', $this->detailAccount->id_coa)->count()
        );
    }
}
