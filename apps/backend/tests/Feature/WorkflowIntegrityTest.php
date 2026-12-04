<?php

namespace Tests\Feature;

use App\Http\Middleware\RequireRole;
use App\Models\Invitation;
use App\Models\Menu;
use App\Models\MenuContent;
use App\Models\Preference;
use App\Models\Role;
use App\Models\Superset;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WorkflowIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRoles(array $roleNames, string $email, string $username): User
    {
        $user = User::create([
            'fullname' => ucfirst($username),
            'username' => $username,
            'email' => $email,
            'password' => Hash::make('Secret123!'),
        ]);

        foreach ($roleNames as $roleName) {
            $role = Role::firstOrCreate(['name' => $roleName]);
            $user->roles()->attach($role->id);
        }

        return $user;
    }

    public function test_multi_role_aggregation_and_preferensi_ubah_upsert(): void
    {
        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $userRole = Role::firstOrCreate(['name' => 'user']);

        // User holds both 'user' and 'admin' roles -> gets union across both roles
        $multiUser = $this->createUserWithRoles(['user', 'admin'], 'multi@example.com', 'multiuser');

        Preference::create([
            'key' => 'role_permissions',
            'value' => json_encode([
                'rolePermissions' => [
                    'user' => [
                        ['key' => 'superset', 'lihat' => false, 'buat' => false, 'ubah' => false, 'hapus' => false],
                    ],
                    'admin' => [
                        ['key' => 'superset', 'lihat' => true, 'buat' => false, 'ubah' => false, 'hapus' => false],
                        ['key' => 'preferensi', 'lihat' => true, 'buat' => false, 'ubah' => true, 'hapus' => false],
                    ],
                ],
                'userPermissions' => [],
            ]),
        ]);

        $effective = RequireRole::getEffectivePermissions($multiUser->fresh('roles'));
        $this->assertTrue($effective['superset']['lihat']);
        $this->assertFalse($effective['superset']['buat']);

        Sanctum::actingAs($multiUser);
        // Admin with preferensi.ubah = true and preferensi.buat = false can upsert via POST
        $this->postJson('/api/app/setting/preference', [
            'key' => 'site_tagline',
            'value' => 'Jogja Terpadu',
        ])->assertStatus(200);

        // Admin with preferensi.hapus = false cannot delete preferences
        $this->deleteJson('/api/app/setting/preference', [
            'key' => 'site_tagline',
        ])->assertStatus(403);
    }

    public function test_user_index_includes_pending_and_expired_invitations_and_enforces_validation(): void
    {
        $superadmin = $this->createUserWithRoles(['superadmin'], 'super@example.com', 'superadmin1');
        $adminRole = Role::firstOrCreate(['name' => 'admin']);

        $deletedUser = $this->createUserWithRoles(['user'], 'deleted@example.com', 'deleteduser1');
        $deletedUser->delete();

        $activeTarget = $this->createUserWithRoles(['user'], 'active@example.com', 'activeuser1');

        $pendingInvite = Invitation::create([
            'id' => str()->random(64),
            'email' => 'pending@example.com',
            'invited_by' => $superadmin->id,
            'role_id' => $adminRole->id,
            'expire_at' => CarbonImmutable::now()->addDay(),
        ]);

        $expiredInvite = Invitation::create([
            'id' => str()->random(64),
            'email' => 'expired@example.com',
            'invited_by' => $superadmin->id,
            'role_id' => $adminRole->id,
            'expire_at' => CarbonImmutable::now()->subDay(),
        ]);

        Sanctum::actingAs($superadmin);

        $list = $this->getJson('/api/app/user')->assertStatus(200)->json();
        $pendingRow = collect($list)->firstWhere('email', 'pending@example.com');
        $expiredRow = collect($list)->firstWhere('email', 'expired@example.com');

        $this->assertNotNull($pendingRow);
        $this->assertEquals('Belum Aktif', $pendingRow['status_invite']);
        $this->assertEquals('admin', $pendingRow['roles'][0]['name']);

        $this->assertNotNull($expiredRow);
        $this->assertEquals('Expired', $expiredRow['status_invite']);

        // Resending invitation replaces previous unaccepted invite for that email
        $this->postJson('/api/app/user/invite', [
            'email' => 'expired@example.com',
            'role' => 'admin',
        ])->assertStatus(200);
        $this->assertEquals(1, Invitation::where('email', 'expired@example.com')->whereNull('accepted_at')->count());

        // Cancelling invitation works
        $this->deleteJson("/api/app/user/invitation/{$pendingInvite->id}")->assertStatus(200);

        // Updating active user to soft-deleted user's email succeeds cleanly
        $this->putJson("/api/app/user/{$activeTarget->id}", [
            'email' => 'deleted@example.com',
        ])->assertStatus(200);

        // Updating username shorter than 5 chars fails validation cleanly
        $this->putJson("/api/app/user/{$activeTarget->id}", [
            'username' => 'abcd',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['username']);

        // Inviting a new account with a previously deleted email succeeds cleanly
        $this->postJson('/api/app/user/invite', [
            'email' => 'deleted@example.com',
            'role' => 'user',
        ])->assertStatus(409); // currently active on $activeTarget
        $activeTarget->delete();
        $this->postJson('/api/app/user/invite', [
            'email' => 'deleted@example.com',
            'role' => 'user',
        ])->assertStatus(200);
    }

    public function test_category_and_dashboard_update_delete_and_superset_checks(): void
    {
        $superadmin = $this->createUserWithRoles(['superadmin'], 'boss@example.com', 'bossadmin1');
        Sanctum::actingAs($superadmin);

        $menu = Menu::create([
            'name' => 'Ekonomi',
            'description' => 'Initial description',
            'visibility' => 'public',
        ]);

        $customUuid = 'c0a80101-1234-4123-8123-1234567890ab';
        $dash = MenuContent::create([
            'name' => 'Dashboard Ekonomi',
            'description' => 'Initial dash description',
            'superset_id' => $customUuid,
            'menu_id' => $menu->id,
            'visibility' => 'public',
        ]);

        // Clearing description to empty string persists ''
        $this->putJson('/api/app/dashboard/menu', [
            'id' => $menu->id,
            'description' => '',
        ])->assertStatus(200);
        $this->assertEquals('', $menu->fresh()->description);

        $this->putJson('/api/app/dashboard/content', [
            'id' => $dash->id,
            'description' => '',
        ])->assertStatus(200);
        $this->assertEquals('', $dash->fresh()->description);

        // Deleting non-empty category returns 422 instead of 500 FK crash
        $this->deleteJson('/api/app/dashboard/menu', ['id' => $menu->id])
            ->assertStatus(422);

        // superset_id > 36 chars fails validation (422) instead of DB truncation crash
        $this->postJson('/api/app/dashboard/content', [
            'name' => 'Too Long SID',
            'superset_id' => str_repeat('a', 37),
            'menu_id' => $menu->id,
            'visibility' => 'public',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['superset_id']);

        // Superset host uniqueness
        Superset::create([
            'host' => 'https://superset1.example.com',
            'username' => 'svc',
            'password' => 'secret123',
        ]);
        $this->postJson('/api/app/setting/superset', [
            'host' => 'https://superset1.example.com',
            'username' => 'svc2',
            'password' => 'secret456',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['host']);

        // testConnection fails when Preset workspace host returns 404 (not blindly succeeding on manage.app.preset.io)
        Http::fake([
            'https://missing.preset.io' => Http::response('Not Found', 404),
            'https://manage.app.preset.io/api/v1/auth/' => Http::response(['payload' => ['access_token' => 'ok']], 200),
            'https://manage.app.preset.io/api/v1/teams/*/workspaces/*/guest-token/' => Http::response([
                'payload' => ['token' => 'tok_exact_uuid'],
            ], 200),
        ]);

        $this->postJson('/api/app/setting/superset/test-connection', [
            'host' => 'https://missing.preset.io',
        ])->assertStatus(400);

        // guestToken keeps c0a80101-* UUID as stored without rewriting
        $this->postJson('/api/app/dashboard/guest-token', [
            'menu_content_id' => $dash->id,
        ])->assertStatus(200)
            ->assertJsonPath('dashboard_id', $customUuid);
    }

    public function test_dashboard_uses_linked_superset_connection_over_env_default(): void
    {
        $superadmin = $this->createUserWithRoles(['superadmin'], 'boss2@example.com', 'bossadmin2');
        Sanctum::actingAs($superadmin);

        $menu = Menu::create([
            'name' => 'Ekonomi',
            'description' => 'Ekonomi DIY',
            'visibility' => 'public',
        ]);

        $linked = Superset::create([
            'host' => 'https://linked-db.example.test',
            'username' => 'linked_admin',
            'password' => 'linked_secret',
        ]);

        config([
            'services.superset.domain' => 'https://env-default.example.test',
            'services.superset.username' => 'env_admin',
            'services.superset.password' => 'env_secret',
            'services.superset.provider' => 'db',
        ]);

        $uuid = '11111111-2222-4333-8444-555555555555';

        $this->postJson('/api/app/dashboard/content', [
            'name' => 'Dashboard Linked',
            'description' => 'Linked connection',
            'superset_id' => $uuid,
            'superset_connection_id' => $linked->id,
            'menu_id' => $menu->id,
            'visibility' => 'public',
        ])->assertStatus(200);

        $dash = MenuContent::where('superset_id', $uuid)->firstOrFail();
        $this->assertSame($linked->id, $dash->superset_connection_id);

        $this->getJson("/api/app/dashboard/content/{$dash->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.superset_connection_id', $linked->id)
            ->assertJsonPath('data.superset_connection.host', 'https://linked-db.example.test');

        $this->getJson('/api/app/setting/superset')
            ->assertStatus(200)
            ->assertJsonPath('data.0.id', $linked->id)
            ->assertJsonPath('data.0.dashboards_count', 1);

        Http::fake([
            'https://linked-db.example.test/api/v1/security/login' => Http::response(['access_token' => 'linked_jwt'], 200),
            'https://linked-db.example.test/api/v1/security/csrf_token/' => Http::response(['result' => 'csrf_linked'], 200),
            'https://linked-db.example.test/api/v1/security/guest_token/' => Http::response(['token' => 'guest_tok_linked'], 200),
            'https://env-default.example.test/api/v1/security/login' => Http::response(['access_token' => 'env_jwt'], 200),
            'https://env-default.example.test/api/v1/security/csrf_token/' => Http::response(['result' => 'csrf_env'], 200),
            'https://env-default.example.test/api/v1/security/guest_token/' => Http::response(['token' => 'guest_tok_env'], 200),
        ]);

        $this->postJson('/api/app/dashboard/guest-token', [
            'menu_content_id' => $dash->id,
        ])->assertStatus(200)
            ->assertJsonPath('token', 'guest_tok_linked')
            ->assertJsonPath('superset_domain', 'https://linked-db.example.test')
            ->assertJsonPath('dashboard_id', $uuid);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://linked-db.example.test/api/v1/security/guest_token/'
                && $request->hasHeader('X-CSRFToken', 'csrf_linked')
                && $request->hasHeader('Referer', 'https://linked-db.example.test/');
        });

        // Clearing superset_connection_id falls back to configured .env default
        $this->putJson('/api/app/dashboard/content', [
            'id' => (string) $dash->id,
            'superset_connection_id' => null,
        ])->assertStatus(200);

        $this->postJson('/api/app/dashboard/guest-token', [
            'menu_content_id' => $dash->id,
        ])->assertStatus(200)
            ->assertJsonPath('token', 'guest_tok_env')
            ->assertJsonPath('superset_domain', 'https://env-default.example.test');
    }
}
