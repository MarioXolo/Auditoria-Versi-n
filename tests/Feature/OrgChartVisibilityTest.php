<?php

namespace Tests\Feature;

use App\Models\AccessProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * El Organigrama lo ven el administrador, Juan Mena (Coordinación), Eduardo (Territorial) y
 * Juanita (Secretaría Técnica). No lo ven Danna Paola (Agenda del Presidente) ni los usuarios de abajo.
 * Solo el administrador lo cambia.
 */
class OrgChartVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_who_sees_the_org_chart(): void
    {
        $admin = User::factory()->role('admin')->create();
        $this->actingAs($admin)->get('/organigrama')->assertOk()->assertSee('Agregar', false);
        $this->actingAs($admin)->get('/dashboard')->assertSee('href="'.route('org.index').'"', false);

        foreach (['Coordinación', 'Territorial', 'Secretaría Técnica'] as $area) {
            $u = User::factory()->role('gerente')->create(['area' => $area]);
            $this->actingAs($u)->get('/organigrama')->assertOk();
            $this->actingAs($u)->get('/dashboard')->assertSee('href="'.route('org.index').'"', false);
            $this->actingAs($u)->post('/organigrama', ['nombre' => 'X', 'puesto' => 'Y'])->assertForbidden();
        }

        $danna = User::factory()->role('gerente')->create(['area' => 'Agenda del Presidente']);
        $enc = User::factory()->role('encargado')->create();
        $perfil = AccessProfile::create(['name' => 'Con organigrama', 'permisos' => ['organigrama' => ['ver', 'capturar']]]);
        $enc->update(['access_profile_id' => $perfil->id]);

        // Danna Paola solo usa su agenda: la página la regresa ahí y su permiso dice que no
        $this->assertFalse($danna->puede('organigrama'));
        $this->actingAs($danna)->get('/organigrama')->assertRedirect(route('president.index'));
        $this->actingAs($danna)->post('/organigrama', ['nombre' => 'X', 'puesto' => 'Y'])->assertForbidden();

        $this->actingAs($enc->fresh())->get('/organigrama')->assertForbidden();
        $this->actingAs($enc->fresh())->post('/organigrama', ['nombre' => 'X', 'puesto' => 'Y'])->assertForbidden();
        $this->actingAs($enc->fresh())->get('/dashboard')->assertOk()->assertDontSee('href="'.route('org.index').'"', false);
    }
}
