<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserInviteTest extends TestCase
{
    use RefreshDatabase;

    protected function getSuperadmin(): User
    {
        $user = User::firstOrCreate(
            ['email' => 'superadmin_invite_test@example.com'],
            [
                'fullname' => 'Super Admin Tester',
                'username' => 'superadmintester',
                'password' => bcrypt('Password123!'),
            ]
        );

        $superadminRole = Role::firstOrCreate(['name' => 'superadmin']);
        $user->roles()->syncWithoutDetaching([$superadminRole->id]);

        return $user;
    }

    public function test_superadmin_can_invite_user_and_invited_user_can_activate(): void
    {
        $superadmin = $this->getSuperadmin();
        $adminRole = Role::firstOrCreate(['name' => 'admin']);

        // 1. Send Invitation
        $inviteEmail = 'newinvitee@jogjaprov.go.id';
        $inviteRes = $this->actingAs($superadmin, 'sanctum')->postJson('/api/app/user/invite', [
            'email' => $inviteEmail,
            'role' => $adminRole->id,
        ]);

        $inviteRes->assertStatus(200)
            ->assertJsonStructure(['message', 'invitation_id', 'activation_url']);

        $invitationId = $inviteRes->json('invitation_id');
        $this->assertNotEmpty($invitationId);

        // Verify invitation in DB
        $invitation = Invitation::find($invitationId);
        $this->assertNotNull($invitation);
        $this->assertEquals($inviteEmail, $invitation->email);
        $this->assertEquals($adminRole->id, $invitation->role_id);
        $this->assertNull($invitation->accepted_at);

        // 2. Accept Invitation / Activate Account
        $acceptRes = $this->postJson('/api/auth/register', [
            'id' => $invitationId,
            'fullname' => 'Budi Pratama',
            'username' => 'budipratama',
            'password' => 'BudiPass123!',
        ]);

        $acceptRes->assertStatus(200)
            ->assertJsonPath('message', 'Invitation accepted. You can now login.');

        // Verify user created in DB
        $newUser = User::where('email', $inviteEmail)->first();
        $this->assertNotNull($newUser);
        $this->assertEquals('Budi Pratama', $newUser->fullname);
        $this->assertEquals('budipratama', $newUser->username);
        $this->assertTrue($newUser->roles->contains('name', 'admin'));

        // Verify invitation marked as accepted
        $invitation->refresh();
        $this->assertNotNull($invitation->accepted_at);

        // 3. Verify new user can log in
        $loginRes = $this->postJson('/api/auth/login', [
            'email' => $inviteEmail,
            'password' => 'BudiPass123!',
        ]);

        $loginRes->assertStatus(200)
            ->assertJsonStructure(['token', 'user']);
    }

    public function test_can_invite_and_activate_soft_deleted_user(): void
    {
        $superadmin = $this->getSuperadmin();
        $adminRole = Role::firstOrCreate(['name' => 'admin']);

        // Create and soft delete an existing user
        $email = 'softdeleted@jogjaprov.go.id';
        $user = User::create([
            'fullname' => 'Old User',
            'username' => 'olduser',
            'email' => $email,
            'password' => bcrypt('OldPass123!'),
        ]);
        $user->delete();
        $this->assertSoftDeleted('users', ['id' => $user->id]);

        // Superadmin invites this email
        $inviteRes = $this->actingAs($superadmin, 'sanctum')->postJson('/api/app/user/invite', [
            'email' => $email,
            'role' => $adminRole->id,
        ]);
        $inviteRes->assertStatus(200);

        $invitationId = $inviteRes->json('invitation_id');

        // User accepts invitation
        $acceptRes = $this->postJson('/api/auth/register', [
            'id' => $invitationId,
            'fullname' => 'Restored User',
            'username' => 'restoreduser',
            'password' => 'NewPassword123!',
        ]);

        $acceptRes->assertStatus(200);

        // User should no longer be soft-deleted and should have updated details
        $restored = User::where('email', $email)->first();
        $this->assertNotNull($restored);
        $this->assertNull($restored->deleted_at);
        $this->assertEquals('Restored User', $restored->fullname);
        $this->assertEquals('restoreduser', $restored->username);
    }

    public function test_cannot_invite_already_registered_user(): void
    {
        $superadmin = $this->getSuperadmin();

        $res = $this->actingAs($superadmin, 'sanctum')->postJson('/api/app/user/invite', [
            'email' => $superadmin->email,
            'role' => 3,
        ]);

        $res->assertStatus(409);
    }
}
