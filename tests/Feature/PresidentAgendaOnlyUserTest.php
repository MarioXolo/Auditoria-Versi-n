<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\PresidentActivity;
use App\Models\PresidentActivityType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** El puesto «Agenda del Presidente» solo ve la Agenda del Presidente y solo asigna actividades ahí. */
class PresidentAgendaOnlyUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_agenda_user_only_reaches_the_president_agenda(): void
    {
        $dana = User::factory()->role('gerente')->create(['name' => 'Dana Paola', 'area' => 'Agenda del Presidente']);
        $otro = User::factory()->role('gerente')->create(['area' => 'Coordinación']);
        $enc = User::factory()->role('encargado')->create();
        $type = PresidentActivityType::create(['name' => 'Gira de trabajo', 'active' => true]);
        $community = Community::create(['name' => 'Huimilpan', 'active' => true]);

        // Entra directo a su agenda y el menú solo la muestra a ella
        $this->actingAs($dana)->get('/')->assertRedirect(route('president.index'));
        $this->actingAs($dana)->get('/agenda-presidente')->assertOk()
            ->assertSee('Agenda del Presidente')->assertDontSee('Cuaderno Maestro')->assertDontSee('Mi dashboard')
            ->assertDontSee('href="'.route('activities.index').'"', false)->assertDontSee('href="'.route('calendar.index').'"', false);
        $this->actingAs($dana)->get('/agenda-presidente/calendario')->assertOk();
        $this->actingAs($dana)->get('/perfil')->assertOk();

        // Asigna actividades en la agenda
        $this->actingAs($dana)->post('/agenda-presidente', [
            'activity_type_id' => $type->id, 'community_id' => $community->id, 'assigned_to' => $otro->id,
            'start_date' => '2026-12-01', 'end_date' => '2026-12-02', 'evidence_text' => 'Gira',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(1, PresidentActivity::count());

        // Todo lo demás: las páginas la regresan a su agenda y las acciones se rechazan
        foreach (['/dashboard', '/activities', '/activities/create', '/calendario', '/campanas', '/minutas', '/organigrama', '/users'] as $url) {
            $this->actingAs($dana)->get($url)->assertRedirect(route('president.index'));
        }
        $this->actingAs($dana)->post('/activities', ['assigned_to' => $enc->id])->assertForbidden();
        $this->actingAs($dana)->post('/minutas', [])->assertForbidden();

        // Los demás gerentes no cambian
        $this->actingAs($otro)->get('/dashboard')->assertOk();
        $this->actingAs($otro)->get('/activities')->assertOk();

        // Nadie le asigna actividades normales (no las podría ver)
        $admin = User::factory()->role('admin')->create();
        $this->assertNotContains($dana->id, $admin->assignableUsers()->pluck('id')->all());
    }
}
