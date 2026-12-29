<?php

namespace Tests\Feature;

use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\LicenseAuditLog;
use App\Models\TrialRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CentralWorkbenchTest extends TestCase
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

    private function license(array $attributes = []): License
    {
        return License::create(array_merge([
            'customer_name' => 'BimaNet',
            'license_key' => 'NS-2026-SECRET-9876',
            'plan' => 'trial',
            'target_domain' => 'netsight.bimanet.id',
            'max_routers' => 5,
            'status' => 'active',
            'installation_id' => 'install-bima-01',
            'first_activated_at' => now()->subDays(2),
            'expires_at' => now()->addDays(5),
            'last_ping_at' => now()->subDays(2),
        ], $attributes));
    }

    public function test_workbench_pages_and_saved_views_render(): void
    {
        $license = $this->license();
        TrialRequest::create([
            'license_id' => $license->id,
            'business_name' => 'BimaNet',
            'business_name_normalized' => 'bimanet',
            'whatsapp' => '628123456789',
            'email' => 'admin@bimanet.id',
        ]);
        LicenseActivation::create([
            'license_id' => $license->id,
            'product_id' => $license->product_id,
            'installation_id' => 'install-bima-01',
            'status' => 'active',
            'first_seen_at' => now()->subDays(2),
            'last_seen_at' => now()->subDays(2),
        ]);
        LicenseAuditLog::record($license, 'license.created');

        $this->get('/admin/licenses', $this->auth())->assertOk()
            ->assertSee('Lisensi baru')->assertSee('Perlu perhatian')
            ->assertSee('Berakhir 7 hari')->assertSee('Trial belum aktif')
            ->assertSee('Terakhir cek bermasalah')->assertSee('Semua')
            ->assertSee('Dicabut')->assertSee('1 dari 1 instalasi')
            ->assertSee('admin@bimanet.id')->assertDontSee('NS-2026-SECRET-9876');

        $this->get('/admin/licenses?filter=trial', $this->auth())->assertOk()->assertSee('BimaNet');
        $this->get('/admin/licenses?filter=last_check_problem', $this->auth())->assertOk()->assertSee('BimaNet');
        $this->get('/admin/licenses/'.$license->id, $this->auth())->assertOk()
            ->assertSee('Timeline')->assertSee('Dibuat')->assertSee('Diaktifkan')
            ->assertSee('Jadi paid')->assertSee('Aktivasi')->assertSee('Hak akses')
            ->assertSee('Riwayat')->assertSee('Lepas instalasi')
            ->assertSee('Cabut lisensi')->assertSee('Hapus lisensi');
        $this->get('/admin/customers?q=BimaNet', $this->auth())->assertOk()->assertSee('BimaNet')->assertSee('Netsight');
        $this->get('/admin/products', $this->auth())->assertOk()->assertSee('Netsight')->assertSee('Terintegrasi')->assertSee('Belum terintegrasi');
        $this->get('/admin/activity?product=netsight&action=license.created&q=BimaNet', $this->auth())->assertOk()->assertSee('BimaNet')->assertSee('created');
    }

    public function test_release_installation_keeps_license_active(): void
    {
        $license = $this->license();
        LicenseActivation::create([
            'license_id' => $license->id,
            'product_id' => $license->product_id,
            'installation_id' => 'install-bima-01',
            'status' => 'active',
            'first_seen_at' => now()->subDays(2),
            'last_seen_at' => now(),
        ]);

        $this->post('/admin/licenses/'.$license->id.'/release-installation', [], $this->auth())
            ->assertRedirect('/admin/licenses/'.$license->id);

        $license->refresh();
        $this->assertNull($license->installation_id);
        $this->assertSame('active', $license->status);
        $this->assertDatabaseHas('license_activations', [
            'license_id' => $license->id,
            'installation_id' => 'install-bima-01',
            'status' => 'released',
        ]);
        $this->assertDatabaseHas('license_audit_logs', [
            'license_id' => $license->id,
            'action' => 'license.installation_released',
        ]);
    }
}
