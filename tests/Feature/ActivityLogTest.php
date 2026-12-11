<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->id('id_user');
            $table->string('nama');
            $table->string('username')->unique();
            $table->string('sandi');
            $table->string('peran');
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id('id_log');
            $table->foreignId('id_user')->nullable()->constrained('users', 'id_user')->nullOnDelete();
            $table->enum('tipe_aktivitas', ['create', 'update', 'delete'])->nullable();
            $table->text('deskripsi')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });
    }

    public function test_activity_log_page_displays_database_records(): void
    {
        /** @var User $user */
        $user = User::factory()->create([
            'nama' => 'Jane Doe',
            'peran' => 'Staff Finance',
        ]);

        ActivityLog::create([
            'id_user' => $user->id_user,
            'tipe_aktivitas' => 'create',
            'deskripsi' => 'Menambahkan transaksi SPP',
            'created_at' => '2026-09-23 09:15:22',
        ]);

        $this->actingAs($user)->get('/log-activity')
            ->assertOk()
            ->assertSee('Jane Doe')
            ->assertSee('Staff Finance')
            ->assertSee('23/09/2026 16:15:22')
            ->assertSee('Menambahkan transaksi SPP')
            ->assertSee('data-workspace-mode="standalone"', false)
            ->assertDontSee('class="workspace-tabs"', false)
            ->assertSee('Riwayat Aktivitas')
            ->assertDontSee('390 aktivitas');
    }

    public function test_date_range_and_search_filters_are_applied_together(): void
    {
        /** @var User $jane */
        $jane = User::factory()->create([
            'nama' => 'Jane Doe',
            'peran' => 'Staff Finance',
        ]);
        /** @var User $john */
        $john = User::factory()->create([
            'nama' => 'John Doe',
            'peran' => 'Admin',
        ]);

        ActivityLog::create([
            'id_user' => $jane->id_user,
            'tipe_aktivitas' => 'create',
            'deskripsi' => 'Menambahkan transaksi',
            'created_at' => '2026-09-20 23:59:59',
        ]);
        ActivityLog::create([
            'id_user' => $jane->id_user,
            'tipe_aktivitas' => 'update',
            'deskripsi' => 'Mengubah COA',
            'created_at' => '2026-09-23 00:00:00',
        ]);
        ActivityLog::create([
            'id_user' => $john->id_user,
            'tipe_aktivitas' => 'delete',
            'deskripsi' => 'Menghapus transaksi',
            'created_at' => '2026-09-21 12:00:00',
        ]);

        $this->actingAs($jane)->get('/log-activity?start_date=2026-09-20&end_date=2026-09-23&search=Jane')
            ->assertOk()
            ->assertSee('Menambahkan transaksi')
            ->assertSee('Mengubah COA')
            ->assertDontSee('Menghapus transaksi')
            ->assertSee('value="2026-09-20"', false)
            ->assertSee('value="2026-09-23"', false)
            ->assertSee('value="Jane"', false);
    }

    public function test_end_date_cannot_precede_start_date(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $this->actingAs($user)->get('/log-activity?start_date=2026-09-23&end_date=2026-09-20')
            ->assertRedirect()
            ->assertSessionHasErrors('end_date');
    }
}
