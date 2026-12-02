<?php

namespace Tests\SuperAdmin;

use App\Enums\ActivityTypeEnum;
use App\Enums\BusinessTypeEnum;
use App\Enums\RoleEnum;
use App\Enums\SubscriptionPlanEnum;
use App\Enums\SubscriptionStatusEnum;
use App\Models\BusinessConfigModel;
use App\Models\PersonalAccessToken;
use App\Models\SubscriptionModel;
use App\Models\TenantActivityLogModel;
use App\Models\User;
use Carbon\Carbon;
use Tests\TestCase;

class TenantManagementTest extends TestCase
{
    private function superAdminHeaders(): array
    {
        $user = User::where('rol_id', RoleEnum::SUPERADMIN->value)->first();

        return $this->authHeaders($user);
    }

    private function tenantPayload(array $overrides = []): array
    {
        return array_merge([
            'slug' => 'nuevo-negocio-'.uniqid(),
            'business_name' => 'Negocio Test',
            'primary_color' => '#F59E0B',
            'sidebar_color' => '#1C1917',
            'font_color' => '#FFFFFF',
            'label_color' => '#1C1917',
            'admin_nombre' => 'Admin',
            'admin_apellido' => 'Test',
            'admin_email' => 'admin'.uniqid().'@test.com',
            'admin_usuario' => 'admin-'.uniqid(),
            'admin_password' => 'password123',
        ], $overrides);
    }

    // ── Index ─────────────────────────────────────────────────

    public function test_lista_tenants(): void
    {
        $this->getJson('/api/super-admin/tenant', $this->superAdminHeaders())
            ->assertStatus(206)
            ->assertJsonStructure(['current_page', 'data', 'total', 'per_page']);
    }

    public function test_lista_tenants_sin_autenticacion(): void
    {
        $this->getJson('/api/super-admin/tenant')->assertStatus(401);
    }

    public function test_lista_tenants_sin_rol_superadmin(): void
    {
        $this->getJson('/api/super-admin/tenant', $this->authHeaders())->assertStatus(403);
    }

    public function test_lista_tenants_filtra_solo_activos(): void
    {
        $activo = BusinessConfigModel::create([
            BusinessConfigModel::SLUG => 'activo-'.uniqid(),
            BusinessConfigModel::ACTIVO => true,
            BusinessConfigModel::IS_DEMO => false,
            BusinessConfigModel::BUSINESS_NAME => 'Negocio Activo',
        ]);
        $inactivo = BusinessConfigModel::create([
            BusinessConfigModel::SLUG => 'inactivo-'.uniqid(),
            BusinessConfigModel::ACTIVO => false,
            BusinessConfigModel::IS_DEMO => false,
            BusinessConfigModel::BUSINESS_NAME => 'Negocio Inactivo',
        ]);
        $demo = BusinessConfigModel::create([
            BusinessConfigModel::SLUG => 'demo-'.uniqid(),
            BusinessConfigModel::ACTIVO => true,
            BusinessConfigModel::IS_DEMO => true,
            BusinessConfigModel::BUSINESS_NAME => 'Negocio Demo',
        ]);

        $response = $this->getJson('/api/super-admin/tenant?status=active&limit=100', $this->superAdminHeaders())
            ->assertStatus(206);

        $ids = collect($response->json('data'))->pluck('id');

        $this->assertTrue($ids->contains($activo->id));
        $this->assertFalse($ids->contains($inactivo->id));
        $this->assertFalse($ids->contains($demo->id));
    }

    public function test_lista_tenants_oculta_de_pruebas_salvo_que_se_filtren(): void
    {
        $test = BusinessConfigModel::create([
            BusinessConfigModel::SLUG => 'pruebas-'.uniqid(),
            BusinessConfigModel::ACTIVO => true,
            BusinessConfigModel::IS_TEST => true,
            BusinessConfigModel::BUSINESS_NAME => 'Negocio Pruebas',
        ]);

        foreach (['status=active', 'status=all', ''] as $query) {
            $ids = collect($this->getJson("/api/super-admin/tenant?{$query}&limit=100", $this->superAdminHeaders())->json('data'))->pluck('id');
            $this->assertFalse($ids->contains($test->id), "visible con '{$query}'");
        }

        $ids = collect($this->getJson('/api/super-admin/tenant?is_test=1&limit=100', $this->superAdminHeaders())->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($test->id));
    }

    public function test_lista_tenants_status_todos_excluye_inactivos(): void
    {
        $activo = BusinessConfigModel::create([
            BusinessConfigModel::SLUG => 'activo-'.uniqid(),
            BusinessConfigModel::ACTIVO => true,
            BusinessConfigModel::IS_DEMO => false,
            BusinessConfigModel::BUSINESS_NAME => 'Negocio Activo',
        ]);
        $inactivo = BusinessConfigModel::create([
            BusinessConfigModel::SLUG => 'inactivo-'.uniqid(),
            BusinessConfigModel::ACTIVO => false,
            BusinessConfigModel::IS_DEMO => false,
            BusinessConfigModel::BUSINESS_NAME => 'Negocio Inactivo',
        ]);

        $response = $this->getJson('/api/super-admin/tenant?status=all&limit=100', $this->superAdminHeaders())
            ->assertStatus(206);

        $ids = collect($response->json('data'))->pluck('id');

        $this->assertTrue($ids->contains($activo->id));
        $this->assertFalse($ids->contains($inactivo->id));
    }

    public function test_lista_tenants_status_inactivos_los_muestra(): void
    {
        $inactivo = BusinessConfigModel::create([
            BusinessConfigModel::SLUG => 'inactivo-'.uniqid(),
            BusinessConfigModel::ACTIVO => false,
            BusinessConfigModel::IS_DEMO => false,
            BusinessConfigModel::BUSINESS_NAME => 'Negocio Inactivo',
        ]);

        $response = $this->getJson('/api/super-admin/tenant?status=inactive&limit=100', $this->superAdminHeaders())
            ->assertStatus(206);

        $ids = collect($response->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($inactivo->id));
    }

    public function test_lista_tenants_activos_excluye_eliminados(): void
    {
        $eliminado = BusinessConfigModel::create([
            BusinessConfigModel::SLUG => 'eliminado-'.uniqid(),
            BusinessConfigModel::ACTIVO => true,
            BusinessConfigModel::IS_DEMO => false,
            BusinessConfigModel::BUSINESS_NAME => 'Negocio Eliminado',
        ]);
        $eliminado->delete();

        $response = $this->getJson('/api/super-admin/tenant?status=active&limit=100', $this->superAdminHeaders())
            ->assertStatus(206);

        $ids = collect($response->json('data'))->pluck('id');
        $this->assertFalse($ids->contains($eliminado->id));
    }

    // ── Monitoreo de actividad (last_activity_at) ───────────────

    public function test_lista_tenants_incluye_last_activity_at(): void
    {
        $tenant = BusinessConfigModel::first();
        $recent = now()->subHour();

        TenantActivityLogModel::factory()->create([
            TenantActivityLogModel::TENANT_ID => $tenant->id,
            TenantActivityLogModel::CREATED_AT => now()->subDays(3),
        ]);
        TenantActivityLogModel::factory()->create([
            TenantActivityLogModel::TENANT_ID => $tenant->id,
            TenantActivityLogModel::CREATED_AT => $recent,
        ]);

        $response = $this->getJson('/api/super-admin/tenant?limit=100', $this->superAdminHeaders())
            ->assertStatus(206);

        $row = collect($response->json('data'))->firstWhere('id', $tenant->id);

        $this->assertNotNull($row['last_activity_at']);
        $this->assertSame($recent->toDateTimeString(), Carbon::parse($row['last_activity_at'])->toDateTimeString());
    }

    public function test_lista_tenants_last_activity_at_null_sin_actividad(): void
    {
        $tenant = BusinessConfigModel::create([
            BusinessConfigModel::SLUG => 'sin-actividad-'.uniqid(),
            BusinessConfigModel::ACTIVO => true,
            BusinessConfigModel::BUSINESS_NAME => 'Sin Actividad',
        ]);

        $response = $this->getJson('/api/super-admin/tenant?limit=100', $this->superAdminHeaders())
            ->assertStatus(206);

        $row = collect($response->json('data'))->firstWhere('id', $tenant->id);
        $this->assertNull($row['last_activity_at']);
    }

    public function test_muestra_tenant_incluye_last_activity_at_mas_reciente(): void
    {
        $tenant = BusinessConfigModel::first();
        $recent = now()->subHour();

        TenantActivityLogModel::factory()->create([
            TenantActivityLogModel::TENANT_ID => $tenant->id,
            TenantActivityLogModel::CREATED_AT => now()->subDays(5),
        ]);
        TenantActivityLogModel::factory()->create([
            TenantActivityLogModel::TENANT_ID => $tenant->id,
            TenantActivityLogModel::CREATED_AT => $recent,
        ]);

        $response = $this->getJson("/api/super-admin/tenant/{$tenant->id}", $this->superAdminHeaders())
            ->assertStatus(200);

        $this->assertSame(
            $recent->toDateTimeString(),
            Carbon::parse($response->json('data.last_activity_at'))->toDateTimeString()
        );
    }

    public function test_actividad_incluye_ventas_de_hoy_solo_sale_closed(): void
    {
        $tenant = BusinessConfigModel::first();
        $otherTenant = BusinessConfigModel::create([
            BusinessConfigModel::SLUG => 'otro-'.uniqid(),
            BusinessConfigModel::ACTIVO => true,
            BusinessConfigModel::BUSINESS_NAME => 'Otro',
        ]);

        $log = fn (int $tenantId, ActivityTypeEnum $type, $createdAt) => TenantActivityLogModel::factory()->create([
            TenantActivityLogModel::TENANT_ID => $tenantId,
            TenantActivityLogModel::TYPE => $type->value,
            TenantActivityLogModel::CREATED_AT => $createdAt,
        ]);

        $log($tenant->id, ActivityTypeEnum::SALE_CLOSED, now()->startOfDay()->addHours(10));
        $log($tenant->id, ActivityTypeEnum::SALE_CLOSED, now()->startOfDay()->addHours(10)->addMinutes(5));
        $log($tenant->id, ActivityTypeEnum::SALE_CLOSED, now()->startOfDay()->addHours(15));
        $log($tenant->id, ActivityTypeEnum::LOGIN, now()->startOfDay()->addHours(9));
        $log($tenant->id, ActivityTypeEnum::SALE_CLOSED, now()->subDay());
        $log($otherTenant->id, ActivityTypeEnum::SALE_CLOSED, now()->startOfDay()->addHours(10));

        $response = $this->getJson("/api/super-admin/tenant/{$tenant->id}/activity", $this->superAdminHeaders())
            ->assertStatus(200)
            ->assertJsonPath('data.today_sales.total', 3);

        $hourly = collect($response->json('data.today_sales.hourly'));
        $this->assertCount(24, $hourly);
        $this->assertSame(2, $hourly->firstWhere('hour', 10)['count']);
        $this->assertSame(1, $hourly->firstWhere('hour', 15)['count']);
        $this->assertSame(0, $hourly->firstWhere('hour', 9)['count']);
    }

    // ── Store ─────────────────────────────────────────────────

    public function test_crea_tenant(): void
    {
        $payload = $this->tenantPayload();

        $this->postJson('/api/super-admin/tenant', $payload, $this->superAdminHeaders())
            ->assertStatus(200)
            ->assertJsonPath('status', 'OK')
            ->assertJsonPath('data.business_name', 'Negocio Test')
            ->assertJsonPath('data.slug', $payload['slug']);

        $this->assertDatabaseHas('business_config', ['slug' => $payload['slug']]);
        $this->assertDatabaseHas('users', ['email' => $payload['admin_email']]);
    }

    public function test_crea_tenant_con_admin_usuario_repetido_de_otro_tenant(): void
    {
        // admin_usuario no se usa para login (eso es admin_email) — dos tenants distintos
        // deben poder usar "admin" como usuario de su administrador sin chocar entre sí.
        $this->postJson('/api/super-admin/tenant', $this->tenantPayload(['admin_usuario' => 'admin']), $this->superAdminHeaders())
            ->assertStatus(200);

        $this->postJson('/api/super-admin/tenant', $this->tenantPayload(['admin_usuario' => 'admin']), $this->superAdminHeaders())
            ->assertStatus(200);
    }

    public function test_crea_tenant_crea_suscripcion_mensual_inicial(): void
    {
        $payload = $this->tenantPayload();

        $response = $this->postJson('/api/super-admin/tenant', $payload, $this->superAdminHeaders())
            ->assertStatus(200);

        $tenantId = $response->json('data.id');
        $this->assertDatabaseHas('subscriptions', [
            'tenant_id' => $tenantId,
            'plan' => 'monthly',
        ]);
    }

    public function test_crea_tenant_con_periodo_de_prueba_del_plan_elegido(): void
    {
        $startsAt = Carbon::today();
        $response = $this->postJson('/api/super-admin/tenant', $this->tenantPayload([
            'plan' => SubscriptionPlanEnum::Biweekly->value,
            'is_trial' => true,
            'starts_at' => $startsAt->toDateString(),
        ]), $this->superAdminHeaders())->assertStatus(200);

        $tenantId = $response->json('data.id');
        $this->assertDatabaseHas('subscriptions', [
            'tenant_id' => $tenantId,
            'plan' => SubscriptionPlanEnum::Biweekly->value,
            'amount' => 0,
            'notes' => SubscriptionModel::TRIAL_NOTES,
        ]);
        $this->assertDatabaseHas('business_config', [
            'id' => $tenantId,
            'subscription_plan' => SubscriptionPlanEnum::Biweekly->value,
            'subscription_expires_at' => $startsAt->copy()->addWeeks(2)->startOfDay()->toDateTimeString(),
        ]);
    }

    public function test_crea_tenant_con_plan_pagado(): void
    {
        $startsAt = Carbon::today();
        $response = $this->postJson('/api/super-admin/tenant', $this->tenantPayload([
            'plan' => SubscriptionPlanEnum::Annual->value,
            'is_trial' => false,
            'amount' => 4500,
            'starts_at' => $startsAt->toDateString(),
        ]), $this->superAdminHeaders())->assertStatus(200);

        $tenantId = $response->json('data.id');
        $this->assertDatabaseHas('subscriptions', [
            'tenant_id' => $tenantId,
            'plan' => SubscriptionPlanEnum::Annual->value,
            'amount' => 4500,
            'notes' => SubscriptionModel::INITIAL_NOTES,
        ]);
        $this->assertDatabaseHas('business_config', [
            'id' => $tenantId,
            'subscription_expires_at' => $startsAt->copy()->addMonths(12)->startOfDay()->toDateTimeString(),
        ]);
    }

    public function test_crea_tenant_agrega_notas_al_registro_inicial(): void
    {
        $tenantId = $this->postJson('/api/super-admin/tenant', $this->tenantPayload([
            'is_trial' => true,
            'notes' => 'Acordado por WhatsApp',
        ]), $this->superAdminHeaders())->assertStatus(200)->json('data.id');

        $this->assertDatabaseHas('subscriptions', [
            'tenant_id' => $tenantId,
            'notes' => SubscriptionModel::TRIAL_NOTES.' — Acordado por WhatsApp',
        ]);
    }

    public function test_crea_tenant_plan_pagado_sin_monto_falla(): void
    {
        $this->postJson('/api/super-admin/tenant', $this->tenantPayload([
            'plan' => SubscriptionPlanEnum::Monthly->value,
            'is_trial' => false,
        ]), $this->superAdminHeaders())->assertStatus(400);
    }

    public function test_crea_tenant_con_plan_invalido_falla(): void
    {
        $this->postJson('/api/super-admin/tenant', $this->tenantPayload(['plan' => 'invalido']), $this->superAdminHeaders())
            ->assertStatus(400);
    }

    public function test_pago_posterior_a_prueba_deja_ambos_registros_en_historial(): void
    {
        $headers = $this->superAdminHeaders();
        $tenantId = $this->postJson('/api/super-admin/tenant', $this->tenantPayload([
            'plan' => SubscriptionPlanEnum::Weekly->value,
            'is_trial' => true,
        ]), $headers)->json('data.id');

        $this->postJson("/api/super-admin/subscription/{$tenantId}", [
            'plan' => SubscriptionPlanEnum::Monthly->value,
            'starts_at' => Carbon::today()->addWeek()->toDateString(),
            'amount' => 450,
        ], $this->superAdminHeaders())->assertStatus(200);

        $this->assertSame(2, SubscriptionModel::where(SubscriptionModel::TENANT_ID, $tenantId)->count());
    }

    public function test_crea_tenant_asigna_max_users_del_plan_inicial(): void
    {
        $payload = $this->tenantPayload();

        $response = $this->postJson('/api/super-admin/tenant', $payload, $this->superAdminHeaders())
            ->assertStatus(200);

        // Plan inicial es monthly → max_users = 4
        $this->assertDatabaseHas('business_config', [
            'id' => $response->json('data.id'),
            'max_users' => 4,
        ]);
    }

    public function test_no_crea_tenant_sin_slug(): void
    {
        $this->postJson('/api/super-admin/tenant', $this->tenantPayload(['slug' => '']), $this->superAdminHeaders())
            ->assertStatus(400);
    }

    public function test_no_crea_tenant_con_slug_duplicado(): void
    {
        $existing = BusinessConfigModel::first();

        $this->postJson('/api/super-admin/tenant', $this->tenantPayload(['slug' => $existing->slug]), $this->superAdminHeaders())
            ->assertStatus(400);
    }

    public function test_no_crea_tenant_sin_business_name(): void
    {
        $this->postJson('/api/super-admin/tenant', $this->tenantPayload(['business_name' => '']), $this->superAdminHeaders())
            ->assertStatus(400);
    }

    public function test_no_crea_tenant_sin_datos_admin(): void
    {
        $payload = $this->tenantPayload();
        unset($payload['admin_nombre'], $payload['admin_email'], $payload['admin_password']);

        $this->postJson('/api/super-admin/tenant', $payload, $this->superAdminHeaders())
            ->assertStatus(400);
    }

    public function test_no_crea_tenant_con_email_admin_duplicado(): void
    {
        $existing = User::where('rol_id', RoleEnum::ADMIN->value)->first();

        $this->postJson('/api/super-admin/tenant', $this->tenantPayload([
            'admin_email' => $existing->email,
        ]), $this->superAdminHeaders())
            ->assertStatus(400);
    }

    public function test_no_crea_tenant_sin_autenticacion(): void
    {
        $this->postJson('/api/super-admin/tenant', $this->tenantPayload())->assertStatus(401);
    }

    public function test_no_crea_tenant_sin_rol_superadmin(): void
    {
        $this->postJson('/api/super-admin/tenant', $this->tenantPayload(), $this->authHeaders())->assertStatus(403);
    }

    // ── Show ──────────────────────────────────────────────────

    public function test_muestra_tenant(): void
    {
        $tenant = BusinessConfigModel::first();

        $this->getJson("/api/super-admin/tenant/{$tenant->id}", $this->superAdminHeaders())
            ->assertStatus(200)
            ->assertJsonPath('status', 'OK')
            ->assertJsonPath('data.id', $tenant->id)
            ->assertJsonStructure(['data' => ['id', 'business_name', 'slug', 'activo', 'features']]);
    }

    public function test_muestra_tenant_inexistente(): void
    {
        $this->getJson('/api/super-admin/tenant/99999', $this->superAdminHeaders())
            ->assertStatus(404);
    }

    public function test_muestra_tenant_sin_autenticacion(): void
    {
        $tenant = BusinessConfigModel::first();
        $this->getJson("/api/super-admin/tenant/{$tenant->id}")->assertStatus(401);
    }

    public function test_active_users_count_cuenta_sesiones_no_cuentas_unicas(): void
    {
        // Reproduce el bug reportado: la MISMA cuenta logueada desde 2 dispositivos
        // debe contar como 2 sesiones activas, no como 1 (antes se agrupaba por
        // fila de `users`, ahora se cuenta por token/sesión de Sanctum).
        $tenant = BusinessConfigModel::first();
        $admin = User::where('rol_id', RoleEnum::ADMIN->value)->first();

        $tokenA = $admin->issueAccessToken();
        $tokenA->accessToken->forceFill([PersonalAccessToken::LAST_USED_AT => now()])->save();
        $tokenB = $admin->issueAccessToken();
        $tokenB->accessToken->forceFill([PersonalAccessToken::LAST_USED_AT => now()])->save();

        $this->getJson("/api/super-admin/tenant/{$tenant->id}", $this->superAdminHeaders())
            ->assertStatus(200)
            ->assertJsonPath('data.active_users_count', 2);
    }

    public function test_last_activity_at_no_aparece_desactualizado_con_usuarios_activos(): void
    {
        // Reproduce el bug reportado: un tenant con usuarios navegando activamente ahora mismo
        // (sesión Sanctum viva) pero sin un login/venta cerrada reciente en tenant_activity_logs
        // no debe mostrarse como "días sin actividad" — last_activity_at debe reflejar la sesión
        // activa, no solo los eventos de ActivityTypeEnum (LOGIN/SALE_CLOSED).
        $tenant = BusinessConfigModel::first();
        $admin = User::where('rol_id', RoleEnum::ADMIN->value)->first();

        TenantActivityLogModel::factory()->create([
            TenantActivityLogModel::TENANT_ID => $tenant->id,
            TenantActivityLogModel::CREATED_AT => now()->subDays(10),
        ]);

        $activeSession = $admin->issueAccessToken();
        $activeSession->accessToken->forceFill([PersonalAccessToken::LAST_USED_AT => now()])->save();

        $show = $this->getJson("/api/super-admin/tenant/{$tenant->id}", $this->superAdminHeaders())
            ->assertStatus(200)
            ->assertJsonPath('data.active_users_count', 1);

        $this->assertSame(
            now()->toDateTimeString(),
            Carbon::parse($show->json('data.last_activity_at'))->toDateTimeString()
        );

        $list = $this->getJson('/api/super-admin/tenant?limit=100', $this->superAdminHeaders())
            ->assertStatus(206);

        $row = collect($list->json('data'))->firstWhere('id', $tenant->id);
        $this->assertSame(
            now()->toDateTimeString(),
            Carbon::parse($row['last_activity_at'])->toDateTimeString()
        );
    }

    // ── Update ────────────────────────────────────────────────

    public function test_actualiza_tenant(): void
    {
        $tenant = BusinessConfigModel::first();

        $this->putJson("/api/super-admin/tenant/{$tenant->id}", [
            'slug' => $tenant->slug,
            'business_name' => 'Nombre Actualizado',
            'primary_color' => '#FF5733',
            'sidebar_color' => '#1C1917',
            'font_color' => '#FFFFFF',
            'label_color' => '#000000',
        ], $this->superAdminHeaders())
            ->assertStatus(200)
            ->assertJsonPath('status', 'OK')
            ->assertJsonPath('data.business_name', 'Nombre Actualizado');

        $this->assertDatabaseHas('business_config', ['id' => $tenant->id, 'business_name' => 'Nombre Actualizado']);
    }

    private function updatePayload(BusinessConfigModel $tenant, array $overrides = []): array
    {
        return array_merge([
            'slug' => $tenant->slug,
            'business_name' => 'Nombre Actualizado',
            'primary_color' => '#FF5733',
            'sidebar_color' => '#1C1917',
            'font_color' => '#FFFFFF',
            'label_color' => '#000000',
        ], $overrides);
    }

    public function test_crea_tenant_con_whatsapp(): void
    {
        $payload = $this->tenantPayload([BusinessConfigModel::WHATSAPP => '+52 312 111 2233']);

        $this->postJson('/api/super-admin/tenant', $payload, $this->superAdminHeaders())
            ->assertStatus(200);

        $this->assertDatabaseHas('business_config', [
            BusinessConfigModel::SLUG => $payload['slug'],
            BusinessConfigModel::WHATSAPP => '+52 312 111 2233',
        ]);
    }

    public function test_actualiza_whatsapp_del_tenant_y_lo_conserva_si_no_se_envia(): void
    {
        $payload = $this->tenantPayload();
        $id = $this->postJson('/api/super-admin/tenant', $payload, $this->superAdminHeaders())->json('data.id');

        $this->putJson("/api/super-admin/tenant/{$id}", [...$payload, BusinessConfigModel::WHATSAPP => '3121112233'], $this->superAdminHeaders())
            ->assertStatus(200);
        $this->putJson("/api/super-admin/tenant/{$id}", $payload, $this->superAdminHeaders())
            ->assertStatus(200);

        $this->assertSame('3121112233', BusinessConfigModel::find($id)->whatsapp);
    }

    public function test_no_crea_tenant_con_whatsapp_demasiado_largo(): void
    {
        $this->postJson('/api/super-admin/tenant', $this->tenantPayload([BusinessConfigModel::WHATSAPP => str_repeat('1', 31)]), $this->superAdminHeaders())
            ->assertStatus(400);
    }

    public function test_crea_tenant_de_pruebas_sin_suscripcion(): void
    {
        $response = $this->postJson('/api/super-admin/tenant', $this->tenantPayload([
            BusinessConfigModel::IS_TEST => true,
        ]), $this->superAdminHeaders())->assertStatus(200);

        $tenantId = $response->json('data.id');
        $this->assertDatabaseHas('business_config', ['id' => $tenantId, BusinessConfigModel::IS_TEST => true]);
        $this->assertDatabaseMissing('subscriptions', ['tenant_id' => $tenantId]);
        $this->assertSame(
            SubscriptionStatusEnum::Active->value,
            BusinessConfigModel::find($tenantId)->subscription_status,
        );
    }

    public function test_crea_tenant_no_puede_ser_de_pruebas_y_demo_a_la_vez(): void
    {
        $this->postJson('/api/super-admin/tenant', $this->tenantPayload([
            BusinessConfigModel::IS_TEST => true,
            BusinessConfigModel::IS_DEMO => true,
        ]), $this->superAdminHeaders())
            ->assertStatus(400)
            ->assertJsonPath('data.is_test.0', 'Un negocio de pruebas no puede ser también un cliente demo.');
    }

    public function test_actualiza_tenant_marcandolo_de_pruebas(): void
    {
        $tenant = BusinessConfigModel::first();

        $this->putJson("/api/super-admin/tenant/{$tenant->id}", $this->updatePayload($tenant, [
            BusinessConfigModel::IS_TEST => true,
        ]), $this->superAdminHeaders())->assertStatus(200);

        $this->assertDatabaseHas('business_config', ['id' => $tenant->id, BusinessConfigModel::IS_TEST => true]);
    }

    public function test_convertir_tenant_de_pruebas_en_cliente_exige_suscripcion(): void
    {
        $tenant = BusinessConfigModel::first();
        $tenant->update([
            BusinessConfigModel::IS_TEST => true,
            BusinessConfigModel::SUBSCRIPTION_PLAN => null,
            BusinessConfigModel::SUBSCRIPTION_EXPIRES_AT => null,
        ]);

        $this->putJson("/api/super-admin/tenant/{$tenant->id}", $this->updatePayload($tenant, [
            BusinessConfigModel::IS_TEST => false,
        ]), $this->superAdminHeaders())
            ->assertStatus(400)
            ->assertJsonValidationErrors(['plan', 'is_trial', 'starts_at'], 'data');

        $this->assertDatabaseHas('business_config', ['id' => $tenant->id, BusinessConfigModel::IS_TEST => true]);
    }

    public function test_convertir_tenant_de_pruebas_en_cliente_con_pago_exige_monto(): void
    {
        $tenant = BusinessConfigModel::first();
        $tenant->update([
            BusinessConfigModel::IS_TEST => true,
            BusinessConfigModel::SUBSCRIPTION_PLAN => null,
            BusinessConfigModel::SUBSCRIPTION_EXPIRES_AT => null,
        ]);

        $this->putJson("/api/super-admin/tenant/{$tenant->id}", $this->updatePayload($tenant, [
            BusinessConfigModel::IS_TEST => false,
            'plan' => SubscriptionPlanEnum::Monthly->value,
            'is_trial' => false,
            'starts_at' => Carbon::today()->toDateString(),
        ]), $this->superAdminHeaders())
            ->assertStatus(400);
    }

    public function test_convertir_tenant_de_pruebas_en_cliente_registra_su_suscripcion(): void
    {
        $tenant = BusinessConfigModel::first();
        $tenant->update([
            BusinessConfigModel::IS_TEST => true,
            BusinessConfigModel::SUBSCRIPTION_PLAN => null,
            BusinessConfigModel::SUBSCRIPTION_EXPIRES_AT => null,
        ]);
        $startsAt = Carbon::today();

        $this->putJson("/api/super-admin/tenant/{$tenant->id}", $this->updatePayload($tenant, [
            BusinessConfigModel::IS_TEST => false,
            'plan' => SubscriptionPlanEnum::Weekly->value,
            'is_trial' => true,
            'starts_at' => $startsAt->toDateString(),
        ]), $this->superAdminHeaders())->assertStatus(200);

        $tenant->refresh();
        $this->assertFalse($tenant->is_test);
        $this->assertSame(SubscriptionPlanEnum::Weekly->value, $tenant->subscription_plan);
        $this->assertSame(SubscriptionStatusEnum::Active->value, $tenant->subscription_status);
        $this->assertDatabaseHas('subscriptions', [
            'tenant_id' => $tenant->id,
            'plan' => SubscriptionPlanEnum::Weekly->value,
            'amount' => 0,
        ]);
    }

    public function test_convertir_tenant_de_pruebas_con_suscripcion_vigente_no_registra_otra(): void
    {
        $tenant = BusinessConfigModel::first();
        $tenant->update([
            BusinessConfigModel::IS_TEST => true,
            BusinessConfigModel::SUBSCRIPTION_PLAN => SubscriptionPlanEnum::Monthly->value,
            BusinessConfigModel::SUBSCRIPTION_EXPIRES_AT => Carbon::today()->addDays(10),
        ]);
        $before = SubscriptionModel::where('tenant_id', $tenant->id)->count();

        $this->putJson("/api/super-admin/tenant/{$tenant->id}", $this->updatePayload($tenant, [
            BusinessConfigModel::IS_TEST => false,
        ]), $this->superAdminHeaders())->assertStatus(200);

        $this->assertFalse($tenant->fresh()->is_test);
        $this->assertSame($before, SubscriptionModel::where('tenant_id', $tenant->id)->count());
    }

    public function test_convertir_tenant_de_pruebas_con_suscripcion_vencida_exige_una_nueva(): void
    {
        $tenant = BusinessConfigModel::first();
        $tenant->update([
            BusinessConfigModel::IS_TEST => true,
            BusinessConfigModel::SUBSCRIPTION_PLAN => SubscriptionPlanEnum::Monthly->value,
            BusinessConfigModel::SUBSCRIPTION_EXPIRES_AT => Carbon::today()->subDay(),
        ]);

        $this->putJson("/api/super-admin/tenant/{$tenant->id}", $this->updatePayload($tenant, [
            BusinessConfigModel::IS_TEST => false,
        ]), $this->superAdminHeaders())->assertStatus(400);
    }

    public function test_muestra_tenant_indica_si_tiene_suscripcion_vigente(): void
    {
        $tenant = BusinessConfigModel::first();

        $this->getJson("/api/super-admin/tenant/{$tenant->id}", $this->superAdminHeaders())
            ->assertStatus(200)
            ->assertJsonPath('data.has_current_subscription', true);

        $tenant->update([
            BusinessConfigModel::SUBSCRIPTION_PLAN => SubscriptionPlanEnum::Monthly->value,
            BusinessConfigModel::SUBSCRIPTION_EXPIRES_AT => Carbon::today()->subDay(),
        ]);

        $this->getJson("/api/super-admin/tenant/{$tenant->id}", $this->superAdminHeaders())
            ->assertJsonPath('data.has_current_subscription', false);
    }

    public function test_actualizar_tenant_normal_no_exige_ni_crea_suscripcion(): void
    {
        $tenant = BusinessConfigModel::first();
        $before = SubscriptionModel::where('tenant_id', $tenant->id)->count();

        $this->putJson("/api/super-admin/tenant/{$tenant->id}", $this->updatePayload($tenant), $this->superAdminHeaders())
            ->assertStatus(200);

        $this->assertSame($before, SubscriptionModel::where('tenant_id', $tenant->id)->count());
    }

    public function test_actualiza_tenant_sin_enviar_is_test_conserva_el_valor(): void
    {
        $tenant = BusinessConfigModel::first();
        $tenant->update([BusinessConfigModel::IS_TEST => true]);

        $this->putJson("/api/super-admin/tenant/{$tenant->id}", $this->updatePayload($tenant), $this->superAdminHeaders())
            ->assertStatus(200);

        $this->assertDatabaseHas('business_config', ['id' => $tenant->id, BusinessConfigModel::IS_TEST => true]);
    }

    public function test_actualiza_tenant_no_puede_ser_de_pruebas_y_demo_a_la_vez(): void
    {
        $tenant = BusinessConfigModel::first();

        $this->putJson("/api/super-admin/tenant/{$tenant->id}", $this->updatePayload($tenant, [
            BusinessConfigModel::IS_TEST => true,
            BusinessConfigModel::IS_DEMO => true,
        ]), $this->superAdminHeaders())
            ->assertStatus(400)
            ->assertJsonPath('data.is_test.0', 'Un negocio de pruebas no puede ser también un cliente demo.');
    }

    public function test_no_actualiza_tenant_desactivado(): void
    {
        $tenant = BusinessConfigModel::first();
        $originalName = $tenant->business_name;
        $tenant->update([BusinessConfigModel::ACTIVO => false]);

        $this->putJson("/api/super-admin/tenant/{$tenant->id}", $this->updatePayload($tenant), $this->superAdminHeaders())
            ->assertStatus(400)
            ->assertJsonPath('data.tenant.0', 'Reactiva el negocio para poder editar su información.');

        $this->assertDatabaseHas('business_config', ['id' => $tenant->id, 'business_name' => $originalName]);
    }

    public function test_actualiza_tenant_una_vez_reactivado(): void
    {
        $tenant = BusinessConfigModel::first();
        $tenant->update([BusinessConfigModel::ACTIVO => false]);
        $this->patchJson("/api/super-admin/tenant/{$tenant->id}/toggle", [], $this->superAdminHeaders())
            ->assertStatus(200);

        $this->putJson("/api/super-admin/tenant/{$tenant->id}", $this->updatePayload($tenant), $this->superAdminHeaders())
            ->assertStatus(200)
            ->assertJsonPath('data.business_name', 'Nombre Actualizado');
    }

    public function test_activa_impresion_bluetooth_del_tenant(): void
    {
        $tenant = BusinessConfigModel::first();
        $tenant->update([BusinessConfigModel::BLUETOOTH_PRINTING_ENABLED => false]);

        $this->putJson("/api/super-admin/tenant/{$tenant->id}", [
            'slug' => $tenant->slug,
            'business_name' => $tenant->business_name,
            'primary_color' => '#FF5733',
            'sidebar_color' => '#1C1917',
            'font_color' => '#FFFFFF',
            'label_color' => '#000000',
            'bluetooth_printing_enabled' => true,
        ], $this->superAdminHeaders())
            ->assertStatus(200)
            ->assertJsonPath('data.bluetooth_printing_enabled', true);

        $this->assertDatabaseHas('business_config', [
            'id' => $tenant->id,
            'bluetooth_printing_enabled' => true,
        ]);
    }

    public function test_activa_proveedores_y_empleados_del_tenant(): void
    {
        $tenant = BusinessConfigModel::first();
        $tenant->update([
            BusinessConfigModel::PURCHASES_ENABLED => false,
            BusinessConfigModel::EMPLOYEES_ENABLED => false,
        ]);

        $this->putJson("/api/super-admin/tenant/{$tenant->id}", [
            'slug' => $tenant->slug,
            'business_name' => $tenant->business_name,
            'primary_color' => '#F59E0B',
            'sidebar_color' => '#1C1917',
            'font_color' => '#FFFFFF',
            'label_color' => '#1C1917',
            'purchases_enabled' => true,
            'employees_enabled' => true,
        ], $this->superAdminHeaders())
            ->assertStatus(200)
            ->assertJsonPath('data.purchases_enabled', true)
            ->assertJsonPath('data.employees_enabled', true);

        $this->assertDatabaseHas('business_config', [
            'id' => $tenant->id,
            'purchases_enabled' => true,
            'employees_enabled' => true,
        ]);
    }

    public function test_activa_control_de_stock_del_tenant(): void
    {
        $tenant = BusinessConfigModel::first();
        $tenant->update([BusinessConfigModel::STOCK_ENABLED => false]);

        $this->putJson("/api/super-admin/tenant/{$tenant->id}", [
            'slug' => $tenant->slug,
            'business_name' => $tenant->business_name,
            'primary_color' => '#F59E0B',
            'sidebar_color' => '#1C1917',
            'font_color' => '#FFFFFF',
            'label_color' => '#1C1917',
            'stock_enabled' => true,
        ], $this->superAdminHeaders())
            ->assertStatus(200)
            ->assertJsonPath('data.stock_enabled', true);

        $this->assertDatabaseHas('business_config', [
            'id' => $tenant->id,
            'stock_enabled' => true,
        ]);
    }

    public function test_activa_clientes_del_tenant(): void
    {
        $tenant = BusinessConfigModel::first();
        $tenant->update([BusinessConfigModel::CUSTOMERS_ENABLED => false]);

        $this->putJson("/api/super-admin/tenant/{$tenant->id}", [
            'slug' => $tenant->slug,
            'business_name' => $tenant->business_name,
            'primary_color' => '#F59E0B',
            'sidebar_color' => '#1C1917',
            'font_color' => '#FFFFFF',
            'label_color' => '#1C1917',
            'customers_enabled' => true,
        ], $this->superAdminHeaders())
            ->assertStatus(200)
            ->assertJsonPath('data.customers_enabled', true);

        $this->assertDatabaseHas('business_config', [
            'id' => $tenant->id,
            'customers_enabled' => true,
        ]);
    }

    public function test_desactiva_clientes_del_tenant(): void
    {
        $tenant = BusinessConfigModel::first();
        $tenant->update([BusinessConfigModel::CUSTOMERS_ENABLED => true]);

        $this->putJson("/api/super-admin/tenant/{$tenant->id}", [
            'slug' => $tenant->slug,
            'business_name' => $tenant->business_name,
            'primary_color' => '#F59E0B',
            'sidebar_color' => '#1C1917',
            'font_color' => '#FFFFFF',
            'label_color' => '#1C1917',
            'customers_enabled' => false,
        ], $this->superAdminHeaders())
            ->assertStatus(200)
            ->assertJsonPath('data.customers_enabled', false);

        $this->assertDatabaseHas('business_config', [
            'id' => $tenant->id,
            'customers_enabled' => false,
        ]);
    }

    // En retail el módulo de clientes es obligatorio (apartados): no se puede deshabilitar.
    public function test_clientes_no_se_puede_desactivar_en_un_tenant_retail(): void
    {
        $tenant = BusinessConfigModel::first();
        $tenant->update([BusinessConfigModel::TIPO_NEGOCIO => BusinessTypeEnum::Retail->value]);

        $this->putJson("/api/super-admin/tenant/{$tenant->id}", [
            'slug' => $tenant->slug,
            'business_name' => $tenant->business_name,
            'primary_color' => '#F59E0B',
            'sidebar_color' => '#1C1917',
            'font_color' => '#FFFFFF',
            'label_color' => '#1C1917',
            'tipo_negocio' => BusinessTypeEnum::Retail->value,
            'customers_enabled' => false,
        ], $this->superAdminHeaders())
            ->assertStatus(200)
            ->assertJsonPath('data.customers_enabled', true);

        $this->assertDatabaseHas('business_config', ['id' => $tenant->id, 'customers_enabled' => true]);
    }

    public function test_cambiar_un_tenant_a_retail_activa_clientes(): void
    {
        $tenant = BusinessConfigModel::first();
        $tenant->update([BusinessConfigModel::CUSTOMERS_ENABLED => false]);

        $this->putJson("/api/super-admin/tenant/{$tenant->id}", [
            'slug' => $tenant->slug,
            'business_name' => $tenant->business_name,
            'primary_color' => '#F59E0B',
            'sidebar_color' => '#1C1917',
            'font_color' => '#FFFFFF',
            'label_color' => '#1C1917',
            'tipo_negocio' => BusinessTypeEnum::Retail->value,
            'customers_enabled' => false,
        ], $this->superAdminHeaders())->assertStatus(200);

        $this->assertDatabaseHas('business_config', ['id' => $tenant->id, 'customers_enabled' => true]);
    }

    public function test_clientes_sigue_siendo_opcional_en_los_demas_tipos_de_negocio(): void
    {
        $tenant = BusinessConfigModel::first();
        $tenant->update([BusinessConfigModel::TIPO_NEGOCIO => BusinessTypeEnum::Restaurante->value, BusinessConfigModel::CUSTOMERS_ENABLED => false]);

        $this->assertFalse($tenant->fresh()->customers_enabled);
    }

    public function test_customers_enabled_desactivado_por_default_al_crear_tenant(): void
    {
        $payload = $this->tenantPayload();

        $response = $this->postJson('/api/super-admin/tenant', $payload, $this->superAdminHeaders())
            ->assertStatus(200);

        $this->assertDatabaseHas('business_config', [
            'id' => $response->json('data.id'),
            'customers_enabled' => false,
        ]);
    }

    public function test_no_actualiza_tenant_con_slug_duplicado(): void
    {
        // Crear un segundo tenant para poder duplicar slug
        $payload = $this->tenantPayload(['slug' => 'slug-unico-'.uniqid()]);
        $response = $this->postJson('/api/super-admin/tenant', $payload, $this->superAdminHeaders());
        $newId = $response->json('data.id');

        $original = BusinessConfigModel::first();

        $this->putJson("/api/super-admin/tenant/{$newId}", [
            'slug' => $original->slug, // slug del primer tenant → duplicado
            'business_name' => 'Test',
            'primary_color' => '#FF5733',
            'sidebar_color' => '#1C1917',
            'font_color' => '#FFFFFF',
            'label_color' => '#000000',
        ], $this->superAdminHeaders())
            ->assertStatus(400);
    }

    public function test_actualiza_mismo_slug_no_falla_unique(): void
    {
        $tenant = BusinessConfigModel::first();

        $this->putJson("/api/super-admin/tenant/{$tenant->id}", [
            'slug' => $tenant->slug,
            'business_name' => $tenant->business_name,
            'primary_color' => '#F59E0B',
            'sidebar_color' => '#1C1917',
            'font_color' => '#FFFFFF',
            'label_color' => '#1C1917',
        ], $this->superAdminHeaders())
            ->assertStatus(200);
    }

    public function test_actualiza_max_users_del_tenant(): void
    {
        $payload = $this->tenantPayload();
        $id = $this->postJson('/api/super-admin/tenant', $payload, $this->superAdminHeaders())->json('data.id');

        $this->putJson("/api/super-admin/tenant/{$id}", [
            'slug' => $payload['slug'],
            'business_name' => 'Test',
            'primary_color' => '#F59E0B',
            'sidebar_color' => '#1C1917',
            'font_color' => '#FFFFFF',
            'label_color' => '#1C1917',
            'max_users' => 5,
        ], $this->superAdminHeaders())
            ->assertStatus(200);

        $this->assertDatabaseHas('business_config', ['id' => $id, 'max_users' => 5]);
    }

    public function test_actualiza_max_users_a_cualquier_valor_incluso_menor_al_conteo(): void
    {
        // El límite controla sesiones concurrentes, no cuentas — puede ser menor al número de cuentas
        $payload = $this->tenantPayload();
        $id = $this->postJson('/api/super-admin/tenant', $payload, $this->superAdminHeaders())->json('data.id');

        $tenant = BusinessConfigModel::find($id);
        User::factory()->count(3)->create([
            'rol_id' => RoleEnum::EMPLOYE->value,
            'tenant_id' => $tenant->id,
        ]);

        // 4 cuentas en total, límite fijado en 1 → debe aceptarse (controla sesiones, no cuentas)
        $this->putJson("/api/super-admin/tenant/{$id}", [
            'slug' => $payload['slug'],
            'business_name' => 'Test',
            'primary_color' => '#F59E0B',
            'sidebar_color' => '#1C1917',
            'font_color' => '#FFFFFF',
            'label_color' => '#1C1917',
            'max_users' => 1,
        ], $this->superAdminHeaders())
            ->assertStatus(200);

        $this->assertDatabaseHas('business_config', ['id' => $id, 'max_users' => 1]);
    }

    public function test_actualiza_monto_de_suscripcion_del_tenant(): void
    {
        $payload = $this->tenantPayload();
        $id = $this->postJson('/api/super-admin/tenant', $payload, $this->superAdminHeaders())->json('data.id');

        $this->putJson("/api/super-admin/tenant/{$id}", [
            'slug' => $payload['slug'],
            'business_name' => 'Test',
            'primary_color' => '#F59E0B',
            'sidebar_color' => '#1C1917',
            'font_color' => '#FFFFFF',
            'label_color' => '#1C1917',
            'subscription_amount' => 450.00,
        ], $this->superAdminHeaders())
            ->assertStatus(200);

        $this->assertDatabaseHas('business_config', ['id' => $id, 'subscription_amount' => 450.00]);
    }

    public function test_actualiza_monto_de_suscripcion_a_null(): void
    {
        $payload = $this->tenantPayload();
        $id = $this->postJson('/api/super-admin/tenant', $payload, $this->superAdminHeaders())->json('data.id');

        $this->putJson("/api/super-admin/tenant/{$id}", [
            'slug' => $payload['slug'],
            'business_name' => 'Test',
            'primary_color' => '#F59E0B',
            'sidebar_color' => '#1C1917',
            'font_color' => '#FFFFFF',
            'label_color' => '#1C1917',
            'subscription_amount' => 450.00,
        ], $this->superAdminHeaders());

        $this->putJson("/api/super-admin/tenant/{$id}", [
            'slug' => $payload['slug'],
            'business_name' => 'Test',
            'primary_color' => '#F59E0B',
            'sidebar_color' => '#1C1917',
            'font_color' => '#FFFFFF',
            'label_color' => '#1C1917',
            'subscription_amount' => null,
        ], $this->superAdminHeaders())
            ->assertStatus(200);

        $this->assertDatabaseHas('business_config', ['id' => $id, 'subscription_amount' => null]);
    }

    public function test_actualiza_tenant_sin_enviar_monto_no_lo_borra(): void
    {
        $payload = $this->tenantPayload();
        $id = $this->postJson('/api/super-admin/tenant', $payload, $this->superAdminHeaders())->json('data.id');

        $this->putJson("/api/super-admin/tenant/{$id}", [
            'slug' => $payload['slug'],
            'business_name' => 'Test',
            'primary_color' => '#F59E0B',
            'sidebar_color' => '#1C1917',
            'font_color' => '#FFFFFF',
            'label_color' => '#1C1917',
            'subscription_amount' => 450.00,
        ], $this->superAdminHeaders());

        // Actualiza otro campo sin incluir subscription_amount en el body
        $this->putJson("/api/super-admin/tenant/{$id}", [
            'slug' => $payload['slug'],
            'business_name' => 'Otro nombre',
            'primary_color' => '#F59E0B',
            'sidebar_color' => '#1C1917',
            'font_color' => '#FFFFFF',
            'label_color' => '#1C1917',
        ], $this->superAdminHeaders())
            ->assertStatus(200);

        $this->assertDatabaseHas('business_config', ['id' => $id, 'subscription_amount' => 450.00]);
    }

    public function test_no_actualiza_monto_de_suscripcion_negativo(): void
    {
        $tenant = BusinessConfigModel::first();

        $this->putJson("/api/super-admin/tenant/{$tenant->id}", [
            'slug' => $tenant->slug,
            'business_name' => 'Test',
            'primary_color' => '#F59E0B',
            'sidebar_color' => '#1C1917',
            'font_color' => '#FFFFFF',
            'label_color' => '#1C1917',
            'subscription_amount' => -10,
        ], $this->superAdminHeaders())
            ->assertStatus(400);
    }

    public function test_no_actualiza_sin_autenticacion(): void
    {
        $tenant = BusinessConfigModel::first();
        $this->putJson("/api/super-admin/tenant/{$tenant->id}", [])->assertStatus(401);
    }

    // ── Toggle ────────────────────────────────────────────────

    public function test_toggle_activo_del_tenant(): void
    {
        $tenant = BusinessConfigModel::first();
        $estadoOriginal = $tenant->activo;

        $this->patchJson("/api/super-admin/tenant/{$tenant->id}/toggle", [], $this->superAdminHeaders())
            ->assertStatus(200)
            ->assertJsonPath('status', 'OK')
            ->assertJsonPath('data.activo', ! $estadoOriginal);

        $this->assertDatabaseHas('business_config', ['id' => $tenant->id, 'activo' => ! $estadoOriginal]);
    }

    public function test_toggle_doble_regresa_al_estado_original(): void
    {
        $tenant = BusinessConfigModel::first();
        $estadoOriginal = $tenant->activo;

        $this->patchJson("/api/super-admin/tenant/{$tenant->id}/toggle", [], $this->superAdminHeaders());
        $this->patchJson("/api/super-admin/tenant/{$tenant->id}/toggle", [], $this->superAdminHeaders());

        $this->assertDatabaseHas('business_config', ['id' => $tenant->id, 'activo' => $estadoOriginal]);
    }

    public function test_toggle_sin_autenticacion(): void
    {
        $tenant = BusinessConfigModel::first();
        $this->patchJson("/api/super-admin/tenant/{$tenant->id}/toggle")->assertStatus(401);
    }

    // ── Delete ────────────────────────────────────────────────

    public function test_elimina_tenant_soft_delete(): void
    {
        $payload = $this->tenantPayload();
        $response = $this->postJson('/api/super-admin/tenant', $payload, $this->superAdminHeaders());
        $id = $response->json('data.id');

        $this->deleteJson("/api/super-admin/tenant/{$id}", [], $this->superAdminHeaders())
            ->assertStatus(200)
            ->assertJsonPath('status', 'OK');

        $this->assertSoftDeleted('business_config', ['id' => $id]);
    }

    public function test_elimina_sin_autenticacion(): void
    {
        $tenant = BusinessConfigModel::first();
        $this->deleteJson("/api/super-admin/tenant/{$tenant->id}")->assertStatus(401);
    }

    // ── Restore ───────────────────────────────────────────────

    public function test_restaura_tenant_eliminado(): void
    {
        $payload = $this->tenantPayload();
        $response = $this->postJson('/api/super-admin/tenant', $payload, $this->superAdminHeaders());
        $id = $response->json('data.id');

        $this->deleteJson("/api/super-admin/tenant/{$id}", [], $this->superAdminHeaders());

        $this->patchJson("/api/super-admin/tenant/{$id}/restore", [], $this->superAdminHeaders())
            ->assertStatus(200)
            ->assertJsonPath('status', 'OK');

        $this->assertDatabaseHas('business_config', ['id' => $id, 'deleted_at' => null]);
    }

    public function test_restaura_tenant_no_eliminado_falla(): void
    {
        $tenant = BusinessConfigModel::first();

        $this->patchJson("/api/super-admin/tenant/{$tenant->id}/restore", [], $this->superAdminHeaders())
            ->assertStatus(404);
    }

    // ── Clear demo data ───────────────────────────────────────

    public function test_limpia_datos_demo_de_tenant(): void
    {
        $tenant = BusinessConfigModel::first();

        $this->deleteJson("/api/super-admin/tenant/{$tenant->id}/demo-data", [], $this->superAdminHeaders())
            ->assertStatus(200)
            ->assertJsonPath('status', 'OK');
    }

    public function test_limpia_datos_demo_sin_autenticacion(): void
    {
        $tenant = BusinessConfigModel::first();
        $this->deleteJson("/api/super-admin/tenant/{$tenant->id}/demo-data")->assertStatus(401);
    }

    // ── Activity ──────────────────────────────────────────────

    public function test_actividad_del_tenant_agrega_por_dia_y_hora(): void
    {
        $tenant = BusinessConfigModel::first();

        TenantActivityLogModel::factory()->create([
            TenantActivityLogModel::TENANT_ID => $tenant->id,
            TenantActivityLogModel::CREATED_AT => now(),
        ]);
        TenantActivityLogModel::factory()->create([
            TenantActivityLogModel::TENANT_ID => $tenant->id,
            TenantActivityLogModel::CREATED_AT => now(),
        ]);
        TenantActivityLogModel::factory()->create([
            TenantActivityLogModel::TENANT_ID => $tenant->id,
            TenantActivityLogModel::CREATED_AT => now()->subDays(2),
        ]);

        $response = $this->getJson("/api/super-admin/tenant/{$tenant->id}/activity?days=7", $this->superAdminHeaders())
            ->assertStatus(200)
            ->assertJsonPath('status', 'OK')
            ->assertJsonStructure(['data' => ['daily' => [['date', 'count']], 'hourly' => [['hour', 'count']]]]);

        $daily = collect($response->json('data.daily'));
        $hourly = collect($response->json('data.hourly'));

        $this->assertCount(7, $daily);
        $this->assertCount(24, $hourly);
        $this->assertSame(2, $daily->firstWhere('date', now()->toDateString())['count']);
        $this->assertSame(1, $daily->firstWhere('date', now()->subDays(2)->toDateString())['count']);
        $this->assertSame(3, $hourly->sum('count'));
    }

    public function test_actividad_del_tenant_no_incluye_otro_tenant(): void
    {
        $tenant = BusinessConfigModel::first();
        $otherTenant = BusinessConfigModel::create([
            BusinessConfigModel::SLUG => 'otro-tenant-'.uniqid(),
            BusinessConfigModel::ACTIVO => true,
            BusinessConfigModel::BUSINESS_NAME => 'Otro negocio',
        ]);

        TenantActivityLogModel::factory()->create([TenantActivityLogModel::TENANT_ID => $otherTenant->id]);

        $response = $this->getJson("/api/super-admin/tenant/{$tenant->id}/activity", $this->superAdminHeaders())
            ->assertStatus(200);

        $total = collect($response->json('data.daily'))->sum('count');
        $this->assertSame(0, $total);
    }

    public function test_actividad_del_tenant_sin_autenticacion(): void
    {
        $tenant = BusinessConfigModel::first();
        $this->getJson("/api/super-admin/tenant/{$tenant->id}/activity")->assertStatus(401);
    }
}
