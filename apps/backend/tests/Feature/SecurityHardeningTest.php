<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\Menu;
use App\Models\MenuContent;
use App\Models\Role;
use App\Models\Superset;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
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

    public function test_username_login_remember_flag_and_logout_revoke_token(): void
    {
        $user = $this->createUserWithRole('user', 'loginuser@example.com', 'loginuser123');

        $loginRes = $this->postJson('/api/auth/login', [
            'username' => 'loginuser123',
            'password' => 'Secret123!',
            'remember' => false,
        ]);

        $loginRes->assertStatus(200)
            ->assertJsonStructure(['token', 'user'])
            ->assertJsonPath('user.username', 'loginuser123');

        $token = $loginRes->json('token');
        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->withToken($token)->postJson('/api/auth/logout')->assertStatus(200);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_request_reset_does_not_expose_raw_otp_code(): void
    {
        $this->createUserWithRole('user', 'resetuser@example.com', 'resetuser1');

        $res = $this->postJson('/api/auth/request-reset', [
            'email' => 'resetuser@example.com',
        ]);

        $res->assertStatus(200)
            ->assertJsonStructure(['message', 'token'])
            ->assertJsonMissingPath('code');
    }

    public function test_validate_invitation_rejects_accepted_and_accept_enforces_unique_username(): void
    {
        $admin = $this->createUserWithRole('admin', 'admin@example.com', 'adminuser1');
        $userRole = Role::firstOrCreate(['name' => 'user']);
        $this->createUserWithRole('user', 'existing@example.com', 'takenusername');

        $acceptedInvite = Invitation::create([
            'id' => str()->random(64),
            'email' => 'accepted@example.com',
            'invited_by' => $admin->id,
            'role_id' => $userRole->id,
            'expire_at' => CarbonImmutable::now()->addDay(),
            'accepted_at' => CarbonImmutable::now(),
        ]);

        $this->postJson('/api/auth/register/validate', ['id' => $acceptedInvite->id])
            ->assertStatus(404);

        $activeInvite = Invitation::create([
            'id' => str()->random(64),
            'email' => 'fresh@example.com',
            'invited_by' => $admin->id,
            'role_id' => $userRole->id,
            'expire_at' => CarbonImmutable::now()->addDay(),
        ]);

        $this->postJson('/api/auth/register/validate', ['id' => $activeInvite->id])
            ->assertStatus(200)
            ->assertJsonPath('valid', true);

        $this->postJson('/api/auth/register', [
            'id' => $activeInvite->id,
            'fullname' => 'Fresh User',
            'username' => 'takenusername',
            'password' => 'StrongPass123!',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['username']);
    }

    public function test_catalog_visibility_and_guest_token_are_strictly_enforced(): void
    {
        $regularUser = $this->createUserWithRole('user', 'viewer@example.com', 'vieweruser');
        $admin = $this->createUserWithRole('admin', 'admin@example.com', 'adminuser2');

        $publicMenu = Menu::create(['name' => 'Public Sector', 'description' => '', 'visibility' => 'public']);
        $privateMenu = Menu::create(['name' => 'Private Sector', 'description' => '', 'visibility' => 'private']);
        $offMenu = Menu::create(['name' => 'Draft Sector', 'description' => '', 'visibility' => 'off']);

        $publicUuid = '11111111-1111-4111-8111-111111111111';
        $privateUuid = '22222222-2222-4222-8222-222222222222';
        $offUuid = '33333333-3333-4333-8333-333333333333';

        $publicDash = MenuContent::create([
            'name' => 'Public Dash',
            'description' => '',
            'superset_id' => $publicUuid,
            'menu_id' => $publicMenu->id,
            'visibility' => 'public',
        ]);
        $privateDash = MenuContent::create([
            'name' => 'Private Dash',
            'description' => '',
            'superset_id' => $privateUuid,
            'menu_id' => $privateMenu->id,
            'visibility' => 'private',
        ]);
        $offDash = MenuContent::create([
            'name' => 'Draft Dash',
            'description' => '',
            'superset_id' => $offUuid,
            'menu_id' => $publicMenu->id,
            'visibility' => 'off',
        ]);

        // Guest checks
        $this->getJson("/api/app/dashboard/menu/{$publicMenu->id}")->assertStatus(200);
        $this->getJson("/api/app/dashboard/menu/{$privateMenu->id}")->assertStatus(401);
        $this->getJson("/api/app/dashboard/menu/{$offMenu->id}")->assertStatus(403);

        $this->getJson("/api/app/dashboard/content/{$publicDash->id}")->assertStatus(200);
        $this->getJson("/api/app/dashboard/content/{$privateDash->id}")->assertStatus(401);
        $this->getJson("/api/app/dashboard/content/{$offDash->id}")->assertStatus(403);

        $this->postJson('/api/app/dashboard/guest-token', ['dashboard_id' => $privateUuid])->assertStatus(401);
        $this->postJson('/api/app/dashboard/guest-token', ['dashboard_id' => $offUuid])->assertStatus(403);
        $this->postJson('/api/app/dashboard/guest-token', ['dashboard_id' => '99999999-9999-4999-8999-999999999999'])->assertStatus(401);

        Http::fake([
            'https://manage.app.preset.io/api/v1/auth/' => Http::response([
                'payload' => ['access_token' => 'preset_jwt'],
            ], 200),
            'https://manage.app.preset.io/api/v1/teams/*/workspaces/*/guest-token/' => Http::response([
                'payload' => ['token' => 'public_guest_token'],
            ], 200),
        ]);

        // Public dashboard guest token succeeds and ignores spoofed dashboard_id when menu_content_id is passed
        $this->postJson('/api/app/dashboard/guest-token', [
            'menu_content_id' => $publicDash->id,
            'dashboard_id' => $privateUuid,
        ])->assertStatus(200)
            ->assertJsonPath('token', 'public_guest_token')
            ->assertJsonPath('dashboard_id', $publicUuid);

        // Regular User sees public & private, NOT 'off'
        Sanctum::actingAs($regularUser);
        $this->getJson("/api/app/dashboard/menu/{$privateMenu->id}")->assertStatus(200);
        $this->getJson("/api/app/dashboard/menu/{$offMenu->id}")->assertStatus(403);
        $this->getJson("/api/app/dashboard/content/{$privateDash->id}")->assertStatus(200);
        $this->getJson("/api/app/dashboard/content/{$offDash->id}")->assertStatus(403);
        $this->postJson('/api/app/dashboard/guest-token', ['dashboard_id' => $offUuid])->assertStatus(403);

        $userMenus = $this->getJson('/api/app/dashboard/menu')->assertStatus(200)->json('data');
        $this->assertFalse(collect($userMenus)->contains('id', $offMenu->id));

        // Admin sees 'off' items
        Sanctum::actingAs($admin);
        $this->getJson("/api/app/dashboard/menu/{$offMenu->id}")->assertStatus(200);
        $this->getJson("/api/app/dashboard/content/{$offDash->id}")->assertStatus(200);
    }

    public function test_superset_password_is_hidden_in_api_responses(): void
    {
        $superadmin = $this->createUserWithRole('superadmin', 'super@example.com', 'super1');
        $superset = Superset::create([
            'host' => 'https://bi.example.go.id',
            'username' => 'svc_account',
            'password' => 'TopSecretSupersetPass!',
        ]);

        Sanctum::actingAs($superadmin);

        $this->getJson('/api/app/setting/superset')
            ->assertStatus(200)
            ->assertJsonMissing(['password' => 'TopSecretSupersetPass!']);

        $this->getJson("/api/app/setting/superset/{$superset->id}")
            ->assertStatus(200)
            ->assertJsonMissingPath('data.password');
    }

    public function test_admin_cannot_escalate_or_modify_superadmin_and_delete_revokes_tokens(): void
    {
        $superadminRole = Role::firstOrCreate(['name' => 'superadmin']);
        $superadmin = $this->createUserWithRole('superadmin', 'boss@example.com', 'bossuser');
        $admin = $this->createUserWithRole('admin', 'admin@example.com', 'adminuser3');
        $targetUser = $this->createUserWithRole('user', 'target@example.com', 'targetuser');
        $targetUser->createToken('api');

        Sanctum::actingAs($admin);

        // Cannot invite as superadmin
        $this->postJson('/api/app/user/invite', [
            'email' => 'escalate@example.com',
            'role' => $superadminRole->id,
        ])->assertStatus(403);

        // Cannot promote regular user to superadmin
        $this->putJson("/api/app/user/{$targetUser->id}", [
            'role_id' => $superadminRole->id,
        ])->assertStatus(403);

        // Cannot edit or delete existing superadmin
        $this->putJson("/api/app/user/{$superadmin->id}", [
            'fullname' => 'Hacked Boss',
        ])->assertStatus(403);

        $this->deleteJson("/api/app/user/{$superadmin->id}")
            ->assertStatus(403);

        // Deleting a regular user revokes their Sanctum tokens
        $this->deleteJson("/api/app/user/{$targetUser->id}")
            ->assertStatus(200);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_authenticated_users_cannot_delete_their_own_account(): void
    {
        $superadmin = $this->createUserWithRole('superadmin', 'selfboss@example.com', 'selfboss');
        $admin = $this->createUserWithRole('admin', 'selfadmin@example.com', 'selfadmin');

        Sanctum::actingAs($superadmin);
        $this->deleteJson("/api/app/user/{$superadmin->id}")
            ->assertStatus(403)
            ->assertJsonFragment(['message' => 'Forbidden: Anda tidak dapat menghapus akun Anda sendiri.']);
        $this->assertDatabaseHas('users', ['id' => $superadmin->id, 'deleted_at' => null]);

        Sanctum::actingAs($admin);
        $this->deleteJson("/api/app/user/{$admin->id}")
            ->assertStatus(403)
            ->assertJsonFragment(['message' => 'Forbidden: Anda tidak dapat menghapus akun Anda sendiri.']);
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'deleted_at' => null]);
    }
}
