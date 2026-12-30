<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\RutaElectoral;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Pedido del 29 de diciembre: la Ruta de la candidatura PEL 2026-2027 solo la ven Mario (administrador)
 * y Juan Mena. Es un permiso por usuario, no por rol.
 */
class RutaElectoralTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-29 12:00:00', config('app.timezone')));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_migration_grants_it_only_to_admins_and_juan_mena(): void
    {
        DB::table('users')->update(['ve_ruta_electoral' => false]);
        $admin = User::factory()->role('admin')->create(['name' => 'Admin']);
        $juan = User::factory()->role('gerente')->create(['name' => 'Juan Mena', 'area' => 'Coordinación']);
        $eduardo = User::factory()->role('gerente')->create(['name' => 'Eduardo', 'area' => 'Territorial']);
        $juanita = User::factory()->role('gerente')->create(['name' => 'Juanita', 'area' => 'Secretaría Técnica']);
        $encargado = User::factory()->role('encargado')->create(['name' => 'Juan Menados']);

        $migration = require database_path('migrations/2026_12_29_000001_add_ve_ruta_electoral_to_users.php');
        $migration->down();
        $migration->up();

        $this->assertTrue($admin->fresh()->veRutaElectoral());
        $this->assertTrue($juan->fresh()->veRutaElectoral());
        $this->assertFalse($eduardo->fresh()->veRutaElectoral());
        $this->assertFalse($juanita->fresh()->veRutaElectoral());
        $this->assertFalse($encargado->fresh()->veRutaElectoral());
    }

    public function test_users_with_permission_see_the_page_and_menu(): void
    {
        $admin = User::factory()->role('admin')->create(['ve_ruta_electoral' => true]);
        $juan = User::factory()->role('gerente')->create(['name' => 'Juan Mena', 'area' => 'Coordinación', 've_ruta_electoral' => true]);

        foreach ([$admin, $juan] as $user) {
            $this->actingAs($user)->get('/ruta-electoral')->assertOk()
                ->assertSee('La ruta en una sola vista')
                ->assertSee('Mes por mes')
                ->assertSee('Jornada electoral')
                ->assertSee('Veda electoral')
                // pedido del cliente: solo el calendario, sin obligaciones ni líneas rojas
                ->assertDontSee('Líneas rojas')
                ->assertDontSee('Lista de verificación');
            $this->actingAs($user)->get('/calendario')->assertOk()->assertSee(route('ruta.index'), false);
        }
    }

    public function test_everyone_else_gets_403_and_no_menu(): void
    {
        $otros = [
            User::factory()->role('gerente')->create(['area' => 'Coordinación']),
            User::factory()->role('gerente')->create(['area' => 'Territorial']),
            User::factory()->role('gerente')->create(['area' => 'Secretaría Técnica']),
            User::factory()->role('encargado')->create(),
            // permiso por usuario: un administrador sin la marca tampoco la ve
            User::factory()->role('admin')->create(),
        ];

        foreach ($otros as $user) {
            $this->actingAs($user)->get('/ruta-electoral')->assertForbidden();
            $this->actingAs($user)->get('/calendario?mes=2027-06')->assertOk()
                ->assertDontSee(route('ruta.index'), false)
                ->assertDontSee('Jornada electoral');
        }
    }

    public function test_inactive_user_with_mark_does_not_see_it(): void
    {
        $user = User::factory()->role('gerente')->create(['area' => 'Coordinación', 've_ruta_electoral' => true, 'active' => false]);

        $this->assertFalse($user->veRutaElectoral());
    }

    public function test_calendar_shows_the_electoral_dates_for_allowed_users(): void
    {
        $juan = User::factory()->role('gerente')->create(['area' => 'Coordinación', 've_ruta_electoral' => true]);

        $this->actingAs($juan)->get('/calendario?mes=2027-06')->assertOk()
            ->assertSee('Jornada electoral')
            ->assertSee('Veda electoral')
            ->assertSee('CAMPAÑA (45 días)');

        $this->actingAs($juan)->get('/calendario?mes=2027-01')->assertOk()
            ->assertSee('Topes de gasto (IEEQ)')
            ->assertSee('Precampaña')
            ->assertDontSee('Jornada electoral');
    }

    public function test_ruta_page_has_timeline_and_month_by_month_like_the_pdf(): void
    {
        $juan = User::factory()->role('gerente')->create(['area' => 'Coordinación', 've_ruta_electoral' => true]);

        $this->actingAs($juan)->get('/ruta-electoral')->assertOk()
            ->assertSeeInOrder(['La ruta en una sola vista', 'Topes de gasto (IEEQ)', '1–13 ene', 'Precampaña', '14 ene – 12 feb', 'Retiro de propaganda de campaña', 'hasta 6 jul'])
            ->assertSeeInOrder(['Mes por mes', 'Enero 2027', 'Febrero 2027', 'Marzo 2027', 'Abril 2027', 'Mayo 2027', 'Junio 2027', 'Julio 2027', 'Cómo leerlo']);

        $meses = RutaElectoral::mesPorMes();
        $dia = fn (int $mes, int $d) => collect($meses[$mes - 1]['semanas'])->flatten(1)->filter()->firstWhere('dia', $d);
        $this->assertSame('jornada', $dia(6, 6)['relleno']);
        $this->assertSame('veda', $dia(6, 4)['relleno']);
        $this->assertSame('campana', $dia(4, 19)['relleno']);
        $this->assertSame('retiro', $dia(2, 15)['relleno']);
        $this->assertTrue($dia(2, 15)['clave']);
        $this->assertSame('precampana', $dia(1, 20)['relleno']);
        $this->assertNull($dia(3, 8)['relleno']);
        $this->assertTrue($dia(3, 8)['clave']);
        // enero de 2027 empieza en viernes
        $this->assertSame([null, null, null, null], array_slice($meses[0]['semanas'][0], 0, 4));
        $this->assertSame('JORNADA', $meses[5]['etiquetas'][6]);
    }

    public function test_admin_can_give_and_take_the_permission_in_users(): void
    {
        $admin = User::factory()->role('admin')->create();
        $karla = User::factory()->role('gerente')->create(['area' => 'Secretaría Técnica']);
        $base = ['name' => $karla->name, 'email' => $karla->email, 'role' => 'gerente', 'area' => 'Secretaría Técnica', 'active' => '1'];

        $this->actingAs($admin)->put(route('users.update', $karla), $base + ['ve_ruta_electoral' => '1'])->assertRedirect();
        $this->assertTrue($karla->fresh()->veRutaElectoral());

        $this->actingAs($admin)->put(route('users.update', $karla), $base + ['ve_ruta_electoral' => '0'])->assertRedirect();
        $this->assertFalse($karla->fresh()->veRutaElectoral());
    }

    public function test_dates_match_the_pdf(): void
    {
        $f = collect(RutaElectoral::fechas())->keyBy('clave');

        $this->assertSame(['2027-01-14', '2027-02-12'], [$f['precampana']['inicio'], $f['precampana']['fin']]);
        $this->assertSame(['2027-04-07', '2027-04-11'], [$f['registro']['inicio'], $f['registro']['fin']]);
        $this->assertSame(['2027-04-19', '2027-06-02'], [$f['campana']['inicio'], $f['campana']['fin']]);
        $this->assertSame(['2027-06-03', '2027-06-05'], [$f['veda']['inicio'], $f['veda']['fin']]);
        $this->assertSame('2027-06-06', $f['jornada']['inicio']);
        $this->assertSame('2027-07-06', $f['retiro-campana']['inicio']);
        $this->assertCount(15, $f);

        // cada actividad sale en todos los días que dura
        $junio = RutaElectoral::porDia(\Carbon\CarbonImmutable::parse('2027-06-01'), \Carbon\CarbonImmutable::parse('2027-06-30'));
        $this->assertSame(['campana'], $junio['2027-06-02']->pluck('clave')->all());
        $this->assertSame(['veda'], $junio['2027-06-04']->pluck('clave')->all());
        $this->assertFalse($junio->has('2027-06-07'));
        $abril = RutaElectoral::porDia(\Carbon\CarbonImmutable::parse('2027-04-01'), \Carbon\CarbonImmutable::parse('2027-04-30'));
        $this->assertSame(['representantes', 'campana'], $abril['2027-04-25']->pluck('clave')->all());
        $this->assertSame('2027-02-15', $f['informe-precampana']['inicio']);
        $this->assertSame('2027-05-06', $f['informe-campana']['inicio']);
        $this->assertSame('2027-03-08', $f['separacion']['inicio']);
        // la campaña dura 45 días
        $this->assertSame(44, (int) Carbon::parse('2027-04-19')->diffInDays('2027-06-02'));
    }
}
