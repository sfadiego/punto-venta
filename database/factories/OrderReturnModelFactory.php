<?php

namespace Database\Factories;

use App\Enums\ReturnReasonEnum;
use App\Models\OrderModel;
use App\Models\OrderReturnModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\OrderReturnModel>
 */
class OrderReturnModelFactory extends Factory
{
    protected $model = OrderReturnModel::class;

    public function definition(): array
    {
        return [
            OrderReturnModel::ORDER_ID => OrderModel::factory(),
            OrderReturnModel::REASON => ReturnReasonEnum::Other,
            OrderReturnModel::REFUND_AMOUNT => 0,
            // La devolución es del mismo negocio que su orden.
            OrderReturnModel::TENANT_ID => fn (array $attributes) => OrderModel::withoutGlobalScopes()->find($attributes[OrderReturnModel::ORDER_ID])->tenant_id,
        ];
    }
}
