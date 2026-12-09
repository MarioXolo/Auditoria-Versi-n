<?php

namespace Tests\Feature;

use App\Models\AccessProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** El Organigrama solo lo ven el administrador y el puesto Coordinación (Juan Mena). */
class OrgChartOnlyCoordinationTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_and_coordination_see_the_org_chart(): void
    {
        $admin = User::factory()->role('admin')->create();
        $juan = User::factory()->role('gerente')->create(['name' => 'Juan Mena', 'area' => 'Coordinación']);
        $juanita = User::factory()->role('gerente')->create(['area' => 'Secretaría Técnica']);
        $enc = User::factory()->role('encargado')->create();
        $perfil = AccessProfile::create(['name' => 'Con organigrama', 'permisos' => ['organigrama' => ['ver', 'capturar']]]);
        $enc->update(['access_profile_id' => $perfil->id]);

        $this->actingAs($admin)->get('/organigrama')->assertOk();
        $this->actingAs($juan)->get('/organigrama')->assertOk();
        $this->actingAs($juan)->get('/dashboard')->assertSee('href="'.route('org.index').'"', false);

        foreach ([$juanita, $enc->fresh()] as $u) {
            $this->actingAs($u)->get('/organigrama')->assertForbidden();
            $this->actingAs($u)->post('/organigrama', ['nombre' => 'X', 'puesto' => 'Y'])->assertForbidden();
        }
        $this->actingAs($juanita)->get('/dashboard')->assertOk()->assertDontSee('href="'.route('org.index').'"', false);
    }
}
