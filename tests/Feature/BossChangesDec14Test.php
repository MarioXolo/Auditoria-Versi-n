<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Campaign;
use App\Models\OrgMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesActivities;
use Tests\TestCase;

/**
 * Cambios del 14 de diciembre: etiqueta bajo el nombre, organigramas de Coordinación General y
 * Territorial por separado, meta de 10,000 votos, «Asignar a» con el organigrama de Coordinación
 * General y «Asignado por Coordinador General / Coordinación Territorial».
 */
class BossChangesDec14Test extends TestCase
{
    use MakesActivities;
    use RefreshDatabase;

    public function test_label_under_the_name_follows_the_puesto_without_changing_permissions(): void
    {
        $cases = [
            ['admin', null, 'Administrador'],
            ['gerente', 'Coordinación', 'Coordinador'],
            ['gerente', 'Territorial', 'Gerente'],
            ['gerente', 'Secretaría Técnica', 'Secretaria Técnica'],
            ['gerente', 'Agenda del Presidente', 'Agenda'],
            ['encargado', null, 'Encargado'],
        ];
        foreach ($cases as [$role, $area, $label]) {
            $u = User::factory()->role($role)->create(['area' => $area]);
            $this->assertSame($label, $u->puestoLabel());
            $this->assertSame($role, $u->role->value); // el rol (permisos) no cambia
        }

        $juan = User::where('area', 'Coordinación')->first();
        $this->actingAs($juan)->get('/activities')->assertOk()->assertSee('Coordinador');
    }

    public function test_org_chart_is_loaded_and_split_in_general_and_territorial(): void
    {
        $this->assertSame(24, OrgMember::count());
        $eduardo = OrgMember::where('puesto', 'Coordinación Territorial')->firstOrFail();
        $this->assertTrue($eduardo->organigrama_aparte);
        $this->assertSame(12, $eduardo->subordinados()->count());

        // El general llega hasta Eduardo, sin su equipo
        $general = OrgMember::organigramaGeneral();
        $this->assertSame(12, $general->count());
        $this->assertTrue($general->contains('puesto', 'Coordinación Territorial'));
        $this->assertFalse($general->contains('puesto', 'Delegados'));

        // Juan lo ve (sin poder cambiarlo); Danna Paola (Agenda del Presidente) no
        $juan = User::factory()->role('gerente')->create(['name' => 'Juan Mena', 'area' => 'Coordinación']);
        $this->actingAs($juan)->get('/organigrama')->assertOk()->assertDontSee('+ Agregar persona');
        $danna = User::factory()->role('gerente')->create(['name' => 'Danna Paola', 'area' => 'Agenda del Presidente']);
        $this->actingAs($danna)->get('/organigrama')->assertRedirect(route('president.index'));
        $this->assertFalse($danna->puede('organigrama'));
        $admin = User::factory()->role('admin')->create();
        $this->actingAs($admin)->get('/organigrama')->assertOk()
            ->assertSee('Organigrama de Coordinación General')
            ->assertSee('Organigrama de Coordinación Territorial')
            ->assertSee('Ver su organigrama')
            ->assertSee('Gaby Aguilar');
    }

    public function test_existing_org_chart_is_replaced_by_the_file(): void
    {
        OrgMember::query()->update(['reporta_a_id' => null]);
        OrgMember::query()->delete();
        $jairo = OrgMember::create(['nombre' => 'Jairo Morales', 'puesto' => 'Candidato']);
        OrgMember::create(['nombre' => 'Karen', 'puesto' => 'Campaña de apoyo', 'reporta_a_id' => $jairo->id]);
        $juan = User::factory()->role('gerente')->create(['name' => 'Juan Mena', 'area' => 'Coordinación']);
        $usuarios = User::count();

        (require database_path('migrations/2026_12_14_000003_replace_org_chart_with_file.php'))->up();

        $this->assertSame(24, OrgMember::count());
        $this->assertFalse(OrgMember::where('nombre', 'Jairo Morales')->exists());
        $raiz = OrgMember::whereNull('reporta_a_id')->sole();
        $this->assertSame('Juan Mena', $raiz->nombre);
        $this->assertSame($juan->id, $raiz->user_id);
        $this->assertSame($usuarios, User::count()); // no se crean usuarios
    }

    public function test_vote_goal_can_be_fixed_at_10000(): void
    {
        $admin = User::factory()->role('admin')->create();
        $c = Campaign::create(['name' => 'Huimilpan 2027', 'municipality' => 'Huimilpan', 'listado_nominal' => 30000,
            'participacion' => 0.55, 'objetivo' => 0.5, 'colchon' => 0.1, 'votantes_por_promotor' => 10]);
        $this->assertEqualsWithDelta(9075, $c->metaConColchon(), 0.001);

        $c->update(['meta_fija' => 10000]);
        $this->assertEqualsWithDelta(10000, $c->fresh()->metaConColchon(), 0.001);
        $this->assertSame(1000, $c->fresh()->promotoresNecesarios());
        $this->actingAs($admin)->get("/campanas/{$c->id}")->assertSee('10,000')->assertSee('Meta: 10,000 votos');
    }

    public function test_juan_mena_assigns_to_his_whole_org_chart_and_signs_as_coordinador_general(): void
    {
        $juan = User::factory()->role('gerente')->create(['name' => 'Juan Mena', 'area' => 'Coordinación']);
        $legal = User::factory()->role('encargado')->create(['name' => 'Persona Legal']);
        OrgMember::where('puesto', 'Legal')->update(['user_id' => $legal->id, 'nombre' => 'Persona Legal']);
        $eduardo = User::factory()->role('gerente')->create(['name' => 'Eduardo', 'area' => 'Territorial']);
        OrgMember::where('puesto', 'Coordinación Territorial')->update(['user_id' => $eduardo->id]);

        // Toda la lista del organigrama de Coordinación General; quien no tiene cuenta, sin poder elegirse
        $this->actingAs($juan)->get('/activities/create')->assertOk()
            ->assertSee('Organigrama de Coordinación General')
            ->assertSee('Legal · Persona Legal')
            ->assertSee('Cuarto de Guerra · Por asignar (sin cuenta todavía)')
            ->assertSee('Coordinación Territorial · Eduardo');

        // Puede asignarle a Eduardo (gerente) porque está en su organigrama
        $this->actingAs($juan)->post('/activities', $this->payload(['assigned_to' => $eduardo->id]))->assertSessionHasNoErrors();
        $this->actingAs($juan)->post('/activities', $this->payload(['assigned_to' => $legal->id]))->assertSessionHasNoErrors();

        $a = Activity::where('assigned_to', $legal->id)->firstOrFail();
        $this->actingAs($legal)->get("/activities/{$a->id}")->assertSee('Asignado por Coordinador General')->assertDontSee('Juan Mena');
        $this->actingAs($juan)->get("/activities/{$a->id}")->assertSee('Juan Mena (Coordinador General)');

        // Otro gerente (Territorial) sigue asignando solo a encargados y firma como Coordinación Territorial
        $this->actingAs($eduardo)->post('/activities', $this->payload(['assigned_to' => $juan->id]))->assertSessionHasErrors('assigned_to');
        $this->actingAs($eduardo)->post('/activities', $this->payload(['assigned_to' => $legal->id]))->assertSessionHasNoErrors();
        $b = Activity::where('created_by', $eduardo->id)->firstOrFail();
        $this->actingAs($legal)->get("/activities/{$b->id}")->assertSee('Asignado por Coordinación Territorial');
    }
}
