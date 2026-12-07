<?php

namespace Tests\SuperAdmin;

use App\Enums\RoleEnum;
use App\Enums\SubscriptionPlanEnum;
use App\Models\BusinessConfigModel;
use App\Models\User;
use Carbon\Carbon;
use Tests\Concerns\BuildsWeekdaySales;
use Tests\TestCase;

/** Análisis de ventas por día de la semana de un negocio, desde SuperAdmin. */
class TenantSalesAnalysisTest extends TestCase
{
    use BuildsWeekdaySales;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2025-07-15 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function superAdmin(): User
    {
        return User::where(User::ROL_ID, RoleEnum::SUPERADMIN->value)->first();
    }

    private function analysisUrl(BusinessConfigModel $tenant, string $extra = ''): string
    {
        return "/api/super-admin/tenant/{$tenant->id}/sales-by-weekday?from=2025-06-01&to=2025-06-30{$extra}";
    }

    private function mondaySales(BusinessConfigModel $tenant, string $extra = ''): int
    {
        $days = $this->getJson($this->analysisUrl($tenant, $extra), $this->authHeaders($this->superAdmin()))
            ->assertStatus(200)
            ->json('data.days');

        return $this->mondayCell($days)['total_sales'];
    }

    public function test_returns_only_selected_tenant_sales(): void
    {
        $other = $this->otherTenant();
        $this->sale('2025-06-02 10:00:00');
        $this->sale('2025-06-02 11:00:00', null, [], $other->id);
        $this->sale('2025-06-02 12:00:00', null, [], $other->id);
        $this->sale('2025-06-02 13:00:00', null, [], $other->id);

        $this->assertSame(1, $this->mondaySales(BusinessConfigModel::first()));
        $this->assertSame(3, $this->mondaySales($other));
    }

    public function test_ignores_soft_deleted_orders(): void
    {
        $this->sale('2025-06-02 10:00:00');
        $this->sale('2025-06-02 11:00:00')->delete();

        $this->assertSame(1, $this->mondaySales(BusinessConfigModel::first()));
    }

    public function test_allows_inactive_and_expired_tenants(): void
    {
        $tenant = $this->otherTenant();
        $tenant->update([
            BusinessConfigModel::ACTIVO => false,
            BusinessConfigModel::IS_TEST => false,
            BusinessConfigModel::SUBSCRIPTION_PLAN => SubscriptionPlanEnum::Weekly->value,
            BusinessConfigModel::SUBSCRIPTION_EXPIRES_AT => now()->subMonths(2),
        ]);
        $this->sale('2025-06-02 10:00:00', null, [], $tenant->id);

        $this->assertSame(1, $this->mondaySales($tenant));
    }

    public function test_returns_404_for_deleted_tenant(): void
    {
        $tenant = $this->otherTenant();
        $tenant->delete();

        $this->getJson($this->analysisUrl($tenant), $this->authHeaders($this->superAdmin()))->assertStatus(404);
    }

    public function test_denies_non_super_admin(): void
    {
        $tenant = BusinessConfigModel::first();

        $this->getJson($this->analysisUrl($tenant), $this->authHeaders($this->admin()))->assertStatus(403);
    }

    public function test_denies_branch_of_another_tenant_or_without_feature(): void
    {
        $tenant = BusinessConfigModel::first();
        $mine = $this->branch();
        $foreign = $this->branch($this->otherTenant()->id);

        // Sin multi_branch_enabled no se puede filtrar por sucursal.
        $this->getJson($this->analysisUrl($tenant, '&branch_id='.$mine->id), $this->authHeaders($this->superAdmin()))->assertStatus(403);

        $this->enableMultiBranch($tenant);
        $this->getJson($this->analysisUrl($tenant, '&branch_id='.$mine->id), $this->authHeaders($this->superAdmin()))->assertStatus(200);
        $this->getJson($this->analysisUrl($tenant, '&branch_id='.$foreign->id), $this->authHeaders($this->superAdmin()))->assertStatus(403);
    }
}
