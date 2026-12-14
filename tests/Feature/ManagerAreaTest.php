<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesActivities;
use Tests\TestCase;

/**
 * Debajo del administrador hay 4 puestos fijos. El encargado solo ve el puesto del gerente
 * que le asignó o le aprobó una actividad («Asignado por Coordinación Territorial», «Aprobada por Territorial»).
 */
class ManagerAreaTest extends TestCase
{
    use MakesActivities;
    use RefreshDatabase;

    public function test_encargado_sees_the_puesto_not_the_name(): void
    {
        $juanita = User::factory()->role('gerente')->create(['name' => 'Juanita Pérez', 'area' => 'Secretaría Técnica']);
        $enc = User::factory()->role('encargado')->create();
        $otro = User::factory()->role('encargado')->create();

        $this->actingAs($juanita)->post('/activities', $this->payload(['assigned_to' => $enc->id]))->assertRedirect();
        $a = Activity::firstOrFail();
        $this->actingAs($juanita)->post("/activities/{$a->id}/marcar", ['marca' => 'no_completada'])->assertRedirect();

        // El encargado: puesto, nunca el nombre
        $this->actingAs($enc)->get("/activities/{$a->id}")->assertOk()
            ->assertSee('Asignado por Secretaría Técnica')->assertSee('No completada · marcada por Secretaría Técnica')->assertDontSee('Juanita Pérez');
        $this->actingAs($enc)->get('/activities')->assertSee('Asignado por Secretaría Técnica')->assertDontSee('Juanita Pérez');

        // El gerente sí ve el nombre (y el puesto)
        $this->actingAs($juanita)->get("/activities/{$a->id}")->assertSee('Juanita Pérez (Secretaría Técnica)');

        // Los encargados siguen sin ver las actividades de otros
        $this->actingAs($otro)->get("/activities/{$a->id}")->assertForbidden();
    }

    public function test_approval_shows_the_puesto_to_the_encargado(): void
    {
        $eduardo = User::factory()->role('gerente')->create(['name' => 'Eduardo Ruiz', 'area' => 'Territorial']);
        $enc = User::factory()->role('encargado')->create();

        $this->actingAs($eduardo)->post('/activities', $this->payload(['assigned_to' => $enc->id]))->assertRedirect();
        $a = Activity::firstOrFail();
        $this->actingAs($eduardo)->post("/activities/{$a->id}/marcar", ['marca' => 'concluido'])->assertRedirect();

        $this->actingAs($enc)->get("/activities/{$a->id}")->assertOk()
            ->assertSee('Asignado por Coordinación Territorial')->assertSee('Aprobada por Territorial')->assertDontSee('Eduardo Ruiz');
        $this->actingAs($enc)->get('/activities')->assertSee('Aprobada por Territorial')->assertDontSee('Eduardo Ruiz');
        $this->actingAs($eduardo)->get("/activities/{$a->id}")->assertSee('Aprobada por ti');
    }

    public function test_puesto_is_required_and_must_be_one_of_the_four(): void
    {
        $this->assertSame(['Coordinación', 'Territorial', 'Secretaría Técnica', 'Agenda del Presidente'], User::PUESTOS);

        $admin = User::factory()->role('admin')->create();
        $base = ['name' => 'Eduardo', 'email' => 'eduardo@demo.test', 'role' => 'gerente', 'password' => 'secreto123', 'password_confirmation' => 'secreto123', 'active' => '1'];

        $this->actingAs($admin)->post('/users', $base)->assertSessionHasErrors('area');
        $this->actingAs($admin)->post('/users', $base + ['area' => 'Finanzas'])->assertSessionHasErrors('area');
        $this->actingAs($admin)->post('/users', $base + ['area' => 'Territorial'])->assertSessionHasNoErrors();
        $this->assertSame('Territorial', User::where('email', 'eduardo@demo.test')->value('area'));

        // Un encargado no lleva puesto
        $this->actingAs($admin)->post('/users', ['area' => 'Territorial', 'role' => 'encargado', 'email' => 'enc@demo.test'] + $base)->assertSessionHasNoErrors();
        $this->assertNull(User::where('email', 'enc@demo.test')->value('area'));

        $this->actingAs($admin)->get('/users/create')->assertOk()
            ->assertSee('Agenda del Presidente')->assertSee('Secretaría Técnica')->assertSee('Coordinación');
        $this->actingAs($admin)->get('/users')->assertSee('Territorial');
    }
}
