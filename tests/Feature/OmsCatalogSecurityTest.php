<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Services\OmsCatalogCredentials;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class OmsCatalogSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_requires_valid_token_and_can_be_disabled(): void
    {
        config(['oms_catalog.token' => 'legacy-env-token']);

        $this->getJson('/api/oms/v1/ping')->assertStatus(401);
        $this->withHeader('X-OMS-Token','wrong')->getJson('/api/oms/v1/ping')->assertStatus(401);
        $this->withHeader('X-OMS-Token','legacy-env-token')->getJson('/api/oms/v1/ping')->assertOk();

        Setting::setValue('oms_catalog_enabled','0');
        $this->withHeader('X-OMS-Token','legacy-env-token')->getJson('/api/oms/v1/ping')->assertStatus(503);
    }

    public function test_new_database_token_is_encrypted_and_rotates(): void
    {
        config(['oms_catalog.token' => 'legacy-env-token']);
        $credentials = app(OmsCatalogCredentials::class);
        $token = $credentials->generate();

        $this->assertSame(64, strlen($token));
        $encrypted = (string) Setting::getValue('oms_catalog_token_encrypted');
        $this->assertNotSame($token, $encrypted);
        $this->assertSame($token, Crypt::decryptString($encrypted));

        $this->withHeader('X-OMS-Token','legacy-env-token')->getJson('/api/oms/v1/ping')->assertStatus(401);
        $this->withHeader('X-OMS-Token',$token)->getJson('/api/oms/v1/ping')->assertOk();

        $newToken = $credentials->generate();
        $this->assertNotSame($token, $newToken);
        $this->withHeader('X-OMS-Token',$token)->getJson('/api/oms/v1/ping')->assertStatus(401);
        $this->withHeader('X-OMS-Token',$newToken)->getJson('/api/oms/v1/ping')->assertOk();

        $credentials->revoke();
        $this->withHeader('X-OMS-Token',$newToken)->getJson('/api/oms/v1/ping')->assertStatus(503);
        $this->withHeader('X-OMS-Token','legacy-env-token')->getJson('/api/oms/v1/ping')->assertStatus(503);
    }

    public function test_only_admin_can_open_catalog_settings_and_generate_token(): void
    {
        $this->get('/admin/settings/oms-catalog')->assertRedirect('/admin/login');

        $user = User::create([
            'name' => 'Regular',
            'email' => 'regular@example.com',
            'password' => 'test-secret',
            'is_admin' => false,
        ]);
        $this->actingAs($user)->get('/admin/settings/oms-catalog')->assertForbidden();

        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin-test@example.com',
            'password' => 'test-secret',
            'is_admin' => true,
        ]);
        $this->actingAs($admin)->get('/admin/settings/oms-catalog')->assertOk();

        $this->actingAs($admin)->post('/admin/settings/oms-catalog/token', ['action' => 'generate'])->assertRedirect();
        $this->assertNotEmpty(Setting::getValue('oms_catalog_token_encrypted'));
    }

    public function test_media_import_rejects_unsafe_hosts_and_plain_http(): void
    {
        Setting::setValue('oms_catalog_media_hosts', 'localhost,media.example.com');
        $method = new \ReflectionMethod(\App\Jobs\DownloadOmsProductMedia::class, 'assertSafeRemoteUrl');
        $job = new \App\Jobs\DownloadOmsProductMedia(1, [], 'placeholder');

        foreach (['http://media.example.com/file.webp', 'https://localhost/private', 'https://127.0.0.1/private', 'https://not-allowed.example.com/file'] as $url) {
            try {
                $method->invoke($job, $url);
                $this->fail('Unsafe URL was permitted: '.$url);
            } catch (\ReflectionException $e) {
                throw $e;
            } catch (\RuntimeException $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }
    }

    public function test_admin_test_connection_uses_server_side_token(): void
    {
        \Illuminate\Support\Facades\Http::fake([
            '*' => \Illuminate\Support\Facades\Http::response([
                'success' => true,
                'engine' => 'LARAVEL',
            ], 200),
        ]);

        $token = app(OmsCatalogCredentials::class)->generate();
        Setting::setValue('oms_catalog_enabled', '1');
        $admin = User::create(['name' => 'Admin', 'email' => 'oms-admin@example.com', 'password' => 'test-secret', 'is_admin' => true]);
        $this->actingAs($admin)
            ->post('/admin/settings/oms-catalog/test')
            ->assertSessionHas('success');

        \Illuminate\Support\Facades\Http::assertSent(fn ($request) => $request->hasHeader('X-OMS-Token', $token));
    }

    public function test_audit_log_records_success_without_token(): void
    {
        $token = app(OmsCatalogCredentials::class)->generate();
        Setting::setValue('oms_catalog_enabled', '1');

        $this->withHeader('X-OMS-Token',$token)->getJson('/api/oms/v1/ping')->assertOk();

        $log = \Illuminate\Support\Facades\DB::table('oms_catalog_logs')->first();
        $this->assertNotNull($log);
        $this->assertSame(200, $log->http_status);
        $this->assertStringNotContainsString($token, json_encode($log));
    }
}
