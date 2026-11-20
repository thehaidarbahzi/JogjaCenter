<?php

namespace Tests\Feature;

use App\Models\Preference;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PreferenceTest extends TestCase
{
    use RefreshDatabase;

    protected function getSuperadmin(): User
    {
        $user = User::firstOrCreate(
            ['email' => 'superadmin_pref_test@example.com'],
            [
                'fullname' => 'Super Admin Pref Tester',
                'username' => 'superadminpreftester',
                'password' => bcrypt('Password123!'),
            ]
        );

        $superadminRole = Role::firstOrCreate(['name' => 'superadmin']);
        $user->roles()->syncWithoutDetaching([$superadminRole->id]);

        return $user;
    }

    public function test_can_upsert_warna_preference_without_409_and_syncs_flat_keys(): void
    {
        $superadmin = $this->getSuperadmin();

        $payload = [
            'primary' => '#112233',
            'secondary' => '#445566',
            'textColor' => '#778899',
            'bgColor' => '#aabbcc',
        ];

        // 1. First POST create
        $res1 = $this->actingAs($superadmin, 'sanctum')->postJson('/api/app/setting/preference', [
            'key' => 'warna',
            'value' => json_encode($payload),
        ]);

        $res1->assertStatus(200);

        // 2. Second POST (should not fail with 409, but update instead)
        $payload['primary'] = '#334455';
        $res2 = $this->actingAs($superadmin, 'sanctum')->postJson('/api/app/setting/preference', [
            'key' => 'warna',
            'value' => json_encode($payload),
        ]);

        $res2->assertStatus(200);

        // 3. Verify flat keys were automatically synced
        $this->assertEquals('#334455', Preference::where('key', 'warna_primary')->value('value'));
        $this->assertEquals('#aabbcc', Preference::where('key', 'warna_bgColor')->value('value'));
    }

    public function test_base64_images_in_preference_are_saved_to_public_storage(): void
    {
        Storage::fake('public');
        $superadmin = $this->getSuperadmin();

        // 1x1 pixel transparent PNG in base64
        $base64Png = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        $bannerData = [
            'title' => 'Test Banner',
            'description' => 'Test Description',
            'ctaText' => 'Click Here',
            'isEnabled' => true,
            'imageUrl' => $base64Png,
        ];

        $res = $this->actingAs($superadmin, 'sanctum')->postJson('/api/app/setting/preference', [
            'key' => 'banner',
            'value' => json_encode($bannerData),
        ]);

        $res->assertStatus(200);

        $savedPref = Preference::where('key', 'banner')->first();
        $this->assertNotNull($savedPref);

        $savedData = json_decode($savedPref->value, true);
        $this->assertStringStartsWith('/storage/preferences/', $savedData['imageUrl']);
        $this->assertStringNotContainsString('data:image', $savedData['imageUrl']);

        // Check flat key sync
        $syncedBannerImage = Preference::where('key', 'banner_imageUrl')->value('value');
        $this->assertStringStartsWith('/storage/preferences/', $syncedBannerImage);
    }

    public function test_image_upload_endpoint_returns_storage_url(): void
    {
        Storage::fake('public');
        $superadmin = $this->getSuperadmin();

        $file = UploadedFile::fake()->image('custom_favicon.png', 32, 32);

        $res = $this->actingAs($superadmin, 'sanctum')->postJson('/api/app/setting/preference/upload', [
            'file' => $file,
            'key' => 'favicon',
        ]);

        $res->assertStatus(200)
            ->assertJsonStructure(['message', 'path', 'url']);

        $url = $res->json('url');
        $this->assertStringStartsWith('/storage/preferences/', $url);
    }

    public function test_image_upload_converts_to_webp_for_banner_and_logo(): void
    {
        Storage::fake('public');
        $superadmin = $this->getSuperadmin();

        // Create a fake PNG image for banner
        $file = UploadedFile::fake()->image('banner_hero.png', 640, 360);

        $res = $this->actingAs($superadmin, 'sanctum')->postJson('/api/app/setting/preference/upload', [
            'file' => $file,
            'key' => 'banner',
        ]);

        $res->assertStatus(200);
        $url = $res->json('url');
        $this->assertStringEndsWith('.webp', $url);
        $path = $res->json('path');
        $this->assertStringEndsWith('.webp', $path);
        Storage::disk('public')->assertExists($path);
    }
}
