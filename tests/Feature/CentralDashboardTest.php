<?php

namespace Tests\Feature;

use App\Models\License;
use App\Models\TrialRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CentralDashboardTest extends TestCase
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

    private function license(array $attributes = []): License
    {
        return License::create(array_merge([
            'customer_name' => 'BimaNet',
            'license_key' => 'NS-2026-SECRET-9876',
            'plan' => 'trial',
            'target_domain' => 'netsight.bimanet.id',
            'max_routers' => 5,
            'status' => 'active',
            'installation_id' => '123e4567-e89b-12d3-a456-426614174000',
            'first_activated_at' => now()->subDays(2),
            'expires_at' => now()->addDays(28),
        ], $attributes));
    }

    public function test_dashboard_masks_license_key_and_shows_operator_summary(): void
    {
        $license = $this->license();
        TrialRequest::create([
            'license_id' => $license->id,
            'business_name' => 'BimaNet',
            'business_name_normalized' => 'bimanet',
            'whatsapp' => '628123456789',
            'email' => 'admin@bimanet.id',
            'email_status' => 'sent',
        ]);

        $response = $this->get('/admin/licenses', $this->authHeaders());

        $response->assertOk()
            ->assertSee('Perlu perhatian')
            ->assertSee('Berakhir 7 hari')
            ->assertSee('Trial belum aktif')
            ->assertSee('Paid')
            ->assertSee('Aktivasi')
            ->assertSee('Pelanggan')
            ->assertSee('Produk')
            ->assertSee('Aktivitas')
            ->assertSee('BimaNet')
            ->assertSee('admin@bimanet.id')
            ->assertSee('NS-••••-9876')
            ->assertSee('123e4567-e89b-12d3-a456-426614174000')
            ->assertDontSee('NS-2026-SECRET-9876');
    }

    public function test_dashboard_searches_business_email_and_filters_problem_licenses(): void
    {
        $trial = $this->license();
        TrialRequest::create([
            'license_id' => $trial->id,
            'business_name' => 'BimaNet',
            'business_name_normalized' => 'bimanet',
            'whatsapp' => '628123456789',
            'email' => 'admin@bimanet.id',
        ]);
        $this->license([
            'customer_name' => 'Sumber Net',
            'license_key' => 'NS-2026-OTHER-1111',
            'plan' => 'paid',
            'status' => 'revoked',
            'installation_id' => null,
            'first_activated_at' => null,
            'expires_at' => null,
        ]);

        $this->get('/admin/licenses?q=admin@bimanet.id', $this->authHeaders())
            ->assertOk()
            ->assertSee('BimaNet')
            ->assertDontSee('Sumber Net');

        $this->get('/admin/licenses?filter=problem', $this->authHeaders())
            ->assertOk()
            ->assertSee('Sumber Net')
            ->assertDontSee('admin@bimanet.id');
    }

    public function test_license_serialization_never_contains_full_key(): void
    {
        $license = $this->license();

        $this->assertArrayNotHasKey('license_key', $license->toArray());
        $this->assertSame('NS-••••-9876', $license->masked_license_key);
    }
}
