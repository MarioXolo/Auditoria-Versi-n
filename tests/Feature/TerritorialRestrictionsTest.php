<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** El puesto Territorial sigue siendo gerente, pero no ve Minutas, el Cuaderno Maestro ni la Agenda del Presidente. */
class TerritorialRestrictionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_territorial_keeps_manager_role_without_cuaderno_minutas_or_president_agenda(): void
    {
        $tecnica = User::factory()->role('gerente')->create(['area' => 'Secretaría Técnica']);
        $eduardo = User::factory()->role('gerente')->create(['name' => 'Eduardo', 'area' => 'Territorial']);
        $this->actingAs($tecnica)->post('/campanas', [
            'name' => 'Huimilpan 2027', 'municipality' => 'Huimilpan', 'listado_nominal' => 30000,
            'participacion' => 55, 'objetivo' => 50, 'colchon' => 10, 'votantes_por_promotor' => 10,
        ]);
        $c = Campaign::firstOrFail();

        // Sigue siendo gerente: dashboard, actividades y calendario
        $this->assertTrue($eduardo->fresh()->isGerente());
        $menu = $this->actingAs($eduardo)->get('/dashboard')->assertOk();
        $menu->assertDontSee('href="'.route('minutes.index').'"', false)
            ->assertDontSee('href="'.route('campaigns.index').'"', false)
            ->assertDontSee('href="'.route('president.index').'"', false);
        $this->actingAs($eduardo)->get('/activities')->assertOk();
        $this->actingAs($eduardo)->get('/calendario')->assertOk();

        // Bloqueado en el servidor
        foreach (['/minutas', '/minutas/create', '/campanas', "/campanas/{$c->id}", "/campanas/{$c->id}/cronograma",
            "/campanas/{$c->id}/votantes", "/campanas/{$c->id}/agenda-ieeq", '/agenda-presidente', '/agenda-presidente/calendario'] as $url) {
            $this->actingAs($eduardo)->get($url)->assertForbidden();
        }
        $this->actingAs($eduardo)->post('/agenda-presidente', [])->assertForbidden();

        // Ni con un perfil que lo permita
        $profile = \App\Models\AccessProfile::create(['name' => 'Todo', 'permisos' => ['minutas' => ['ver'], 'cuaderno' => ['ver']]]);
        $eduardo->update(['access_profile_id' => $profile->id]);
        $this->actingAs($eduardo->fresh())->get('/minutas')->assertForbidden();

        // Los demás gerentes siguen igual y ya no le pueden asignar actividades de la agenda
        $this->actingAs($tecnica)->get('/minutas')->assertOk();
        $this->actingAs($tecnica)->get('/agenda-presidente')->assertOk();
        $this->actingAs($tecnica)->get('/agenda-presidente/nueva')->assertOk()->assertDontSee('Eduardo');
    }
}
