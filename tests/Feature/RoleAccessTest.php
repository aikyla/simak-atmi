<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    public function test_admin_has_full_management_permissions(): void
    {
        $admin = new User(['peran' => 'Admin']);

        foreach (['manage-users', 'manage-coa', 'delete-coa', 'create-anggaran', 'manage-anggaran', 'delete-anggaran', 'manage-transaksi', 'manage-bank-transactions'] as $ability) {
            $this->assertTrue(Gate::forUser($admin)->allows($ability));
        }
    }

    public function test_staf_can_manage_finance_modules_but_cannot_delete_or_manage_users(): void
    {
        $staf = new User(['peran' => 'Staf']);

        foreach (['manage-coa', 'create-anggaran', 'manage-transaksi'] as $ability) {
            $this->assertTrue(Gate::forUser($staf)->allows($ability));
        }

        foreach (['manage-users', 'manage-anggaran', 'delete-coa', 'delete-anggaran', 'manage-bank-transactions'] as $ability) {
            $this->assertFalse(Gate::forUser($staf)->allows($ability));
        }
    }

    public function test_supervisor_is_read_only_and_legacy_roles_remain_compatible(): void
    {
        $supervisor = new User(['peran' => 'Supervisor']);
        $legacyStaf = new User(['peran' => 'Staff Finance']);
        $legacySupervisor = new User(['peran' => 'Kepala Bagian']);

        foreach (['manage-users', 'manage-coa', 'delete-coa', 'create-anggaran', 'manage-anggaran', 'delete-anggaran', 'manage-transaksi', 'manage-bank-transactions'] as $ability) {
            $this->assertFalse(Gate::forUser($supervisor)->allows($ability));
        }
        $this->assertFalse(Gate::forUser($supervisor)->allows('access-input-pages'));

        $this->assertTrue(Gate::forUser($legacyStaf)->allows('manage-transaksi'));
        $this->assertTrue(Gate::forUser($legacyStaf)->allows('create-anggaran'));
        $this->assertFalse(Gate::forUser($legacyStaf)->allows('manage-anggaran'));
        $this->assertFalse(Gate::forUser($legacyStaf)->allows('delete-coa'));
        $this->assertFalse(Gate::forUser($legacySupervisor)->allows('manage-users'));
        $this->assertTrue(Gate::forUser($legacyStaf)->allows('access-input-pages'));
        $this->assertFalse(Gate::forUser($legacySupervisor)->allows('access-input-pages'));
    }

    public function test_input_pages_are_restricted_but_audit_routes_remain_readable(): void
    {
        foreach (['anggaran.index', 'transaksi.index'] as $routeName) {
            $route = Route::getRoutes()->getByName($routeName);

            $this->assertNotNull($route, "Route [{$routeName}] must exist.");
            $this->assertContains('can:access-input-pages', $route->gatherMiddleware());
        }

        foreach ([
            'buku-kas.index',
            'buku-kas.print',
            'buku-kas.export',
            'laporan.laba-rugi',
            'laporan.laba-rugi.export',
            'laporan.neraca',
            'laporan.neraca.export',
            'laporan.rab',
            'laporan.rab.export',
            'laporan.rab.detail',
        ] as $routeName) {
            $route = Route::getRoutes()->getByName($routeName);

            $this->assertNotNull($route, "Route [{$routeName}] must exist.");
            $this->assertNotContains('can:access-input-pages', $route->gatherMiddleware());
        }
    }

    public function test_mutating_routes_use_the_matching_permission_gate(): void
    {
        $routePermissions = [
            'users.index' => 'manage-users',
            'users.store' => 'manage-users',
            'users.update' => 'manage-users',
            'users.destroy' => 'manage-users',
            'coa.store' => 'manage-coa',
            'coa.update' => 'manage-coa',
            'coa.destroy' => 'delete-coa',
            'anggaran.store' => 'create-anggaran',
            'anggaran.storeDeskripsi' => 'create-anggaran',
            'anggaran.deskripsi.urutan' => 'manage-anggaran',
            'anggaran.deskripsi.update' => 'manage-anggaran',
            'anggaran.deskripsi.destroy' => 'delete-anggaran',
            'transaksi.store' => 'manage-transaksi',
            'transaksi.bulk' => 'manage-transaksi',
            'transaksi.import' => 'manage-transaksi',
        ];

        foreach ($routePermissions as $routeName => $permission) {
            $route = Route::getRoutes()->getByName($routeName);

            $this->assertNotNull($route, "Route [{$routeName}] must exist.");
            $this->assertContains("can:{$permission}", $route->gatherMiddleware(), "Route [{$routeName}] must require [{$permission}].");
        }

        foreach ([
            'buku-kas.transactions.update',
            'buku-kas.transactions.destroy',
        ] as $routeName) {
            $route = Route::getRoutes()->getByName($routeName);

            $this->assertNotNull($route, "Route [{$routeName}] must exist.");
            $this->assertContains('can:manage-bank-transactions', $route->gatherMiddleware());
        }
    }
}
