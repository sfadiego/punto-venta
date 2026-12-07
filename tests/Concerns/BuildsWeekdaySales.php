<?php

namespace Tests\Concerns;

use App\Enums\MainOrderStatusEnum;
use App\Enums\OrderStatusEnum;
use App\Enums\RoleEnum;
use App\Enums\WeekdayEnum;
use App\Models\BranchModel;
use App\Models\BusinessConfigModel;
use App\Models\MainOrderReportModel;
use App\Models\OrderModel;
use App\Models\Permission;
use App\Models\RolePermission;
use App\Models\User;
use Carbon\CarbonInterface;

/** Ventas de prueba para el análisis por día de la semana (endpoint del cliente y del SuperAdmin). */
trait BuildsWeekdaySales
{
    private function tenantId(): int
    {
        return BusinessConfigModel::first()->id;
    }

    private function admin(): User
    {
        return User::where(User::ROL_ID, RoleEnum::ADMIN->value)->first();
    }

    private function grantPermission(RoleEnum $role, string $key): void
    {
        RolePermission::create([
            RolePermission::TENANT_ID => $this->tenantId(),
            RolePermission::ROLE_ID => $role->value,
            RolePermission::PERMISSION_ID => Permission::where(Permission::KEY, $key)->firstOrFail()->id,
        ]);
    }

    private function otherTenant(): BusinessConfigModel
    {
        return BusinessConfigModel::createDefault('other-tenant');
    }

    private function enableMultiBranch(?BusinessConfigModel $tenant = null): void
    {
        ($tenant ?? BusinessConfigModel::first())->update([BusinessConfigModel::MULTI_BRANCH_ENABLED => true]);
    }

    private function branch(?int $tenantId = null, bool $active = true): BranchModel
    {
        return BranchModel::factory()->create([
            BranchModel::TENANT_ID => $tenantId ?? $this->tenantId(),
            BranchModel::ACTIVE => $active,
        ]);
    }

    private function register(?int $branchId = null, ?int $tenantId = null): MainOrderReportModel
    {
        return MainOrderReportModel::factory()->create([
            MainOrderReportModel::ESTATUS_CAJA => MainOrderStatusEnum::OPEN->value,
            MainOrderReportModel::TENANT_ID => $tenantId ?? $this->tenantId(),
            MainOrderReportModel::BRANCH_ID => $branchId,
        ]);
    }

    /** Venta (orden cerrada por defecto) creada en `$createdAt`, dentro de la caja indicada. */
    private function sale(CarbonInterface|string $createdAt, ?int $registerId = null, array $overrides = [], ?int $tenantId = null): OrderModel
    {
        $tenantId ??= $this->tenantId();

        return OrderModel::factory()->create($overrides + [
            OrderModel::ESTATUS_PEDIDO_ID => OrderStatusEnum::CLOSED->value,
            OrderModel::SISTEMA_ID => $registerId ?? $this->register(null, $tenantId)->id,
            OrderModel::TENANT_ID => $tenantId,
            'created_at' => $createdAt,
        ]);
    }

    /** @return array<int, array<string, mixed>> Celdas indexadas por día ISO. */
    private function cellsByWeekday(array $days): array
    {
        return array_column($days, null, 'weekday');
    }

    private function mondayCell(array $days): array
    {
        return $this->cellsByWeekday($days)[WeekdayEnum::MONDAY->value];
    }
}
