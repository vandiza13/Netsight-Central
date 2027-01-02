<?php

namespace Tests\Feature;

use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\LicenseAuditLog;
use App\Models\Plan;
use App\Models\Product;
use App\Models\TrialRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MultiProductCentralTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'app.admin_username' => 'testadmin',
            'app.admin_password' => 'testpass',
        ]);
    }

    private function authHeaders(): array
    {
        return ['Authorization' => 'Basic '.base64_encode('testadmin:testpass')];
    }

    public function test_catalog_seeded_and_legacy_license_defaults_to_netsight(): void
    {
        $this->assertDatabaseHas('products', ['code' => 'netsight', 'integration_status' => 'integrated']);
        $this->assertDatabaseHas('products', ['code' => 'velonix', 'integration_status' => 'catalog']);
        $this->assertDatabaseHas('products', ['code' => 'mikhmon', 'integration_status' => 'catalog']);

        $license = License::create([
            'customer_name' => 'Legacy Net',
            'license_key' => 'NS-2026-LEGACY-1234',
            'plan' => 'paid',
            'status' => 'active',
            'max_routers' => 5,
        ]);

        $this->assertSame('netsight', $license->fresh('product')->product_code);
        $this->assertSame('paid', $license->fresh('planRecord')->plan_code);
    }

    public function test_dashboard_shows_products_and_filters_by_product(): void
    {
        $velonix = Product::where('code', 'velonix')->firstOrFail();
        $paidPlan = Plan::where('product_id', $velonix->id)->where('code', 'paid')->firstOrFail();
        License::create([
            'product_id' => $velonix->id,
            'plan_id' => $paidPlan->id,
            'customer_name' => 'Velonix Client',
            'license_key' => 'VX-2026-TEST-5678',
            'plan' => 'paid',
            'status' => 'active',
            'max_routers' => 5,
        ]);
        License::create([
            'customer_name' => 'Netsight Client',
            'license_key' => 'NS-2026-TEST-9876',
            'plan' => 'paid',
            'status' => 'active',
            'max_routers' => 5,
        ]);

        $this->get('/admin/licenses', $this->authHeaders())
            ->assertOk()
            ->assertSee('Central Vandiza')
            ->assertSee('Velonix')
            ->assertSee('Mikhmon SaaS')
            ->assertSee('Katalog')
            ->assertSee('Terintegrasi')
            ->assertDontSee('Netsight Central');

        $this->get('/admin/licenses?product=velonix', $this->authHeaders())
            ->assertOk()
            ->assertSee('Velonix Client')
            ->assertSee('VX-••••-5678')
            ->assertDontSee('Netsight Client');
    }

    public function test_admin_can_create_catalog_product_license_with_product_prefix_and_audit(): void
    {
        $response = $this->post('/admin/licenses', [
            'product_code' => 'mikhmon',
            'plan_code' => 'paid',
            'customer_name' => 'Mikhmon Client',
        ], $this->authHeaders());

        $response->assertRedirect();
        $license = License::where('customer_name', 'Mikhmon Client')->firstOrFail();
        $this->assertSame('mikhmon', $license->product_code);
        $this->assertStringStartsWith('MK-', $license->license_key);
        $this->assertDatabaseHas('license_audit_logs', [
            'license_id' => $license->id,
            'action' => 'license.created',
        ]);
    }

    public function test_product_api_rejects_wrong_product_and_signs_product_payload(): void
    {
        $keyPair = openssl_pkey_new([
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);
        openssl_pkey_export($keyPair, $privateKey);
        config(['central.private_key' => $privateKey]);

        $license = License::create([
            'customer_name' => 'API Net',
            'license_key' => 'NS-2026-API-4321',
            'plan' => 'paid',
            'status' => 'active',
            'max_routers' => 7,
        ]);

        $this->postJson('/api/v1/products/velonix/validate-license', [
            'license_key' => $license->license_key,
        ])->assertForbidden();

        $response = $this->postJson('/api/v1/products/netsight/validate-license', [
            'license_key' => $license->license_key,
            'installation_id' => '123e4567-e89b-12d3-a456-426614174000',
        ])->assertOk()
            ->assertJsonPath('product_code', 'netsight')
            ->assertJsonPath('plan_code', 'paid')
            ->assertJsonPath('entitlements.max_routers', 7);

        $payload = $response->json();
        $signature = base64_decode($payload['signature_v2'], true);
        unset($payload['signature_v2'], $payload['signature']);
        $publicKey = openssl_pkey_get_details($keyPair)['key'];
        $this->assertSame(1, openssl_verify(
            json_encode($payload, JSON_UNESCAPED_SLASHES),
            $signature,
            $publicKey,
            OPENSSL_ALGO_SHA256
        ));
        $this->assertDatabaseHas('license_activations', [
            'license_id' => $license->id,
            'installation_id' => '123e4567-e89b-12d3-a456-426614174000',
        ]);
    }

    public function test_trial_duplicate_is_scoped_per_product_and_catalog_trial_rejected(): void
    {
        $payload = [
            'business_name' => 'BimaNet',
            'whatsapp' => '081234567890',
            'email' => 'admin@bimanet.id',
            'installation_id' => (string) Str::uuid(),
            'machine_fingerprint' => hash('sha256', 'machine-bimanet'),
        ];

        $this->postJson('/api/v1/products/netsight/trial-requests', $payload)
            ->assertCreated()
            ->assertJsonPath('product_code', 'netsight');

        // Identitas sama tetapi binding lain bukan retry: duplikat.
        $this->postJson('/api/v1/products/netsight/trial-requests', array_merge($payload, [
            'installation_id' => (string) Str::uuid(),
            'machine_fingerprint' => hash('sha256', 'machine-bimanet-lain'),
        ]))->assertStatus(409);

        $this->postJson('/api/v1/products/velonix/trial-requests', $payload)
            ->assertUnprocessable();

        $this->assertSame(1, TrialRequest::count());
        $this->assertSame('netsight', TrialRequest::first()->product->code);
    }

    public function test_convert_and_revoke_write_audit_and_activation_status(): void
    {
        $license = License::create([
            'customer_name' => 'Convert Net',
            'license_key' => 'NS-2026-CONVERT-1111',
            'plan' => 'trial',
            'status' => 'active',
            'max_routers' => 5,
            'installation_id' => '123e4567-e89b-12d3-a456-426614174000',
            'first_activated_at' => now(),
            'expires_at' => now()->addDays(30),
        ]);
        LicenseActivation::create([
            'license_id' => $license->id,
            'product_id' => $license->product_id,
            'installation_id' => $license->installation_id,
            'status' => 'active',
        ]);

        $this->post("/admin/licenses/{$license->id}/convert-to-paid", [], $this->authHeaders())
            ->assertRedirect();
        $this->assertSame('paid', $license->fresh()->plan);
        $this->assertDatabaseHas('license_audit_logs', [
            'license_id' => $license->id,
            'action' => 'license.converted_to_paid',
        ]);

        $this->post("/admin/licenses/{$license->id}/revoke", [], $this->authHeaders())
            ->assertRedirect();
        $this->assertSame('revoked', $license->fresh()->status);
        $this->assertSame('revoked', LicenseActivation::first()->status);
        $this->assertSame(2, LicenseAuditLog::where('license_id', $license->id)->count());
    }


    public function test_installation_binding_is_scoped_per_product(): void
    {
        $installation = (string) Str::uuid();
        $netsight = Product::where('code', 'netsight')->firstOrFail();
        $velonix = Product::where('code', 'velonix')->firstOrFail();
        $velonix->update(['status' => 'active', 'integration_status' => 'integrated', 'trial_enabled' => true]);

        foreach ([$netsight, $velonix] as $product) {
            $plan = Plan::where('product_id', $product->id)->where('code', 'trial')->firstOrFail();
            $license = License::create([
                'product_id' => $product->id,
                'plan_id' => $plan->id,
                'customer_name' => $product->name.' Trial',
                'license_key' => $product->key_prefix.'-BINDING-TEST',
                'plan' => 'trial',
                'status' => 'active',
                'max_routers' => 5,
            ]);

            $this->postJson('/api/v1/products/'.$product->code.'/validate-license', [
                'license_key' => $license->license_key,
                'installation_id' => $installation,
            ])->assertOk()->assertJsonPath('product_code', $product->code);
        }

        $this->assertSame(2, License::where('installation_id', $installation)->count());
    }

    public function test_catalog_product_license_cannot_validate_until_integrated(): void
    {
        $velonix = Product::where('code', 'velonix')->firstOrFail();
        $plan = Plan::where('product_id', $velonix->id)->where('code', 'paid')->firstOrFail();
        $license = License::create([
            'product_id' => $velonix->id,
            'plan_id' => $plan->id,
            'customer_name' => 'Katalog Test',
            'license_key' => 'VX-CATALOG-TEST',
            'plan' => 'paid',
            'status' => 'active',
            'max_routers' => 5,
        ]);

        $this->postJson('/api/v1/products/velonix/validate-license', [
            'license_key' => $license->license_key,
        ])->assertForbidden();
    }

    public function test_revoked_trial_cannot_convert_to_paid(): void
    {
        $netsight = Product::where('code', 'netsight')->firstOrFail();
        $plan = Plan::where('product_id', $netsight->id)->where('code', 'trial')->firstOrFail();
        $license = License::create([
            'product_id' => $netsight->id,
            'plan_id' => $plan->id,
            'customer_name' => 'Revoked Trial',
            'license_key' => 'NS-REVOKED-TRIAL',
            'plan' => 'trial',
            'status' => 'revoked',
            'max_routers' => 5,
        ]);

        $this->post("/admin/licenses/{$license->id}/convert-to-paid", [], $this->authHeaders())
            ->assertSessionHasErrors('error');
        $this->assertSame('trial', $license->fresh()->plan);
        $this->assertSame('revoked', $license->fresh()->status);
    }
}
