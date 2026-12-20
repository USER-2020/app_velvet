<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\ReferralPartner;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReferralTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function payload(): array
    {
        return ['candidate_type' => 'MODEL', 'first_name' => 'Ana', 'last_name' => 'Lopez', 'sex' => 'WOMAN', 'phone' => '3001112233', 'email' => 'ana@example.com', 'country' => 'Colombia', 'city' => 'Bogota', 'birth_date' => '1998-01-01', 'experience' => 'Experiencia previa en creación de contenido.', 'experience_years' => '2', 'speaks_english' => false, 'availability' => 'Tiempo completo', 'work_mode' => 'En estudio', 'source' => 'Instagram', 'data_consent' => true];
    }

    public function test_public_application_keeps_referral_code_and_partner_attribution(): void
    {
        $partner = ReferralPartner::create(['name' => 'Carlos Pérez', 'type' => 'EXTERNAL', 'code' => 'CARLOS8', 'active' => true]);

        $this->get('/apply?ref=CARLOS8')->assertInertia(fn (Assert $page) => $page
            ->component('Public/Apply')
            ->where('referral.code', 'CARLOS8')
            ->where('referral.name', 'Carlos Pérez'));

        $this->post('/apply', $this->payload())->assertOk();

        $this->assertDatabaseHas('leads', [
            'email' => 'ana@example.com',
            'source' => 'Referido',
            'referral_partner_id' => $partner->id,
            'referral_code' => 'CARLOS8',
        ]);
    }

    public function test_only_users_with_referral_access_can_view_the_module(): void
    {
        $recruiter = User::factory()->create()->assignRole('recruiter');
        $admin = User::factory()->create()->assignRole('admin');

        $this->actingAs($recruiter)->get('/admin/referrals')->assertForbidden();
        $this->actingAs($admin)->get('/admin/referrals')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Referrals/Index'));
    }

    public function test_admin_can_create_a_external_referrer_and_get_a_public_link(): void
    {
        $admin = User::factory()->create()->assignRole('admin');

        $this->actingAs($admin)->post('/admin/referrals', [
            'name' => 'María Externa',
            'email' => 'maria@example.com',
            'type' => 'EXTERNAL',
        ])->assertRedirect();

        $this->assertDatabaseHas('referral_partners', ['name' => 'María Externa', 'type' => 'EXTERNAL', 'created_by' => $admin->id]);
    }

    public function test_catalog_and_video_exist_for_referrals(): void
    {
        $catalog = require resource_path('documentation/dashboard.php');
        $this->assertArrayHasKey('referrals', $catalog['modules']);
        $this->assertFileExists(resource_path('documentation/videos/referrals.mp4'));
    }
}
