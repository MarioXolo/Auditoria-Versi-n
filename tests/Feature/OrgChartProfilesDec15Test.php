<?php

namespace Tests\Feature;

use App\Models\OrgMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cambios del 15 de diciembre (Lupita): Eduardo (Territorial) ve solo el organigrama de
 * Coordinación Territorial; Juan Mena (Coordinación) ve el general y el de Territorial se
 * despliega en el recuadro de Eduardo, sin repetirse abajo.
 */
class OrgChartProfilesDec15Test extends TestCase
{
    use RefreshDatabase;

    public function test_territorial_sees_only_his_own_org_chart(): void
    {
        $jefe = OrgMember::where('puesto', 'Coordinación Territorial')->firstOrFail();
        $eduardo = User::factory()->role('gerente')->create(['name' => 'Eduardo', 'area' => 'Territorial']);
        $jefe->update(['user_id' => $eduardo->id]);
        $fuera = OrgMember::organigramaGeneral()->reject(fn ($m) => $m->id === $jefe->id)->first();
        $dentro = $jefe->subordinados()->first();

        $this->actingAs($eduardo)->get('/organigrama')->assertOk()
            ->assertSee('Organigrama de Coordinación Territorial')
            ->assertDontSee('Organigrama de Coordinación General')
            ->assertDontSee('id="org-general"', false)
            ->assertSee($dentro->nombre)
            ->assertDontSee('id="p'.$fuera->id.'"', false)
            ->assertSee('13 personas');
    }

    public function test_coordinacion_sees_territorial_team_inside_eduardo_card_not_below(): void
    {
        $jefe = OrgMember::where('puesto', 'Coordinación Territorial')->firstOrFail();
        $juan = User::factory()->role('gerente')->create(['name' => 'Juan Mena', 'area' => 'Coordinación']);

        $this->actingAs($juan)->get('/organigrama')->assertOk()
            ->assertSee('Organigrama de Coordinación General')
            ->assertDontSee('id="org-'.$jefe->id.'"', false)
            ->assertDontSee('Ver su organigrama')
            ->assertSee('data-org-toggle="team-'.$jefe->id.'"', false)
            ->assertSee('id="team-'.$jefe->id.'"', false)
            ->assertSee('Ver organigrama de Coordinación Territorial')
            ->assertSee($jefe->subordinados()->first()->nombre);
    }

    public function test_admin_view_is_unchanged(): void
    {
        $jefe = OrgMember::where('puesto', 'Coordinación Territorial')->firstOrFail();
        $admin = User::factory()->role('admin')->create();

        $this->actingAs($admin)->get('/organigrama')->assertOk()
            ->assertSee('Organigrama de Coordinación General')
            ->assertSee('id="org-'.$jefe->id.'"', false)
            ->assertSee('Ver su organigrama');
    }
}
