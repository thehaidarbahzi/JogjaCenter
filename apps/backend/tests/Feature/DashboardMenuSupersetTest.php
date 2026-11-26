<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\MenuContent;
use App\Models\Role;
use App\Models\Superset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DashboardMenuSupersetTest extends TestCase
{
    use RefreshDatabase;

    protected function getSuperadmin(): User
    {
        $user = User::firstOrCreate(
            ['email' => 'test_superadmin@example.com'],
            [
                'fullname' => 'Super Admin Test',
                'username' => 'testsuperadmin',
                'password' => bcrypt('Password123!'),
            ]
        );

        $superadminRole = Role::firstOrCreate(['name' => 'superadmin']);
        $user->roles()->syncWithoutDetaching([$superadminRole->id]);

        return $user;
    }

    public function test_public_can_fetch_menus_and_contents(): void
    {
        Menu::create([
            'name' => 'Public Category',
            'description' => 'Test Desc',
            'visibility' => 'public',
        ]);

        $responseMenu = $this->getJson('/api/app/dashboard/menu');
        $responseMenu->assertStatus(200)
            ->assertJsonStructure(['data']);

        $responseContent = $this->getJson('/api/app/dashboard/content');
        $responseContent->assertStatus(200)
            ->assertJsonStructure(['data']);
    }

    public function test_superadmin_can_manage_superset(): void
    {
        $user = $this->getSuperadmin();

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/app/setting/superset');
        $response->assertStatus(200)
            ->assertJsonStructure(['data']);
    }

    public function test_superadmin_can_test_superset_connection(): void
    {
        $user = $this->getSuperadmin();

        Http::fake([
            'https://test.preset.io' => Http::response('OK', 200),
            'https://manage.app.preset.io/api/v1/auth/' => Http::response([
                'payload' => ['access_token' => 'dummy_preset_jwt'],
            ], 200),
            'https://superset.example.com/api/v1/security/login' => Http::response([
                'access_token' => 'dummy_superset_token',
            ], 200),
        ]);

        $presetRes = $this->actingAs($user, 'sanctum')->postJson('/api/app/setting/superset/test-connection', [
            'host' => 'https://test.preset.io',
            'username' => 'testuser',
            'password' => 'secret',
        ]);
        $presetRes->assertStatus(200)
            ->assertJsonPath('message', 'Koneksi ke host Preset.io berhasil diverifikasi dan terhubung.');

        $supersetRes = $this->actingAs($user, 'sanctum')->postJson('/api/app/setting/superset/test-connection', [
            'host' => 'https://superset.example.com',
            'username' => 'admin',
            'password' => 'secret',
        ]);
        $supersetRes->assertStatus(200)
            ->assertJsonPath('message', 'Koneksi berhasil terhubung dengan host server Superset (Autentikasi valid).');
    }

    public function test_superadmin_can_add_view_and_delete_menu(): void
    {
        $user = $this->getSuperadmin();

        $addRes = $this->actingAs($user, 'sanctum')->postJson('/api/app/dashboard/menu', [
            'name' => 'Test Menu ' . uniqid(),
            'description' => 'Test Menu Description',
            'visibility' => 'public',
        ]);
        $addRes->assertStatus(200);

        $listRes = $this->actingAs($user, 'sanctum')->getJson('/api/app/dashboard/menu');
        $listRes->assertStatus(200);
        $menus = $listRes->json('data');
        $this->assertNotEmpty($menus);
        $createdMenu = end($menus);

        $singleRes = $this->actingAs($user, 'sanctum')->getJson('/api/app/dashboard/menu/' . $createdMenu['id']);
        $singleRes->assertStatus(200)
            ->assertJsonPath('data.name', $createdMenu['name']);

        $delRes = $this->actingAs($user, 'sanctum')->deleteJson('/api/app/dashboard/menu', [
            'id' => (string) $createdMenu['id'],
        ]);
        $delRes->assertStatus(200);
    }

    public function test_superadmin_can_add_view_and_delete_dashboard_content(): void
    {
        $user = $this->getSuperadmin();

        $menu = Menu::create([
            'name' => 'Category for Content',
            'description' => 'Test Desc',
            'visibility' => 'public',
        ]);

        $addRes = $this->actingAs($user, 'sanctum')->postJson('/api/app/dashboard/content', [
            'name' => 'Test Dashboard ' . uniqid(),
            'description' => 'Test Description',
            'superset_id' => 'uuid-' . uniqid(),
            'menu_id' => $menu->id,
            'visibility' => 'public',
        ]);
        $addRes->assertStatus(200);

        $listRes = $this->actingAs($user, 'sanctum')->getJson('/api/app/dashboard/content');
        $listRes->assertStatus(200);
        $contents = $listRes->json('data');
        $this->assertNotEmpty($contents);
        $createdContent = end($contents);

        $singleRes = $this->actingAs($user, 'sanctum')->getJson('/api/app/dashboard/content/' . $createdContent['id']);
        $singleRes->assertStatus(200)
            ->assertJsonPath('data.name', $createdContent['name']);

        $delRes = $this->actingAs($user, 'sanctum')->deleteJson('/api/app/dashboard/content', [
            'id' => (string) $createdContent['id'],
        ]);
        $delRes->assertStatus(200);
    }
}
