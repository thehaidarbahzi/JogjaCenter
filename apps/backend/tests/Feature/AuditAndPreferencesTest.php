<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Menu;
use App\Models\MenuContent;
use App\Models\Preference;
use App\Models\Role;
use App\Models\Superset;
use App\Models\User;
use Database\Seeders\PreferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuditAndPreferencesTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $roleName, string $email, string $username): User
    {
        $role = Role::firstOrCreate(['name' => $roleName]);
        $user = User::create([
            'fullname' => ucfirst($roleName) . ' Actor',
            'username' => $username,
            'email' => $email,
            'password' => Hash::make('Secret123!'),
        ]);
        $user->roles()->attach($role->id);

        return $user;
    }

    public function test_crud_operations_produce_deduplicated_logs_and_eager_load_actor_roles(): void
    {
        $superadmin = $this->createUserWithRole('superadmin', 'super@example.com', 'superlog1');
        $admin = $this->createUserWithRole('admin', 'admin@example.com', 'adminlog1');

        Activity::query()->delete();

        Sanctum::actingAs($admin);
        $this->postJson('/api/app/dashboard/menu', [
            'name' => 'Pendidikan',
            'description' => 'Data pendidikan',
            'visibility' => 'public',
        ])->assertStatus(200);

        $menu = Menu::where('name', 'Pendidikan')->firstOrFail();

        $this->postJson('/api/app/dashboard/content', [
            'name' => 'Dashboard Sekolah',
            'description' => 'Sebaran sekolah',
            'superset_id' => '44444444-4444-4444-8444-444444444444',
            'menu_id' => $menu->id,
            'visibility' => 'public',
        ])->assertStatus(200);

        // Exactly 1 log per mutation (no duplicate model + controller logs)
        $this->assertEquals(1, Activity::where('log_name', 'kategori')->count());
        $this->assertEquals(0, Activity::where('log_name', 'menus')->count());
        $this->assertEquals(1, Activity::where('log_name', 'dashboard')->count());
        $this->assertEquals(0, Activity::where('log_name', 'menu_contents')->count());

        // Superset add logs once under superset with event + performedOn
        Sanctum::actingAs($superadmin);
        $this->postJson('/api/app/setting/superset', [
            'host' => 'https://bi.test.go.id',
            'username' => 'svc',
            'password' => 'secret123',
        ])->assertStatus(200);
        $this->assertEquals(1, Activity::where('log_name', 'superset')->count());
        $this->assertEquals(0, Activity::where('log_name', 'supersets')->count());

        // AssignRole logs under 'hak akses'
        $userRole = Role::firstOrCreate(['name' => 'user']);
        $this->postJson('/api/app/user/role/assign', [
            'user_id' => $admin->id,
            'role_id' => $userRole->id,
        ])->assertStatus(200);
        $this->assertEquals(1, Activity::where('log_name', 'hak akses')->where('event', 'role_assigned')->count());

        // Filtering + causer.roles eager loading
        $logsRes = $this->getJson('/api/app/dashboard/logs?role=admin&log_name=dashboard&search=Pendidikan');
        $logsRes->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.causer.roles.0.name', 'admin');

        $today = now()->format('Y-m-d');
        $this->getJson("/api/app/dashboard/logs?from={$today}&to={$today}&per_page=2")
            ->assertStatus(200)
            ->assertJsonPath('meta.per_page', 2);
    }

    public function test_preference_seeder_colors_banner_keys_and_role_permissions_guard(): void
    {
        $this->seed(PreferenceSeeder::class);

        $this->assertEquals('#0f2260', Preference::where('key', 'warna_primary')->value('value'));
        $this->assertEquals('#2952cc', Preference::where('key', 'warna_secondary')->value('value'));
        $this->assertEquals('1', Preference::where('key', 'banner_isEnabled')->value('value'));
        $this->assertEquals('/dashboard', Preference::where('key', 'banner_ctaLink')->value('value'));
        $this->assertNotNull(Preference::where('key', 'identitas_institutionName')->value('value'));

        // Non-superadmin PUT role_permissions must NOT create a placeholder row before 403
        $admin = $this->createUserWithRole('admin', 'adminpref@example.com', 'adminpref1');
        Sanctum::actingAs($admin);

        $this->putJson('/api/app/setting/preference', [
            'key' => 'role_permissions',
            'value' => json_encode(['rolePermissions' => []]),
        ])->assertStatus(403);

        $this->assertNull(Preference::where('key', 'role_permissions')->first());
    }
}
