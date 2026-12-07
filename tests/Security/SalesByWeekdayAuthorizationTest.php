<?php

namespace Tests\Security;

use App\Enums\ApiErrorCodeEnum;
use App\Enums\RoleEnum;
use App\Enums\SubscriptionPlanEnum;
use App\Enums\WeekdayEnum;
use App\Models\BusinessConfigModel;
use App\Models\User;
use Carbon\Carbon;
use Tests\Concerns\BuildsWeekdaySales;
use Tests\TestCase;

/** Acceso y aislamiento de GET /api/admin/system/statistics/sales-by-weekday. */
class SalesByWeekdayAuthorizationTest extends TestCase
{
    use BuildsWeekdaySales;

    private const URL = '/api/admin/system/statistics/sales-by-weekday?from=2025-06-01&to=2025-06-30';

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

    private function employee(): User
    {
        return User::factory()->create([User::ROL_ID => RoleEnum::EMPLOYE->value, User::TENANT_ID => $this->tenantId()]);
    }

    public function test_requires_authentication(): void
    {
        $this->getJson(self::URL)->assertStatus(401);
    }

    public function test_role_with_view_statistics_can_access(): void
    {
        $this->grantPermission(RoleEnum::EMPLOYE, 'viewStatistics');

        $this->getJson(self::URL, $this->authHeaders($this->employee()))->assertStatus(200);
    }

    public function test_role_without_view_statistics_is_denied(): void
    {
        // Configurado con otro permiso, para no caer en el fallback a DEFAULTS.
        $this->grantPermission(RoleEnum::EMPLOYE, 'viewOrders');

        $this->getJson(self::URL, $this->authHeaders($this->employee()))->assertStatus(403);
    }

    public function test_expired_subscription_is_denied(): void
    {
        BusinessConfigModel::first()->update([
            BusinessConfigModel::IS_TEST => false,
            BusinessConfigModel::SUBSCRIPTION_PLAN => SubscriptionPlanEnum::Weekly->value,
            BusinessConfigModel::SUBSCRIPTION_EXPIRES_AT => now()->subMonths(2),
        ]);

        $this->getJson(self::URL, $this->authHeaders())
            ->assertStatus(403)
            ->assertJsonPath('code', ApiErrorCodeEnum::SubscriptionExpired->value);
    }

    public function test_never_includes_other_tenant_sales(): void
    {
        $this->sale('2025-06-02 10:00:00');
        $other = $this->otherTenant();
        $this->sale('2025-06-02 11:00:00', null, [], $other->id);
        $this->sale('2025-06-02 12:00:00', null, [], $other->id);

        $days = $this->getJson(self::URL, $this->authHeaders())->assertStatus(200)->json('data.days');

        $this->assertSame(1, $this->cellsByWeekday($days)[WeekdayEnum::MONDAY->value]['total_sales']);
    }

    public function test_denies_unauthorized_foreign_or_disabled_feature_branch(): void
    {
        $mine = $this->branch();
        $foreign = $this->branch($this->otherTenant()->id);

        // Sin multi_branch_enabled, ninguna sucursal se puede consultar.
        $this->getJson(self::URL.'&branch_id='.$mine->id, $this->authHeaders())->assertStatus(403);

        $this->enableMultiBranch();
        $this->getJson(self::URL.'&branch_id='.$mine->id, $this->authHeaders())->assertStatus(200);
        $this->getJson(self::URL.'&branch_id='.$foreign->id, $this->authHeaders())->assertStatus(403);

        // Un empleado sin esa sucursal asignada tampoco puede consultarla.
        $this->grantPermission(RoleEnum::EMPLOYE, 'viewStatistics');
        $this->getJson(self::URL.'&branch_id='.$mine->id, $this->authHeaders($this->employee()))->assertStatus(403);
    }
}
