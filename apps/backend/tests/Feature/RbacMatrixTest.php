<?php

namespace Tests\Feature;

use App\Models\Preference;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RbacMatrixTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $roleName, string $email, string $username): User
    {
        $role = Role::firstOrCreate(['name' => $roleName]);
        $user = User::create([
            'fullname' => ucfirst($roleName) . ' User',
            'username' => $username,
            'email' => $email,
            'password' => Hash::make('Secret123!'),
        ]);
        $user->roles()->attach($role->id);

        return $user;
    }

    private function saveMatrix(array $rolePermissions, array $userPermissions = []): void
    {
        Preference::updateOrCreate(
            ['key' => 'role_permissions'],
            [
                'value' => json_encode([
                    'rolePermissions' => $rolePermissions,
                    'userPermissions' => $userPermissions,
                    'updatedAt' => now()->toIso8601String(),
                ]),
            ]
        );
    }

    public function test_role_permissions_preference_is_hidden_and_protected_from_non_superadmin(): void
    {
        $superadmin = $this->createUserWithRole('superadmin', 'super@example.com', 'superadmin');
        $admin = $this->createUserWithRole('admin', 'admin@example.com', 'adminuser');

        Preference::create(['key' => 'site_title', 'value' => 'Jogja Center']);
        $this->saveMatrix([]);

        // Public list hides role_permissions
        $publicList = $this->getJson('/api/app/setting/preference');
        $publicList->assertStatus(200);
        $this->assertFalse(collect($publicList->json('data'))->contains('key', 'role_permissions'));
        $this->assertTrue(collect($publicList->json('data'))->contains('key', 'site_title'));

        // Direct show forbidden for public & admin
        $this->getJson('/api/app/setting/preference/role_permissions')->assertStatus(403);

        Sanctum::actingAs($admin);
        $adminList = $this->getJson('/api/app/setting/preference');
        $adminList->assertStatus(200);
        $this->assertFalse(collect($adminList->json('data'))->contains('key', 'role_permissions'));

        $this->postJson('/api/app/setting/preference', [
            'key' => 'role_permissions',
            'value' => json_encode(['rolePermissions' => []]),
        ])->assertStatus(403);

        // Superadmin can read and update role_permissions
        Sanctum::actingAs($superadmin);
        $this->getJson('/api/app/setting/preference/role_permissions')
            ->assertStatus(200)
            ->assertJsonFragment(['key' => 'role_permissions']);

        $this->postJson('/api/app/setting/preference', [
            'key' => 'role_permissions',
            'value' => json_encode(['rolePermissions' => [], 'userPermissions' => []]),
        ])->assertStatus(200);
    }

    public function test_superset_test_connection_respects_superset_lihat_permission(): void
    {
        $admin = $this->createUserWithRole('admin', 'admin@example.com', 'adminuser');

        $this->saveMatrix([
            'admin' => [
                ['key' => 'superset', 'lihat' => false, 'buat' => true, 'ubah' => true, 'hapus' => true],
            ],
        ]);

        Sanctum::actingAs($admin);
        $this->postJson('/api/app/setting/superset/test-connection', [])
            ->assertStatus(403);

        $this->saveMatrix([
            'admin' => [
                ['key' => 'superset', 'lihat' => true, 'buat' => false, 'ubah' => false, 'hapus' => false],
            ],
        ]);

        // Passes RequireRole (superset.lihat) and reaches controller validation (422)
        $this->postJson('/api/app/setting/superset/test-connection', [])
            ->assertStatus(422);
    }

    public function test_role_and_user_overrides_enforce_dynamic_matrix(): void
    {
        $admin = $this->createUserWithRole('admin', 'admin@example.com', 'adminuser');
        $regularUser = $this->createUserWithRole('user', 'user@example.com', 'regularuser');

        // Default user has no access to admin/user management endpoints
        Sanctum::actingAs($regularUser);
        $this->getJson('/api/app/user')->assertStatus(403);
        $this->getJson('/api/app/dashboard/logs')->assertStatus(403);
        $this->postJson('/api/app/dashboard/menu', [])->assertStatus(403);

        // Role override denies admin dashboard.buat & kategori.buat; User override grants user.lihat, dashboard.buat & kategori.buat
        $this->saveMatrix(
            [
                'admin' => [
                    ['key' => 'dashboard', 'lihat' => true, 'buat' => false, 'ubah' => true, 'hapus' => true],
                    ['key' => 'kategori', 'lihat' => true, 'buat' => false, 'ubah' => true, 'hapus' => true],
                ],
            ],
            [
                (string) $regularUser->id => [
                    ['key' => 'user', 'lihat' => true, 'buat' => false, 'ubah' => false, 'hapus' => false],
                    ['key' => 'dashboard', 'lihat' => true, 'buat' => true, 'ubah' => false, 'hapus' => false],
                    ['key' => 'kategori', 'lihat' => true, 'buat' => true, 'ubah' => false, 'hapus' => false],
                ],
            ]
        );

        Sanctum::actingAs($admin);
        $this->postJson('/api/app/dashboard/menu', [])->assertStatus(403);
        $this->postJson('/api/app/dashboard/content', [])->assertStatus(403);

        Sanctum::actingAs($regularUser);
        $this->getJson('/api/app/user')->assertStatus(200);
        // Passes RequireRole (kategori.buat & dashboard.buat) and hits controller validation (422)
        $this->postJson('/api/app/dashboard/menu', [])->assertStatus(422);
        $this->postJson('/api/app/dashboard/content', [])->assertStatus(422);
        // Delete still denied for user module
        $this->deleteJson('/api/app/user/' . $admin->id)->assertStatus(403);
    }

    public function test_auth_login_and_me_return_effective_permissions(): void
    {
        $admin = $this->createUserWithRole('admin', 'admin@example.com', 'adminuser');
        $regularUser = $this->createUserWithRole('user', 'user@example.com', 'regularuser');

        $this->saveMatrix(
            [
                'admin' => [
                    ['key' => 'user', 'lihat' => true, 'buat' => true, 'ubah' => true, 'hapus' => false],
                ],
            ],
            [
                (string) $regularUser->id => [
                    ['key' => 'log', 'lihat' => true, 'buat' => false, 'ubah' => false, 'hapus' => false],
                ],
            ]
        );

        $loginRes = $this->postJson('/api/auth/login', [
            'email' => 'admin@example.com',
            'password' => 'Secret123!',
        ]);
        $loginRes->assertStatus(200)
            ->assertJsonPath('user.permissions.user.hapus', false)
            ->assertJsonPath('user.permissions.dashboard.lihat', true);

        Sanctum::actingAs($regularUser);
        $this->getJson('/api/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('user.permissions.log.lihat', true)
            ->assertJsonPath('user.permissions.preferensi.ubah', false);
    }

    public function test_default_permissions_deny_admin_preferences_and_user_admin_dashboards(): void
    {
        $admin = $this->createUserWithRole('admin', 'admin-def@example.com', 'admindefault');
        $regularUser = $this->createUserWithRole('user', 'user-def@example.com', 'userdefault');

        Sanctum::actingAs($admin);
        $this->getJson('/api/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('user.permissions.preferensi.lihat', false);
        $this->postJson('/api/app/setting/preference', [
            'key' => 'site_name',
            'value' => 'Blocked',
        ])->assertStatus(403);

        Sanctum::actingAs($regularUser);
        $this->getJson('/api/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('user.permissions.katalog.lihat', true)
            ->assertJsonPath('user.permissions.dashboard.lihat', false);
        $this->postJson('/api/app/dashboard/content', [])->assertStatus(403);
        $this->postJson('/api/app/setting/superset/test-connection', [])->assertStatus(403);
    }
}
