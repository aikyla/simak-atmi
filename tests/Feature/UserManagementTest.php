<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    private User $admin;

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
            $table->rememberToken();
            $table->string('peran');
            $table->timestamps();
        });
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id('id_log');
            $table->unsignedBigInteger('id_user')->nullable();
            $table->enum('tipe_aktivitas', ['create', 'update', 'delete']);
            $table->text('deskripsi');
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });

        $this->admin = $this->createUser('Admin Utama', 'admin', 'Admin');
        $this->actingAs($this->admin);
    }

    public function test_admin_can_search_users_and_non_admins_are_forbidden(): void
    {
        $financeUser = $this->createUser('Finance Satu', 'finance', 'Staff Finance');
        $this->createUser('Bagian Satu', 'bagian', 'Kepala Bagian');

        $this->get(route('users.index', ['search' => 'Finance']))
            ->assertOk()
            ->assertSee('Finance Satu')
            ->assertDontSee('Bagian Satu');

        $this->actingAs($financeUser)
            ->get(route('users.index'))
            ->assertForbidden();
    }

    public function test_non_admin_roles_cannot_mutate_protected_modules(): void
    {
        $staf = $this->createUser('Staf Finance', 'staf', 'Staf');
        $supervisor = $this->createUser('Supervisor', 'supervisor', 'Supervisor');

        $this->actingAs($staf)
            ->delete(route('coa.destroy', 1))
            ->assertForbidden();

        $this->get(route('users.index'))
            ->assertForbidden();

        $this->actingAs($supervisor)
            ->post(route('coa.store'))
            ->assertForbidden();

        $this->post(route('anggaran.store'))
            ->assertForbidden();

        $this->post(route('transaksi.store'))
            ->assertForbidden();

        $this->post(route('users.store'))
            ->assertForbidden();
    }

    public function test_profile_dropdown_displays_the_authenticated_users_name_and_role(): void
    {
        $this->get(route('users.index'))
            ->assertOk()
            ->assertSee('name=Admin%20Utama', false)
            ->assertSee('Avatar Admin Utama', false)
            ->assertSee('>Admin</span>', false)
            ->assertSee('data-workspace-mode="standalone"', false)
            ->assertDontSee('class="workspace-tabs"', false)
            ->assertSee('Kelola Pengguna')
            ->assertDontSee('Jane Doe');
    }

    public function test_admin_can_create_user_with_a_hashed_password(): void
    {
        $this->post(route('users.store'), [
            'nama' => 'Pengguna Baru',
            'username' => 'baru',
            'sandi' => 'password-rahasia',
            'peran' => 'Staff Finance',
        ])->assertRedirect(route('users.index'));

        $created = User::where('username', 'baru')->firstOrFail();
        $this->assertSame('Pengguna Baru', $created->nama);
        $this->assertSame('Staff Finance', $created->peran);
        $this->assertTrue(Hash::check('password-rahasia', $created->sandi));
        $this->assertDatabaseHas('activity_logs', [
            'id_user' => $this->admin->id_user,
            'tipe_aktivitas' => 'create',
            'deskripsi' => 'Menambahkan pengguna Pengguna Baru dengan peran Staff Finance.',
        ]);
    }

    public function test_login_with_remember_me_sets_a_persistent_login_token(): void
    {
        $user = $this->createUser('Pengguna Ingat', 'pengguna-ingat', 'Staf');

        $this->post(route('login.post'), [
            'username' => $user->username,
            'password' => 'password',
            'remember' => 'on',
        ])
            ->assertRedirect('/dashboard')
            ->assertCookie($this->app['auth']->guard()->getRecallerName());

        $this->assertNotEmpty($user->fresh()->remember_token);
    }

    public function test_admin_can_update_profile_and_leave_password_unchanged(): void
    {
        $user = $this->createUser('Finance Satu', 'finance', 'Staff Finance');
        $originalHash = $user->sandi;

        $this->put(route('users.update', $user), [
            'nama' => 'Finance Diperbarui',
            'username' => 'finance',
            'sandi' => '',
            'peran' => 'Kepala Bagian',
        ])->assertRedirect(route('users.index'));

        $user->refresh();
        $this->assertSame('Finance Diperbarui', $user->nama);
        $this->assertSame('Kepala Bagian', $user->peran);
        $this->assertSame($originalHash, $user->sandi);
        $this->assertDatabaseHas('activity_logs', [
            'id_user' => $this->admin->id_user,
            'tipe_aktivitas' => 'update',
            'deskripsi' => 'Memperbarui pengguna Finance Diperbarui: nama dari Finance Satu menjadi Finance Diperbarui dan peran dari Staff Finance menjadi Kepala Bagian.',
        ]);
    }

    public function test_username_must_be_unique_and_role_must_be_valid(): void
    {
        $existing = $this->createUser('Finance Satu', 'finance', 'Staff Finance');

        $this->post(route('users.store'), [
            'nama' => 'Pengguna Lain',
            'username' => $existing->username,
            'sandi' => 'password-rahasia',
            'peran' => 'Direktur',
        ])->assertSessionHasErrors(['username', 'peran']);
    }

    public function test_admin_cannot_delete_the_current_account_or_last_admin(): void
    {
        $this->delete(route('users.destroy', $this->admin))
            ->assertSessionHasErrors('user');
        $this->assertDatabaseHas('users', ['id_user' => $this->admin->id_user]);

        $otherAdmin = $this->createUser('Admin Kedua', 'admin-kedua', 'Admin');
        $this->delete(route('users.destroy', $otherAdmin))
            ->assertSessionHasErrors('user');
        $this->assertDatabaseHas('users', ['id_user' => $otherAdmin->id_user]);
    }

    public function test_last_admin_cannot_be_demoted(): void
    {
        $this->put(route('users.update', $this->admin), [
            'nama' => $this->admin->nama,
            'username' => $this->admin->username,
            'sandi' => '',
            'peran' => 'Staff Finance',
        ])->assertSessionHasErrors('peran');

        $this->assertSame('Admin', $this->admin->fresh()->peran);
    }

    public function test_admin_can_delete_another_user_when_an_admin_remains(): void
    {
        $user = $this->createUser('Finance Satu', 'finance', 'Staff Finance');

        $this->delete(route('users.destroy', $user))
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseMissing('users', ['id_user' => $user->id_user]);
        $this->assertDatabaseHas('activity_logs', [
            'id_user' => $this->admin->id_user,
            'tipe_aktivitas' => 'delete',
            'deskripsi' => 'Menghapus pengguna Finance Satu dengan peran Staff Finance.',
        ]);
    }

    private function createUser(string $name, string $username, string $role): User
    {
        return User::create([
            'nama' => $name,
            'username' => $username,
            'sandi' => Hash::make('password'),
            'peran' => $role,
        ]);
    }
}
