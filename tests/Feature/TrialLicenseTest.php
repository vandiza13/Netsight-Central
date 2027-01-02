<?php

namespace Tests\Feature;

use App\Jobs\SendTrialLicenseEmail;
use App\Models\License;
use App\Models\TrialRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class TrialLicenseTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'business_name' => 'PT Jaya Net',
            'whatsapp' => '0812-3456-7890',
            'email' => 'Owner@Jaya.Net',
            'website' => '',
        ], $overrides);
    }

    private function authHeaders(): array
    {
        config(['app.admin_username' => 'testadmin', 'app.admin_password' => 'testpass']);

        return ['Authorization' => 'Basic '.base64_encode('testadmin:testpass')];
    }

    public function test_trial_issue_normalizes_and_keeps_expiry_until_activation(): void
    {
        config(['services.resend.key' => null]);

        $response = $this->postJson('/api/v1/trial-requests', $this->payload());

        $response->assertCreated()
            ->assertJsonPath('message', 'Trial siap.')
            ->assertJsonPath('expires_after_activation_days', 30)
            ->assertJsonPath('email_status', 'not_configured');
        $key = $response->json('license_key');
        $this->assertNotEmpty($key);
        $this->assertStringContainsString($key, $response->json('install_command'));

        $this->assertDatabaseHas('licenses', [
            'license_key' => $key,
            'plan' => 'trial',
            'status' => 'active',
            'max_routers' => 5,
            'expires_at' => null,
            'first_activated_at' => null,
        ]);
        $this->assertDatabaseHas('trial_requests', [
            'business_name_normalized' => 'jaya net',
            'whatsapp' => '6281234567890',
            'email' => 'owner@jaya.net',
            'email_status' => 'not_configured',
        ]);
    }


    public function test_dashboard_trial_binds_installation_and_machine_and_retry_recovers_same_key(): void
    {
        config(['services.resend.key' => null]);
        $installationId = (string) Str::uuid();
        $fingerprint = hash('sha256', 'machine-a');
        $payload = $this->payload([
            'installation_id' => $installationId,
            'machine_fingerprint' => $fingerprint,
        ]);

        $first = $this->postJson('/api/v1/trial-requests', $payload)->assertCreated();
        $key = $first->json('license_key');
        $this->assertDatabaseHas('trial_requests', [
            'installation_id' => $installationId,
            'machine_fingerprint' => $fingerprint,
        ]);
        $this->assertDatabaseHas('licenses', [
            'license_key' => $key,
            'installation_id' => $installationId,
            'first_activated_at' => null,
            'expires_at' => null,
        ]);

        $retry = $this->postJson('/api/v1/trial-requests', $payload)
            ->assertCreated()
            ->assertJsonPath('license_key', $key)
            ->assertJsonPath('recovered', true);
        $this->assertSame(1, License::count());
        $this->assertSame(1, TrialRequest::count());

        $this->postJson('/api/v1/trial-requests', $this->payload([
            'business_name' => 'Usaha Lain',
            'whatsapp' => '0813-0000-0000',
            'email' => 'lain@example.net',
            'installation_id' => (string) Str::uuid(),
            'machine_fingerprint' => $fingerprint,
        ]))->assertStatus(409)->assertJsonMissingPath('license_key');
        $this->assertSame(1, License::count());
    }

    public function test_expired_dashboard_trial_is_not_recovered_or_reset(): void
    {
        config(['services.resend.key' => null]);
        $payload = $this->payload([
            'installation_id' => (string) Str::uuid(),
            'machine_fingerprint' => hash('sha256', 'machine-expired'),
        ]);
        $key = $this->postJson('/api/v1/trial-requests', $payload)->json('license_key');
        License::where('license_key', $key)->update([
            'first_activated_at' => now()->subDays(31),
            'expires_at' => now()->subDay(),
            'status' => 'expired',
        ]);

        $this->postJson('/api/v1/trial-requests', $payload)
            ->assertStatus(409)
            ->assertJsonMissingPath('license_key');
        $this->assertSame(1, License::count());
    }

    public function test_duplicate_by_email_whatsapp_or_business_does_not_issue_new_key(): void
    {
        $this->postJson('/api/v1/trial-requests', $this->payload())->assertCreated();

        $this->postJson('/api/v1/trial-requests', $this->payload([
            'business_name' => 'Lain Net',
            'whatsapp' => '0813-0000-0000',
            'email' => 'OWNER@jaya.net',
        ]))->assertStatus(409)->assertJsonMissingPath('license_key');

        $this->postJson('/api/v1/trial-requests', $this->payload([
            'business_name' => 'Lain Net',
            'whatsapp' => '+62 812 3456 7890',
            'email' => 'lain@jaya.net',
        ]))->assertStatus(409);

        $this->postJson('/api/v1/trial-requests', $this->payload([
            'business_name' => 'Jaya-Net',
            'whatsapp' => '0813-0000-0000',
            'email' => 'lain@jaya.net',
        ]))->assertStatus(409);

        $this->assertSame(1, License::count());
        $this->assertSame(1, TrialRequest::count());
    }

    public function test_honeypot_and_rate_limit(): void
    {
        $this->postJson('/api/v1/trial-requests', $this->payload(['website' => 'https://spam.test']))
            ->assertCreated()
            ->assertJsonMissingPath('license_key');
        $this->assertSame(0, License::count());

        config(['netsight.trial_rate_limit' => 2]);
        $this->postJson('/api/v1/trial-requests', $this->payload())->assertCreated();
        $this->postJson('/api/v1/trial-requests', $this->payload())->assertStatus(409);
        $this->postJson('/api/v1/trial-requests', $this->payload())->assertStatus(429);
    }

    public function test_email_is_queued_and_job_sends_from_netsight(): void
    {
        config(['services.resend.key' => 'test-resend-key']);
        Queue::fake();

        $response = $this->postJson('/api/v1/trial-requests', $this->payload())->assertCreated();
        $response->assertJsonPath('email_status', 'queued');
        Queue::assertPushed(SendTrialLicenseEmail::class);

        $trial = TrialRequest::firstOrFail();
        Http::fake(['api.resend.com/*' => Http::response(['id' => 'email-1'], 200)]);
        (new SendTrialLicenseEmail(
            $trial->id,
            $trial->email,
            $response->json('license_key'),
            $response->json('install_command')
        ))->handle();

        Http::assertSent(function ($request) use ($response) {
            return $request['from'] === 'Netsight <netsight@vandiza.com>'
                && $request['reply_to'] === 'support@vandiza.com'
                && str_contains($request['text'], $response->json('license_key'))
                && str_contains($request['text'], $response->json('install_command'));
        });
        $this->assertSame('sent', $trial->fresh()->email_status);
    }

    public function test_first_activation_binds_installation_and_sets_expiry(): void
    {
        $key = $this->postJson('/api/v1/trial-requests', $this->payload())->json('license_key');
        $installationId = (string) Str::uuid();

        $this->postJson('/api/v1/validate-license', [
            'license_key' => $key,
            'domain' => 'localhost',
        ])->assertForbidden();
        $this->assertNull(License::first()->first_activated_at);

        $this->travelTo(now()->startOfSecond());
        $response = $this->postJson('/api/v1/validate-license', [
            'license_key' => $key,
            'domain' => 'localhost',
            'ip' => '127.0.0.1',
            'installation_id' => $installationId,
        ])->assertOk()
            ->assertJsonPath('status', 'valid')
            ->assertJsonPath('plan', 'trial')
            ->assertJsonPath('max_routers', 5)
            ->assertJsonPath('installation_id', $installationId)
            ->assertJsonPath('license_key_hash', hash('sha256', $key));

        $license = License::firstOrFail();
        $this->assertSame($installationId, $license->installation_id);
        $this->assertTrue($license->first_activated_at->equalTo(now()));
        $this->assertTrue($license->expires_at->equalTo(now()->addDays(30)));
        $this->assertSame($license->expires_at->toIso8601String(), $response->json('expires_at'));

        $this->postJson('/api/v1/validate-license', [
            'license_key' => $key,
            'domain' => 'localhost',
            'installation_id' => $installationId,
        ])->assertOk();

        $this->postJson('/api/v1/validate-license', [
            'license_key' => $key,
            'domain' => 'localhost',
            'installation_id' => (string) Str::uuid(),
        ])->assertForbidden();
    }

    public function test_expired_revoked_and_suspended_trial_are_rejected(): void
    {
        foreach (['expired', 'revoked', 'suspended'] as $i => $status) {
            $installationId = (string) Str::uuid();
            $license = License::create([
                'customer_name' => "Trial {$status}",
                'license_key' => "NS-TRIAL-{$i}",
                'plan' => 'trial',
                'status' => $status === 'expired' ? 'active' : $status,
                'max_routers' => 5,
                'installation_id' => $installationId,
                'first_activated_at' => now()->subDays(31),
                'expires_at' => $status === 'expired' ? now()->subDay() : now()->addDays(10),
            ]);

            $this->postJson('/api/v1/validate-license', [
                'license_key' => $license->license_key,
                'domain' => 'localhost',
                'installation_id' => $installationId,
            ])->assertForbidden();
        }
    }

    public function test_paid_existing_is_not_locked_and_converted_trial_stays_bound(): void
    {
        $paid = License::create([
            'customer_name' => 'Paid Lama',
            'license_key' => 'NS-PAID-LAMA',
            'plan' => 'paid',
            'target_domain' => 'paid.test',
            'status' => 'active',
            'max_routers' => 10,
            'expires_at' => now()->addYear(),
        ]);

        foreach ([(string) Str::uuid(), (string) Str::uuid()] as $installationId) {
            $this->postJson('/api/v1/validate-license', [
                'license_key' => $paid->license_key,
                'domain' => 'paid.test',
                'installation_id' => $installationId,
            ])->assertOk()->assertJsonPath('installation_id', $installationId);
        }
        $this->assertNull($paid->fresh()->installation_id);

        $installationId = (string) Str::uuid();
        $trial = License::create([
            'customer_name' => 'Trial Convert',
            'license_key' => 'NS-TRIAL-CONVERT',
            'plan' => 'trial',
            'status' => 'expired',
            'max_routers' => 5,
            'installation_id' => $installationId,
            'first_activated_at' => now()->subDays(40),
            'expires_at' => now()->subDays(10),
        ]);

        $this->post("/admin/licenses/{$trial->id}/convert-to-paid", [], $this->authHeaders())
            ->assertRedirect('/admin/licenses/'.$trial->id);

        $trial->refresh();
        $this->assertSame('paid', $trial->plan);
        $this->assertSame('active', $trial->status);
        $this->assertNull($trial->expires_at);
        $this->assertNotNull($trial->converted_at);
        $this->assertSame('NS-TRIAL-CONVERT', $trial->license_key);

        $this->postJson('/api/v1/validate-license', [
            'license_key' => $trial->license_key,
            'domain' => 'localhost',
            'installation_id' => $installationId,
        ])->assertOk()->assertJsonPath('plan', 'paid')->assertJsonPath('expires_at', null);

        $this->postJson('/api/v1/validate-license', [
            'license_key' => $trial->license_key,
            'domain' => 'localhost',
            'installation_id' => (string) Str::uuid(),
        ])->assertForbidden();
    }

    public function test_admin_can_see_trial_states_suspend_and_revoke(): void
    {
        $active = License::create([
            'customer_name' => 'Trial Aktif',
            'license_key' => 'NS-TRIAL-AKTIF',
            'plan' => 'trial',
            'status' => 'active',
            'max_routers' => 5,
            'installation_id' => (string) Str::uuid(),
            'first_activated_at' => now(),
            'expires_at' => now()->addDays(20),
        ]);
        License::create([
            'customer_name' => 'Trial Baru',
            'license_key' => 'NS-TRIAL-BARU',
            'plan' => 'trial',
            'status' => 'active',
            'max_routers' => 5,
        ]);
        License::create([
            'customer_name' => 'Trial Habis',
            'license_key' => 'NS-TRIAL-HABIS',
            'plan' => 'trial',
            'status' => 'active',
            'max_routers' => 5,
            'installation_id' => (string) Str::uuid(),
            'first_activated_at' => now()->subDays(40),
            'expires_at' => now()->subDay(),
        ]);

        $this->get('/admin/licenses', $this->authHeaders())
            ->assertOk()
            ->assertSee('Trial aktif')
            ->assertSee('Trial belum aktif')
            ->assertSee('Trial habis');

        $this->post("/admin/licenses/{$active->id}/toggle-status", [], $this->authHeaders())
            ->assertOk()->assertJsonPath('status', 'suspended');
        $this->post("/admin/licenses/{$active->id}/revoke", [], $this->authHeaders())
            ->assertRedirect('/admin/licenses/'.$active->id);
        $this->assertSame('revoked', $active->fresh()->status);
    }

    public function test_signed_payload_v2_covers_all_fields_and_tamper_fails(): void
    {
        $resource = openssl_pkey_new([
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);
        $this->assertNotFalse($resource);
        openssl_pkey_export($resource, $privateKey);
        $publicKey = openssl_pkey_get_details($resource)['key'];
        config([
            'central.private_key' => $privateKey,
            'netsight.private_key' => $privateKey,
        ]);

        $installationId = (string) Str::uuid();
        $license = License::create([
            'customer_name' => 'Trial Signed',
            'license_key' => 'NS-TRIAL-SIGNED',
            'plan' => 'trial',
            'status' => 'active',
            'max_routers' => 5,
            'installation_id' => $installationId,
            'first_activated_at' => now(),
            'expires_at' => now()->addDays(30),
        ]);

        $payload = $this->postJson('/api/v1/validate-license', [
            'license_key' => $license->license_key,
            'domain' => 'localhost',
            'installation_id' => $installationId,
        ])->assertOk()->json();

        $signed = [
            'status' => $payload['status'],
            'plan' => $payload['plan'],
            'max_routers' => $payload['max_routers'],
            'expires_at' => $payload['expires_at'],
            'first_activated_at' => $payload['first_activated_at'],
            'installation_id' => $payload['installation_id'],
            'license_key_hash' => $payload['license_key_hash'],
            'timestamp' => $payload['timestamp'],
        ];
        $signature = base64_decode($payload['signature_v2'], true);
        $this->assertSame(1, openssl_verify(
            json_encode($signed, JSON_UNESCAPED_SLASHES),
            $signature,
            $publicKey,
            OPENSSL_ALGO_SHA256
        ));

        $signed['max_routers'] = 999;
        $this->assertSame(0, openssl_verify(
            json_encode($signed, JSON_UNESCAPED_SLASHES),
            $signature,
            $publicKey,
            OPENSSL_ALGO_SHA256
        ));

        // Signature lama tetap tersedia untuk client lama.
        $legacy = [
            'status' => $payload['status'],
            'max_routers' => $payload['max_routers'],
            'timestamp' => $payload['timestamp'],
        ];
        $this->assertSame(1, openssl_verify(
            json_encode($legacy, JSON_UNESCAPED_SLASHES),
            base64_decode($payload['signature'], true),
            $publicKey,
            OPENSSL_ALGO_SHA256
        ));
    }

    public function test_cors_preflight_allows_only_landing_origins(): void
    {
        foreach (["https://netsight.xyz", "https://www.netsight.xyz"] as $origin) {
            $this->call("OPTIONS", "/api/v1/trial-requests", [], [], [], [
                "HTTP_ORIGIN" => $origin,
                "HTTP_ACCESS_CONTROL_REQUEST_METHOD" => "POST",
                "HTTP_ACCESS_CONTROL_REQUEST_HEADERS" => "content-type, accept",
            ])->assertHeader("Access-Control-Allow-Origin", $origin);
        }
        $this->call("OPTIONS", "/api/v1/trial-requests", [], [], [], [
            "HTTP_ORIGIN" => "https://evil.example",
            "HTTP_ACCESS_CONTROL_REQUEST_METHOD" => "POST",
            "HTTP_ACCESS_CONTROL_REQUEST_HEADERS" => "content-type, accept",
        ])->assertHeaderMissing("Access-Control-Allow-Origin");
    }
}
