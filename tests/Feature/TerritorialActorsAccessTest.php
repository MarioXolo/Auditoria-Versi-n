<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** El puesto Territorial no ve ni abre «5. Mapeo de Actores» (estructura de líderes políticos). */
class TerritorialActorsAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_territorial_cannot_see_or_open_the_actors_sheet(): void
    {
        $tecnica = User::factory()->role('gerente')->create(['area' => 'Secretaría Técnica']);
        $territorial = User::factory()->role('gerente')->create(['area' => 'Territorial']);
        $admin = User::factory()->role('admin')->create();

        $this->actingAs($tecnica)->post('/campanas', [
            'name' => 'Huimilpan 2027', 'municipality' => 'Huimilpan', 'listado_nominal' => 30000,
            'participacion' => 55, 'objetivo' => 50, 'colchon' => 10, 'votantes_por_promotor' => 10,
        ]);
        $c = Campaign::firstOrFail();
        $this->actingAs($tecnica)->post("/campanas/{$c->id}/actores", ['nombre' => 'Líder Secreto', 'postura' => 'Afín'])->assertSessionHasNoErrors();
        $actor = $c->actors()->firstOrFail();

        // Los demás gerentes y el admin sí la ven
        $this->actingAs($tecnica)->get("/campanas/{$c->id}")->assertOk()->assertSee('Mapeo de Actores');
        $this->actingAs($admin)->get("/campanas/{$c->id}/actores")->assertOk()->assertSee('Líder Secreto');

        // Territorial: sin burbuja y bloqueado en el servidor (ver, capturar, editar, borrar y exportar)
        $this->actingAs($territorial)->get("/campanas/{$c->id}")->assertForbidden(); // desde el 9/12 Territorial no entra al Cuaderno
        $this->actingAs($territorial)->get("/campanas/{$c->id}/actores")->assertForbidden();
        $this->actingAs($territorial)->get("/campanas/{$c->id}/actores/exportar")->assertForbidden();
        $this->actingAs($territorial)->post("/campanas/{$c->id}/actores", ['nombre' => 'X', 'postura' => 'Afín'])->assertForbidden();
        $this->actingAs($territorial)->put("/campanas/{$c->id}/actores/{$actor->id}", ['nombre' => 'X', 'postura' => 'Afín'])->assertForbidden();
        $this->actingAs($territorial)->delete("/campanas/{$c->id}/actores/{$actor->id}")->assertForbidden();
        $this->assertSame(1, $c->actors()->count());

        // Tampoco las demás hojas (Territorial no entra al Cuaderno)
        $this->actingAs($territorial)->get("/campanas/{$c->id}/cronograma")->assertForbidden();
    }
}
