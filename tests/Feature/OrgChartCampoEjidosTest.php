<?php

namespace Tests\Feature;

use App\Models\OrgMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Pedido del 21 de diciembre: «Campo» pasa a «Campo Ejidos» con Aidee / Edgar / Asociación Ganadera. */
class OrgChartCampoEjidosTest extends TestCase
{
    use RefreshDatabase;

    public function test_campo_is_now_campo_ejidos_in_territorial_chart(): void
    {
        $jefe = OrgMember::where('puesto', 'Coordinación Territorial')->firstOrFail();

        $this->assertFalse($jefe->subordinados()->where('puesto', 'Campo')->exists());
        $campo = $jefe->subordinados()->where('puesto', 'Campo Ejidos')->firstOrFail();
        $this->assertSame('Aidee / Edgar / Asociación Ganadera', $campo->nombre);
        $this->assertNull($campo->notas);
        $this->assertNull($campo->user_id);
        $this->assertSame(12, $jefe->subordinados()->count());
    }

    public function test_territorial_sees_campo_ejidos(): void
    {
        $jefe = OrgMember::where('puesto', 'Coordinación Territorial')->firstOrFail();
        $eduardo = User::factory()->role('gerente')->create(['name' => 'Eduardo', 'area' => 'Territorial']);
        $jefe->update(['user_id' => $eduardo->id]);

        $this->actingAs($eduardo)->get('/organigrama')->assertOk()
            ->assertSee('Campo Ejidos')
            ->assertSee('Aidee / Edgar / Asociación Ganadera');
    }
}
