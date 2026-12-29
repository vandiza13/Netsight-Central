<?php

namespace Tests\Feature;

use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\LicenseAuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CentralRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.admin_username' => 'testadmin', 'app.admin_password' => 'testpass']);
    }

    private function auth(): array
    {
        return ['Authorization' => 'Basic '.base64_encode('testadmin:testpass')];
    }

    public function test_released_trial_can_bind_new_installation_without_resetting_expiry(): void
    {
        $oldInstallation = (string) Str::uuid();
        $newInstallation = (string) Str::uuid();
        $expiresAt = now()->addDays(12)->startOfSecond();
        $license = License::create([
            'customer_name' => 'Trial Pindah',
            'license_key' => 'NS-TRIAL-PINDAH',
            'plan' => 'trial',
            'status' => 'active',
            'max_routers' => 5,
            'installation_id' => $oldInstallation,
            'first_activated_at' => now()->subDays(18),
            'expires_at' => $expiresAt,
        ]);
        LicenseActivation::create([
            'license_id' => $license->id,
            'product_id' => $license->product_id,
            'installation_id' => $oldInstallation,
            'status' => 'active',
            'first_seen_at' => now()->subDays(18),
            'last_seen_at' => now(),
        ]);

        $this->post('/admin/licenses/'.$license->id.'/release-installation', [], $this->auth())
            ->assertRedirect('/admin/licenses/'.$license->id);

        $this->postJson('/api/v1/validate-license', [
            'license_key' => $license->license_key,
            'installation_id' => $newInstallation,
        ])->assertOk()->assertJsonPath('installation_id', $newInstallation);

        $license->refresh();
        $this->assertSame($newInstallation, $license->installation_id);
        $this->assertTrue($license->expires_at->equalTo($expiresAt));
        $this->assertDatabaseHas('license_activations', [
            'license_id' => $license->id,
            'installation_id' => $oldInstallation,
            'status' => 'released',
        ]);
        $this->assertDatabaseHas('license_activations', [
            'license_id' => $license->id,
            'installation_id' => $newInstallation,
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('license_audit_logs', [
            'license_id' => $license->id,
            'action' => 'license.installation_bound',
        ]);
    }

    public function test_released_converted_paid_rebinds_once(): void
    {
        $oldInstallation = (string) Str::uuid();
        $newInstallation = (string) Str::uuid();
        $license = License::create([
            'customer_name' => 'Paid Pindah',
            'license_key' => 'NS-PAID-PINDAH',
            'plan' => 'paid',
            'status' => 'active',
            'max_routers' => 5,
            'installation_id' => $oldInstallation,
            'first_activated_at' => now()->subDays(40),
            'converted_at' => now()->subDays(10),
        ]);

        $this->post('/admin/licenses/'.$license->id.'/release-installation', [], $this->auth())
            ->assertRedirect();

        $this->postJson('/api/v1/validate-license', [
            'license_key' => $license->license_key,
            'installation_id' => $newInstallation,
        ])->assertOk();
        $this->assertSame($newInstallation, $license->fresh()->installation_id);

        $this->postJson('/api/v1/validate-license', [
            'license_key' => $license->license_key,
            'installation_id' => (string) Str::uuid(),
        ])->assertForbidden();
    }

    public function test_first_trial_activation_domain_mismatch_does_not_consume_trial(): void
    {
        $license = License::create([
            'customer_name' => 'Trial Domain',
            'license_key' => 'NS-TRIAL-DOMAIN',
            'plan' => 'trial',
            'status' => 'active',
            'target_domain' => 'netsight.client.test',
            'max_routers' => 5,
        ]);

        $this->postJson('/api/v1/validate-license', [
            'license_key' => $license->license_key,
            'domain' => 'salah.client.test',
            'installation_id' => (string) Str::uuid(),
        ])->assertForbidden();

        $license->refresh();
        $this->assertNull($license->installation_id);
        $this->assertNull($license->first_activated_at);
        $this->assertNull($license->expires_at);
        $this->assertSame(0, LicenseActivation::count());
    }

    public function test_missing_signing_key_fails_closed_before_trial_activation(): void
    {
        config([
            'central.private_key' => null,
            'central.private_key_path' => '/path/tidak/ada/private.key',
            'netsight.private_key' => null,
            'netsight.private_key_path' => '/path/tidak/ada/private.key',
        ]);
        $license = License::create([
            'customer_name' => 'Trial Tanpa Signature',
            'license_key' => 'NS-TRIAL-NO-SIGNATURE',
            'plan' => 'trial',
            'status' => 'active',
            'max_routers' => 5,
        ]);

        $this->postJson('/api/v1/validate-license', [
            'license_key' => $license->license_key,
            'installation_id' => (string) Str::uuid(),
        ])->assertStatus(500)->assertJsonMissingPath('signature_v2');

        $license->refresh();
        $this->assertNull($license->installation_id);
        $this->assertNull($license->first_activated_at);
        $this->assertNull($license->expires_at);
    }

    public function test_admin_created_license_key_is_shown_once(): void
    {
        $response = $this->post('/admin/licenses', [
            'product_code' => 'netsight',
            'plan_code' => 'paid',
            'customer_name' => 'Client Key Sekali',
            'max_routers' => 5,
        ], $this->auth());

        $license = License::where('customer_name', 'Client Key Sekali')->firstOrFail();
        $response->assertRedirect('/admin/licenses/'.$license->id);

        $this->get('/admin/licenses/'.$license->id, $this->auth())
            ->assertOk()
            ->assertSee($license->license_key)
            ->assertSee('Simpan key ini');

        $this->get('/admin/licenses/'.$license->id, $this->auth())
            ->assertOk()
            ->assertDontSee($license->license_key)
            ->assertSee($license->masked_license_key);
    }

    public function test_editing_active_trial_cannot_clear_expiry(): void
    {
        $expiresAt = now()->addDays(9)->startOfDay();
        $license = License::create([
            'customer_name' => 'Trial Edit',
            'license_key' => 'NS-TRIAL-EDIT',
            'plan' => 'trial',
            'status' => 'active',
            'max_routers' => 5,
            'installation_id' => (string) Str::uuid(),
            'first_activated_at' => now()->subDays(21),
            'expires_at' => $expiresAt,
        ]);

        $this->put('/admin/licenses/'.$license->id, [
            'customer_name' => 'Trial Edit Baru',
            'max_routers' => 5,
            'expires_at' => '',
            'status' => 'active',
        ], $this->auth())->assertRedirect('/admin/licenses/'.$license->id);

        $this->assertTrue($license->fresh()->expires_at->equalTo($expiresAt));
    }

    public function test_editing_license_to_revoked_revokes_activations(): void
    {
        $installationId = (string) Str::uuid();
        $license = License::create([
            'customer_name' => 'Edit Cabut',
            'license_key' => 'NS-EDIT-CABUT',
            'plan' => 'paid',
            'status' => 'active',
            'max_routers' => 5,
            'installation_id' => $installationId,
        ]);
        LicenseActivation::create([
            'license_id' => $license->id,
            'product_id' => $license->product_id,
            'installation_id' => $installationId,
            'status' => 'active',
        ]);

        $this->put('/admin/licenses/'.$license->id, [
            'customer_name' => 'Edit Cabut',
            'max_routers' => 5,
            'status' => 'revoked',
        ], $this->auth())->assertRedirect('/admin/licenses/'.$license->id);

        $this->assertSame('revoked', $license->fresh()->status);
        $this->assertSame('revoked', LicenseActivation::first()->status);
        $this->assertDatabaseHas('license_audit_logs', [
            'license_id' => $license->id,
            'action' => 'license.revoked',
        ]);
    }

    public function test_deleted_license_remains_searchable_in_activity(): void
    {
        $license = License::create([
            'customer_name' => 'Client Dihapus',
            'license_key' => 'NS-CLIENT-DIHAPUS',
            'plan' => 'paid',
            'status' => 'active',
            'max_routers' => 5,
        ]);

        $this->delete('/admin/licenses/'.$license->id, [], $this->auth())
            ->assertRedirect();

        $this->get('/admin/activity?q='.urlencode('Client Dihapus'), $this->auth())
            ->assertOk()
            ->assertSee('Client Dihapus · deleted');
    }

    public function test_activity_search_finds_logs_older_than_latest_300(): void
    {
        $license = License::create([
            'customer_name' => 'Client Aktivitas Lama',
            'license_key' => 'NS-AKTIVITAS-LAMA',
            'plan' => 'paid',
            'status' => 'active',
            'max_routers' => 5,
        ]);
        LicenseAuditLog::record($license, 'license.created');
        LicenseAuditLog::where('license_id', $license->id)
            ->update(['created_at' => now()->subDays(30), 'updated_at' => now()->subDays(30)]);

        $other = License::create([
            'customer_name' => 'Client Aktivitas Baru',
            'license_key' => 'NS-AKTIVITAS-BARU',
            'plan' => 'paid',
            'status' => 'active',
            'max_routers' => 5,
        ]);
        for ($i = 0; $i < 305; $i++) {
            LicenseAuditLog::create([
                'product_id' => $other->product_id,
                'license_id' => $other->id,
                'actor' => 'admin',
                'action' => 'license.updated',
                'metadata' => ['sequence' => $i],
            ]);
        }

        $this->get('/admin/activity?q='.urlencode('Client Aktivitas Lama'), $this->auth())
            ->assertOk()
            ->assertSee('<strong>Client Aktivitas Lama</strong> · created', false);
    }
}
