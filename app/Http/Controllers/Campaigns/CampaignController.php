<?php

namespace App\Http\Controllers\Campaigns;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Services\CampaignMetrics;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Cuaderno Maestro de Campaña y su calculadora de «Meta de Votos». Solo administradores
 * y gerentes. El sistema lleva UN solo cuaderno: la entrada del menú abre directamente
 * el que existe y, si aún no hay, pide configurarlo una única vez.
 * Los porcentajes se capturan como 55 (= 55 %) y se guardan como fracción (0.55).
 */
class CampaignController extends Controller
{
    private const PERCENT_FIELDS = ['participacion', 'objetivo', 'colchon'];

    /** Módulo de permisos de cada burbuja (las que no aparecen son «cuaderno»). */
    public const MODULE_OF = [3 => 'votantes', 4 => 'promotores', 11 => 'estrategia', 12 => 'diad', 13 => 'apoyo', 14 => 'cuartos',
        15 => 'mensajes', 16 => 'estadisticas', 17 => 'cierre', 18 => 'sectores', 19 => 'organigrama', 20 => 'agenda'];

    /** Entrada del menú: abre el cuaderno, o su configuración inicial si aún no existe. */
    public function index(Request $request): RedirectResponse
    {
        abort_unless($request->user()->puedeVerCuaderno(), 403, 'Tu perfil no tiene acceso al Cuaderno Maestro.');
        $campaign = Campaign::current();
        abort_if(! $campaign && ! $request->user()->puede('cuaderno', 'capturar'), 404, 'El Cuaderno Maestro aún no se ha configurado.');

        return $campaign ? redirect()->route('campaigns.show', $campaign) : redirect()->route('campaigns.create');
    }

    public function create(): View|RedirectResponse
    {
        if ($campaign = Campaign::current()) {
            return redirect()->route('campaigns.show', $campaign);
        }

        return view('campaigns.create', ['campaign' => new Campaign([
            'listado_nominal' => 0, 'participacion' => 0.55, 'objetivo' => 0.5, 'colchon' => 0.1, 'votantes_por_promotor' => 10,
        ])]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($campaign = Campaign::current()) {
            return redirect()->route('campaigns.show', $campaign)->withErrors(['name' => 'El Cuaderno Maestro ya está configurado; solo se lleva uno.']);
        }

        $campaign = Campaign::create($this->validated($request) + ['created_by' => $request->user()->id]);

        return redirect()->route('campaigns.show', $campaign)
            ->with('status', 'Cuaderno Maestro listo. Entra a cada burbuja para ir llenándolo; puedes empezar por «2. Estructura Territorial».');
    }

    public function show(Campaign $campaign): View
    {
        abort_unless(auth()->user()->puedeVerCuaderno(), 403, 'Tu perfil no tiene acceso al Cuaderno Maestro.');

        $metrics = new CampaignMetrics($campaign);

        $summary = $metrics->summary();

        $steps = self::bubbles($campaign, $summary);
        $semaforo = (new \App\Services\CuadernoSemaforo($campaign))
            ->burbujas(collect($steps)->mapWithKeys(fn ($b) => [$b[0] => $b[4]])->all());

        return view('campaigns.show', [
            'semaforo' => $semaforo,
            'semaforoResumen' => \App\Services\CuadernoSemaforo::resumen($semaforo),
            'campaign' => $campaign,
            'summary' => $summary,
            'kpis' => $metrics->kpis()->take(3),
            'steps' => $steps,
        ]);
    }

    public function edit(Campaign $campaign): View
    {
        return view('campaigns.edit', [
            'campaign' => $campaign,
            'porSeccion' => (new CampaignMetrics($campaign))->sectionRows(),
        ]);
    }

    public function update(Request $request, Campaign $campaign): RedirectResponse
    {
        $campaign->update($this->validated($request));

        return redirect()->route('campaigns.show', $campaign)->with('status', 'Meta de votos actualizada.');
    }

    /**
     * Las hojas del cuaderno (1-10 del Excel, 11 Estrategia y 20 Agenda IEEQ) (mismo índice que el Excel) como burbujas:
     * [número, título, descripción, URL, ¿ya tiene información?, dato de avance].
     */
    public static function bubbles(Campaign $campaign, ?object $summary = null): array
    {
        $summary ??= (new CampaignMetrics($campaign))->summary();
        $n = fn ($v) => number_format($v);
        $count = fn (int $c, string $one, string $many) => $n($c).' '.($c === 1 ? $one : $many);
        $sheet = fn (string $key) => route('campaigns.sheets.index', [$campaign, $key]);
        $user = auth()->user();
        $actores = ! $user || $user->puedeVerActores() ? $campaign->actors()->count() : 0;
        $casillas = $campaign->pollingStations()->count();
        $tareas = $campaign->tasks()->count();
        $hechas = $campaign->tasks()->where('estatus', 'Hecho')->count();
        $logros = $campaign->achievements()->count();
        $kpis = $campaign->kpis()->where('valor', '>', 0)->count();
        $porLibro = $campaign->strategyRecords()->selectRaw('libro, count(*) as n')->groupBy('libro')->pluck('n', 'libro');
        $personas = \App\Models\OrgMember::count();
        $puntos = [];
        foreach (\App\Services\StrategyBooks::PUNTOS as $num => [$name, $desc]) {
            $total = collect(\App\Services\StrategyBooks::ofPunto($num))->keys()->sum(fn ($k) => $porLibro[$k] ?? 0)
                + ($num === 11 ? $casillas : 0);
            $puntos[] = [$num, $name, $desc, $num === 11 ? route('campaigns.strategy.hub', $campaign) : route('campaigns.strategy.punto', [$campaign, $num]), $total > 0, $count($total, 'registro', 'registros')];
        }
        $eventos = $campaign->strategyRecords()->where('es_evento', true)->count();
        $porReportar = $campaign->strategyRecords()->pendientesIeeq()->count();

        $all = [
            [1, 'Meta de Votos', 'Calculadora: define tu número objetivo y cuántos promotores necesitas. Empieza aquí.', route('campaigns.edit', $campaign), $campaign->listado_nominal > 0, 'Meta: '.$n(round($campaign->metaConColchon())).' votos'],
            [2, 'Estructura Territorial', 'Metas y avance por delegación.', route('campaigns.territories.index', $campaign), $summary->comunidades > 0, $count($summary->comunidades, 'comunidad', 'comunidades')],
            [3, 'Base de Votantes', 'El padrón nominal propio: votante por votante identificado.', route('campaigns.voters.index', $campaign), $summary->votantes > 0, $count($summary->votantes, 'votante', 'votantes')],
            [4, 'Padrón de Promotores', 'Tu ejército: quién es, a cuántos moviliza, avance.', route('campaigns.promoters.index', $campaign), $summary->promotores > 0, $count($summary->promotores, 'promotor', 'promotores')],
            [5, 'Mapeo de Actores', 'Liderazgos por comunidad: afines, neutrales, adversos.', $sheet('actores'), $actores > 0, $count($actores, 'actor', 'actores')],
            [6, 'Defensa del Voto', 'Control de representantes de casilla (RC) y generales (RG).', $sheet('defensa-del-voto'), $casillas > 0, $count($casillas, 'casilla', 'casillas')],
            [7, 'Presupuesto', 'Rubros vs. tope legal, gasto ejercido y disponible.', $sheet('presupuesto'), $campaign->tope_gastos > 0, $campaign->tope_gastos > 0 ? 'Tope: '.\App\Services\CampaignSheets::money($campaign->tope_gastos) : 'Falta el tope'],
            [8, 'Cronograma', 'Fases y tareas rumbo a la jornada.', $sheet('cronograma'), $tareas > 0, $tareas > 0 ? $n($hechas).' de '.$count($tareas, 'tarea hecha', 'tareas hechas') : '0 tareas'],
            [9, 'Tablero KPI', 'Seguimiento semanal de los indicadores clave.', route('campaigns.kpis.index', $campaign), $kpis > 0, 'Semáforo de indicadores'],
            [10, 'Logros Comunicables', 'Inventario de obra del gobierno, munición para el mensaje.', $sheet('logros'), $logros > 0, $count($logros, 'logro', 'logros')],
            ...$puntos,
            [19, 'Organigrama', 'Quién es quién, a quién reporta y alertas de servidores públicos.', route('org.index'), $personas > 0, $count($personas, 'persona', 'personas')],
            [20, 'Agenda IEEQ', 'Los eventos de los puntos 11, 13, 17 y 18 llegan solos; controla qué falta reportar.', route('campaigns.agenda.index', $campaign), $eventos > 0, $porReportar > 0 ? $count($porReportar, 'evento por reportar', 'eventos por reportar') : $count($eventos, 'evento', 'eventos')],
        ];

        // Punto 19: cada quien ve solo las burbujas de los módulos que su perfil le deja ver.
        // El Mapeo de Actores (5) además se oculta al puesto Territorial.
        return array_values(array_filter($all, fn ($b) => ! $user
            || ($user->puede(self::MODULE_OF[$b[0]] ?? 'cuaderno') && ($b[0] !== 5 || $user->puedeVerActores()))));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'municipality' => ['required', 'string', 'max:120'],
            'election_date' => ['nullable', 'date'],
            'listado_nominal' => ['required', 'integer', 'min:0', 'max:50000000'],
            'participacion' => ['required', 'numeric', 'min:0', 'max:100'],
            'objetivo' => ['required', 'numeric', 'min:0', 'max:100'],
            'colchon' => ['required', 'numeric', 'min:0', 'max:100'],
            'votantes_por_promotor' => ['required', 'integer', 'min:1', 'max:1000'],
            'meta_fija' => ['nullable', 'integer', 'min:1', 'max:50000000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [], [
            'name' => 'nombre', 'municipality' => 'municipio', 'election_date' => 'fecha de la elección',
            'listado_nominal' => 'listado nominal', 'participacion' => 'participación', 'objetivo' => '% objetivo',
            'colchon' => 'colchón', 'votantes_por_promotor' => 'votantes por promotor', 'meta_fija' => 'meta de votos fija', 'notes' => 'notas',
        ]);

        $data['meta_fija'] = filled($data['meta_fija'] ?? null) ? (int) $data['meta_fija'] : null;

        foreach (self::PERCENT_FIELDS as $field) {
            $data[$field] = round($data[$field] / 100, 4);
        }

        return $data;
    }
}
