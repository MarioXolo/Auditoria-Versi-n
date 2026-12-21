<?php

namespace Tests\Feature;

use App\Models\ActivityType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesActivities;
use Tests\TestCase;

/** Los tipos viejos escritos con «Otro…» que se quedaron en la lista común dejan de verse. */
class HideOldTypedActivityTypesTest extends TestCase
{
    use MakesActivities;
    use RefreshDatabase;

    public function test_old_unused_shared_types_are_hidden_from_everyone(): void
    {
        $ana = User::factory()->role('encargado')->create();
        $beto = User::factory()->role('encargado')->create();

        $viejo = ActivityType::create(['name' => 'Platica con Jacinto', 'active' => true]);
        $viejo->forceFill(['created_at' => '2026-11-11 13:33:50'])->save();
        $enUso = ActivityType::create(['name' => 'Reunión vecinal', 'active' => true]);
        $enUso->forceFill(['created_at' => '2026-11-10 09:00:00'])->save();
        $nuevoComun = ActivityType::create(['name' => 'Recorrido', 'active' => true]);
        $privado = ActivityType::create(['name' => 'Junta con Pedro', 'owner_id' => $ana->id, 'active' => true]);
        $privado->forceFill(['created_at' => '2026-11-11 10:00:00'])->save();

        $this->actingAs($ana)->post('/activities', $this->payload(['activity_type_id' => $enUso->id]))->assertSessionHasNoErrors();

        (require database_path('migrations/2026_12_21_000001_hide_old_typed_activity_types.php'))->up();

        $this->assertFalse($viejo->fresh()->active);
        $this->assertTrue($enUso->fresh()->active);
        $this->assertTrue($nuevoComun->fresh()->active);
        $this->assertTrue($privado->fresh()->active);
        $this->assertNotNull($viejo->fresh()); // no se borra

        // Beto ya no ve lo viejo ni lo privado de Ana; sí la lista común que se usa
        $this->actingAs($beto)->get('/activities/create')
            ->assertDontSee('Platica con Jacinto')->assertDontSee('Junta con Pedro')
            ->assertSee('Reunión vecinal')->assertSee('Recorrido');
        // Ana sigue viendo su tipo privado
        $this->actingAs($ana)->get('/activities/create')->assertSee('Junta con Pedro')->assertDontSee('Platica con Jacinto');
    }
}
