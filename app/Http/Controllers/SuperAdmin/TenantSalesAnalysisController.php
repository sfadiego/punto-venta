<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SalesByWeekdayRequest;
use App\Models\BranchModel;
use App\Models\BusinessConfigModel;
use App\Models\Scopes\TenantScope;
use App\Services\SalesByWeekdayService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Response;

/** Análisis de ventas por día de la semana de un negocio, desde el panel de SuperAdmin. */
class TenantSalesAnalysisController extends Controller
{
    /** Un negocio eliminado responde 404 por el binding de `{tenant}`. */
    public function show(BusinessConfigModel $tenant, SalesByWeekdayRequest $request, SalesByWeekdayService $service): JsonResponse
    {
        $branchId = $request->integer('branch_id') ?: null;

        if ($branchId && ! $this->branchBelongsToTenant($tenant, $branchId)) {
            return Response::unauthorized();
        }

        return Response::success($service->analyze(
            $tenant->id,
            Carbon::parse($request->validated('from')),
            Carbon::parse($request->validated('to')),
            $branchId ? [$branchId] : null,
        ));
    }

    private function branchBelongsToTenant(BusinessConfigModel $tenant, int $branchId): bool
    {
        return $tenant->multi_branch_enabled
            && BranchModel::withoutGlobalScope(TenantScope::class)
                ->where(BranchModel::TENANT_ID, $tenant->id)
                ->whereKey($branchId)
                ->exists();
    }
}
