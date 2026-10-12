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

        foreach (['manage-users', 'manage-coa', 'delete-coa', 'manage-anggaran', 'delete-anggaran', 'manage-transaksi'] as $ability) {
            $this->assertTrue(Gate::forUser($admin)->allows($ability));
        }
    }

    public function test_staf_can_manage_finance_modules_but_cannot_delete_or_manage_users(): void
    {
        $staf = new User(['peran' => 'Staf']);

        foreach (['manage-coa', 'manage-anggaran', 'manage-transaksi'] as $ability) {
            $this->assertTrue(Gate::forUser($staf)->allows($ability));
        }

        foreach (['manage-users', 'delete-coa', 'delete-anggaran'] as $ability) {
            $this->assertFalse(Gate::forUser($staf)->allows($ability));
        }
    }

    public function test_supervisor_is_read_only_and_legacy_roles_remain_compatible(): void
    {
        $supervisor = new User(['peran' => 'Supervisor']);
        $legacyStaf = new User(['peran' => 'Staff Finance']);
        $legacySupervisor = new User(['peran' => 'Kepala Bagian']);

        foreach (['manage-users', 'manage-coa', 'delete-coa', 'manage-anggaran', 'delete-anggaran', 'manage-transaksi'] as $ability) {
            $this->assertFalse(Gate::forUser($supervisor)->allows($ability));
        }

        $this->assertTrue(Gate::forUser($legacyStaf)->allows('manage-transaksi'));
        $this->assertFalse(Gate::forUser($legacyStaf)->allows('delete-coa'));
        $this->assertFalse(Gate::forUser($legacySupervisor)->allows('manage-users'));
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
            'anggaran.store' => 'manage-anggaran',
            'anggaran.storeDeskripsi' => 'manage-anggaran',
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
    }
}
