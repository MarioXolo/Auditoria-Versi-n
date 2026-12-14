<?php

namespace App\Http\Controllers;

use App\Enums\ActivityStatus;
use App\Models\Activity;
use App\Models\ActivityType;
use App\Models\Community;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Services\PhotoStorage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ActivityController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $query = Activity::query()
            ->visibleTo($user)
            ->with(['assignee:id,name,role,folio_number', 'creator:id,name,role,area', 'type:id,name', 'community:id,name'])
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = trim((string) $request->string('q'));

                // «ID1.0012» o «1.12» buscan un folio exacto; «ID1» todo el equipo 1
                if (preg_match('/^(?:id)?\s*(\d{1,2})\.(\d+)$/i', $term, $m)) {
                    return $q->where('folio_group', (int) $m[1])->where('folio_seq', (int) $m[2]);
                }
                if (preg_match('/^id\s*(\d{1,2})$/i', $term, $m)) {
                    return $q->where('folio_group', (int) $m[1]);
                }

                return $q->where(fn ($w) => $w
                    ->where('folio', 'like', "%{$term}%")
                    ->orWhereHas('type', fn ($t) => $t->where('name', 'like', "%{$term}%"))
                    ->orWhereHas('community', fn ($c) => $c->where('name', 'like', "%{$term}%"))
                    ->orWhere('evidence_text', 'like', "%{$term}%"));
            })
            ->when($request->filled('activity_type_id'), fn ($q) => $q->where('activity_type_id', $request->integer('activity_type_id')))
            ->when($request->filled('community_id'), fn ($q) => $q->where('community_id', $request->integer('community_id')))
            ->when($request->filled('status'), function ($q) use ($request) {
                if ($request->input('status') === 'vencida') {
                    return $q->overdue();
                }
                if ($request->input('status') === 'sin_marcar') {
                    return $q->whereIn('status', [ActivityStatus::NoIniciado->value, ActivityStatus::EnProceso->value]);
                }

                return $q->where('status', $request->input('status'));
            })
            ->when($request->input('evidencia') === 'sin', fn ($q) => $q->whereNull('evidence_path')
                ->where(fn ($w) => $w->whereNull('evidence_text')->orWhere('evidence_text', '')))
            ->when($request->input('ubicacion') === 'alerta', fn ($q) => $q->withLocationAlert())
            ->when($request->filled('assigned_to'), fn ($q) => $q->where('assigned_to', $request->integer('assigned_to')))
            ->when($request->filled('team_id'), fn ($q) => $q->where('team_id', $request->integer('team_id')));

        $activities = $query
            ->orderByRaw("CASE WHEN status IN ('no_iniciado','en_proceso') THEN 0 WHEN status = 'no_completada' THEN 1 WHEN status = 'suspendida' THEN 2 ELSE 3 END")
            ->orderBy('end_date')
            ->orderBy('folio_group')
            ->orderBy('folio_seq')
            ->paginate(15)
            ->withQueryString();

        return view('activities.index', [
            'activities' => $activities,
            'people' => $user->canManageActivities() ? $this->visiblePeople($user) : collect(),
            'teams' => collect(),   // los equipos ya no se usan
            'statuses' => ActivityStatus::options(),
            'types' => ActivityType::filterableBy($user)->orderBy('name')->get(['id', 'name']),
            'communities' => Community::orderBy('name')->get(['id', 'name']),
            'canMarkAny' => true,
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Activity::class);

        return view('activities.create', $this->formData($request->user(), new Activity([
            'status' => ActivityStatus::NoIniciado->value,
            'assigned_to' => $request->integer('assigned_to') ?: null,
            'start_date' => today(),
        ])));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Activity::class);
        $user = $request->user();

        // El encargado solo se carga actividades a sí mismo
        if ($user->selfAssignOnly()) {
            $request->merge(['assigned_to' => $user->id]);
        }

        $data = $this->validated($request, $user);
        $data['created_by'] = $user->id;
        $data['team_id'] = null;   // ya no hay equipos: el folio va por encargado
        // Al crear se elige No iniciado, En proceso o Suspendida; Concluido y No completada solo los pone un superior
        $data['status'] = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(ActivityStatus::editableOptions()))],
        ], [], ['status' => 'estado'])['status'] ?? ActivityStatus::NoIniciado->value;

        if ($request->hasFile('evidence')) {
            $data['evidence_path'] = PhotoStorage::store($request->file('evidence'), 'evidencias');
        }

        $activity = Activity::create($data);

        $message = $user->selfAssignOnly()
            ? "Actividad {$activity->code} cargada. Un gerente la marcará cuando la revise."
            : "Actividad {$activity->code} creada y asignada.";

        return redirect()->route('activities.show', $activity)->with('status', $message);
    }

    public function show(Activity $activity): View
    {
        $this->authorize('view', $activity);
        $activity->load(['assignee', 'creator', 'team', 'marker', 'type', 'community', 'locationValidator']);

        return view('activities.show', ['activity' => $activity]);
    }

    public function edit(Request $request, Activity $activity): View
    {
        $this->authorize('update', $activity);

        return view('activities.edit', $this->formData($request->user(), $activity));
    }

    public function update(Request $request, Activity $activity): RedirectResponse
    {
        $this->authorize('update', $activity);

        $data = $this->validated($request, $request->user(), $activity);
        if ((int) $data['assigned_to'] !== $activity->assigned_to) {
            $data['team_id'] = null;
        }

        // A mano solo se elige No iniciado, En proceso o Suspendida; los otros dos se ponen con el checkbox
        $status = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(ActivityStatus::editableOptions()))],
        ])['status'] ?? null;

        if ($status && $status !== $activity->status->value) {
            $data['status'] = $status;
            $data['completed_at'] = null;
            $data['marked_by'] = null;
            $data['marked_at'] = null;
        }

        if ($request->hasFile('evidence')) {
            if ($activity->evidence_path) {
                PhotoStorage::delete($activity->evidence_path);
            }
            $data['evidence_path'] = PhotoStorage::store($request->file('evidence'), 'evidencias');
        } elseif ($request->boolean('remove_photo') && $activity->evidence_path) {
            PhotoStorage::delete($activity->evidence_path);
            $data['evidence_path'] = null;
        }

        $activity->fill($data)->save();

        return redirect()->route('activities.show', $activity)->with('status', 'Actividad actualizada.');
    }

    /**
     * Checkbox de un superior: ✓ Concluido (verde), ✗ No completada (rojo) o quitar la marca.
     */
    public function mark(Request $request, Activity $activity): RedirectResponse
    {
        $this->authorize('mark', $activity);

        $data = $request->validate([
            'marca' => ['required', 'in:concluido,no_completada,sin_marcar'],
            'mark_notes' => ['nullable', 'string', 'max:2000'],
        ], [], ['mark_notes' => 'comentario']);

        if ($data['marca'] !== 'concluido') {
            $this->authorize('markFailed', $activity);
        } elseif ($activity->locationBlocksSelfConclusion($request->user())) {
            return back()->withErrors(['marca' => 'Primero valida tu ubicación en el lugar; después podrás marcarla como Concluido.']);
        }

        if ($data['marca'] === 'sin_marcar') {
            $activity->status = ActivityStatus::EnProceso;
            $activity->completed_at = null;
            $activity->marked_by = null;
            $activity->marked_at = null;
            $activity->mark_notes = null;
            $message = 'Se quitó la marca; la actividad regresó a «En proceso».';
        } else {
            $activity->status = $data['marca'] === 'concluido' ? ActivityStatus::Concluido : ActivityStatus::NoCompletada;
            $activity->completed_at = $data['marca'] === 'concluido' ? now() : null;
            $activity->marked_by = $request->user()->id;
            $activity->marked_at = now();
            if ($request->has('mark_notes')) {
                $activity->mark_notes = $data['mark_notes'] ?? null;
            }
            $message = $data['marca'] === 'concluido'
                ? 'Actividad marcada como Concluido.'
                : 'Actividad marcada como No completada.';
        }

        $activity->save();

        return back()->with('status', $message);
    }

    /** Cambio rápido de estado manual; también lo usa el empleado asignado. */
    public function updateStatus(Request $request, Activity $activity): RedirectResponse
    {
        $this->authorize('changeStatus', $activity);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(ActivityStatus::editableOptions()))],
        ], [], ['status' => 'estado']);

        $activity->update(['status' => $data['status']]);

        return back()->with('status', 'Estado actualizado a «'.$activity->status->label().'».');
    }

    public function destroy(Activity $activity): RedirectResponse
    {
        $this->authorize('delete', $activity);

        if ($activity->evidence_path) {
            PhotoStorage::delete($activity->evidence_path);
        }

        $activity->delete();

        return redirect()->route('activities.index')->with('status', 'Actividad eliminada.');
    }

    /** Descarga protegida de la evidencia: solo quien puede ver la actividad. */
    public function evidence(Activity $activity): StreamedResponse
    {
        $this->authorize('view', $activity);

        abort_unless(PhotoStorage::exists($activity->evidence_path), 404);

        return PhotoStorage::response($activity->evidence_path);
    }

    // ---------- Auxiliares ----------

    private function validated(Request $request, User $user, ?Activity $activity = null): array
    {
        $assignableIds = $user->assignableUsers()->pluck('id')->all();

        // Al editar, conservar la persona, el tipo y la comunidad aunque ya no estén disponibles
        if ($activity) {
            $assignableIds[] = $activity->assigned_to;
        }

        $typeIds = ActivityType::active()->availableTo($user)->pluck('id')->push($activity?->activity_type_id)->filter()->all();
        $communityIds = Community::active()->pluck('id')->push($activity?->community_id)->filter()->all();

        // «otro» = escribirlo a mano; se agrega al catálogo al guardar
        $data = $request->validate([
            'activity_type_id' => ['required', Rule::in([...$typeIds, 'otro'])],
            'activity_type_new' => ['nullable', 'required_if:activity_type_id,otro', 'string', 'max:120'],
            'community_id' => ['required', Rule::in([...$communityIds, 'otro'])],
            'community_new' => ['nullable', 'required_if:community_id,otro', 'string', 'max:120'],
            'assigned_to' => ['required', 'integer', Rule::in($assignableIds)],
            'evidence' => ['nullable', 'file', 'max:10240', 'mimes:jpg,jpeg,png,webp,heic,heif'],
            'evidence_text' => ['nullable', 'string', 'max:5000'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ], [
            'assigned_to.in' => 'No puedes asignar actividades a esa persona.',
            'activity_type_id.in' => 'Elige un tipo de actividad de la lista o escribe uno nuevo.',
            'community_id.in' => 'Elige una comunidad de la lista o escribe una nueva.',
            'activity_type_new.required_if' => 'Escribe el tipo de actividad.',
            'community_new.required_if' => 'Escribe el nombre de la comunidad.',
            'evidence.mimes' => 'La evidencia debe ser una fotografía (JPG, PNG, WEBP o HEIC).',
            'end_date.after_or_equal' => 'La fecha de fin no puede ser anterior a la de inicio.',
        ], [
            'activity_type_id' => 'tipo de actividad',
            'community_id' => 'comunidad',
            'activity_type_new' => 'nuevo tipo de actividad',
            'community_new' => 'nueva comunidad',
            'assigned_to' => 'persona asignada',
            'evidence' => 'fotografía',
            'evidence_text' => 'evidencia en texto',
            'start_date' => 'fecha de inicio',
            'end_date' => 'fecha de fin',
        ]);

        $data['activity_type_id'] = $this->typeId($user, $data['activity_type_id'], $data['activity_type_new'] ?? null);
        $data['community_id'] = $this->catalogId(Community::class, $data['community_id'], $data['community_new'] ?? null);

        unset($data['evidence'], $data['activity_type_new'], $data['community_new']);

        return $data + $this->destination($request, $user, $activity);
    }

    /**
     * Lugar al que hay que acudir (opcional). Lo define quien crea la actividad; después,
     * el encargado ya no lo puede mover: solo gerentes y administradores.
     */
    private function destination(Request $request, User $user, ?Activity $activity): array
    {
        if ($activity && $user->selfAssignOnly()) {
            return [];
        }

        $v = $request->validate([
            'requiere_ubicacion' => ['nullable', 'boolean'],
            'destino_lat' => ['nullable', 'required_if:requiere_ubicacion,1', 'numeric', 'between:-90,90'],
            'destino_lng' => ['nullable', 'required_if:requiere_ubicacion,1', 'numeric', 'between:-180,180'],
            'destino_radio' => ['nullable', 'integer', 'min:50', 'max:20000'],
            'destino_nombre' => ['nullable', 'string', 'max:150'],
        ], [
            'destino_lat.required_if' => 'Marca en el mapa el lugar al que hay que acudir.',
            'destino_lng.required_if' => 'Marca en el mapa el lugar al que hay que acudir.',
        ], ['destino_radio' => 'radio permitido', 'destino_nombre' => 'nombre del lugar']);

        if (! $request->boolean('requiere_ubicacion')) {
            return ['requiere_ubicacion' => false, 'destino_lat' => null, 'destino_lng' => null, 'destino_nombre' => null];
        }

        // El encargado no elige el punto a mano: solo con el GPS de su celular, y con buena señal
        if ($user->selfAssignOnly()) {
            $p = $request->validate([
                'destino_precision' => ['required', 'numeric', 'min:0', 'max:'.Activity::PRECISION_MAXIMA],
            ], [
                'destino_precision.required' => 'Usa el botón «Usar mi ubicación actual» para fijar el lugar.',
                'destino_precision.max' => 'La señal de GPS es muy imprecisa (±:input m). Sal a un lugar abierto, espera unos segundos y vuelve a tocar «Usar mi ubicación actual».',
            ]);
        }

        $data = [
            'requiere_ubicacion' => true,
            'destino_lat' => round((float) $v['destino_lat'], 7),
            'destino_lng' => round((float) $v['destino_lng'], 7),
            'destino_radio' => (int) ($v['destino_radio'] ?? 300),
            'destino_nombre' => filled($v['destino_nombre'] ?? null) ? trim($v['destino_nombre']) : null,
        ];

        // Si cambió el destino, la validación anterior ya no aplica a ese punto: se recalcula la distancia
        if ($activity?->ubicacion_at) {
            $data['ubicacion_distancia'] = Activity::distanceMeters($data['destino_lat'], $data['destino_lng'], $activity->ubicacion_lat, $activity->ubicacion_lng);
        }

        return $data;
    }

    /**
     * Un administrador o gerente da por buena la ubicación sin GPS (no necesita estar cerca)
     * y deja el motivo. Sirve también para actividades ya concluidas.
     */
    public function validateLocationManually(Request $request, Activity $activity): RedirectResponse
    {
        abort_unless($request->user()->seesEverything(), 403);

        if (! $activity->requiere_ubicacion || $activity->destino_lat === null) {
            return back()->withErrors(['ubicacion' => 'Esta actividad no requiere validar ubicación.']);
        }

        $v = $request->validate([
            'ubicacion_nota' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'ubicacion_nota.required' => 'Escribe por qué validas la ubicación a mano (por ejemplo, cómo confirmaste que estuvo ahí).',
            'ubicacion_nota.min' => 'Escribe un motivo un poco más claro (al menos 5 letras).',
        ]);

        $activity->forceFill([
            'ubicacion_validada_por' => $request->user()->id,
            'ubicacion_validada_at' => now(),
            'ubicacion_nota' => trim($v['ubicacion_nota']),
        ])->save();

        return back()->with('status', 'Ubicación validada a mano. La actividad ya no está en alerta.');
    }

    /** Quita una validación manual: la actividad vuelve a quedar en alerta si no tiene GPS válido. */
    public function revokeManualLocation(Request $request, Activity $activity): RedirectResponse
    {
        abort_unless($request->user()->seesEverything(), 403);

        $activity->forceFill(['ubicacion_validada_por' => null, 'ubicacion_validada_at' => null, 'ubicacion_nota' => null])->save();

        return back()->with('status', 'Se quitó la validación manual de la ubicación.');
    }

    /** El encargado asignado valida, con el GPS del celular, que está en el lugar. */
    public function validateLocation(Request $request, Activity $activity): RedirectResponse
    {
        abort_unless($activity->assigned_to === $request->user()->id, 403);

        if (! $activity->requiere_ubicacion || $activity->destino_lat === null) {
            return back()->withErrors(['ubicacion' => 'Esta actividad no requiere validar ubicación.']);
        }
        if ($activity->status->isMarked()) {
            return back()->withErrors(['ubicacion' => 'La actividad ya fue revisada; ya no se puede validar la ubicación.']);
        }

        $v = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'precision' => ['required', 'numeric', 'min:0'],
        ], ['lat.required' => 'No se recibió la ubicación del celular. Permite el acceso a la ubicación e inténtalo de nuevo.']);

        if ((float) $v['precision'] > Activity::PRECISION_MAXIMA) {
            return back()->withErrors(['ubicacion' => 'La señal de GPS es muy imprecisa (±'.round($v['precision']).' m). Sal a un lugar abierto, espera unos segundos e inténtalo otra vez.']);
        }

        $distance = Activity::distanceMeters($activity->destino_lat, $activity->destino_lng, (float) $v['lat'], (float) $v['lng']);
        $activity->forceFill([
            'ubicacion_lat' => round((float) $v['lat'], 7),
            'ubicacion_lng' => round((float) $v['lng'], 7),
            'ubicacion_precision' => (int) round($v['precision']),
            'ubicacion_distancia' => $distance,
            'ubicacion_at' => now(),
            // Si ya la valida él con GPS, la validación manual deja de aplicar
            'ubicacion_validada_por' => null,
            'ubicacion_validada_at' => null,
            'ubicacion_nota' => null,
        ])->save();

        return back()->with('status', $activity->locationStatus() === 'verificada'
            ? "Ubicación verificada: estás a {$distance} m del lugar."
            : 'Quedó registrada tu ubicación, pero estás fuera del lugar ('.$activity->locationLabel().'). La actividad queda en alerta.');
    }

    /**
     * Id del catálogo: el elegido de la lista o el escrito a mano. Lo escrito se busca
     * sin distinguir mayúsculas para no duplicar; si no existe, se agrega al catálogo.
     *
     * @param  class-string<ActivityType|Community>  $model
     */
    /**
     * Tipo de actividad: si se escribe uno nuevo con «Otro…» queda privado de quien lo escribió
     * (no se agrega a la lista de los demás). Si ya existe en la lista común o en los suyos, se reutiliza.
     */
    private function typeId(User $user, int|string $selected, ?string $typed): int
    {
        if ($selected !== 'otro') {
            return (int) $selected;
        }
        $name = preg_replace('/\s+/', ' ', trim((string) $typed));
        $item = ActivityType::availableTo($user)->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->orderByRaw('owner_id is not null')->first()
            ?? ActivityType::create(['name' => $name, 'owner_id' => $user->id, 'active' => true]);
        if (! $item->active) {
            $item->update(['active' => true]);
        }

        return $item->id;
    }

    private function catalogId(string $model, int|string $selected, ?string $typed): int
    {
        if ($selected !== 'otro') {
            return (int) $selected;
        }

        $name = preg_replace('/\s+/', ' ', trim((string) $typed));
        $item = $model::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first()
            ?? $model::create(['name' => $name, 'active' => true]);

        if (! $item->active) {
            $item->update(['active' => true]);
        }

        return $item->id;
    }

    private function formData(User $user, Activity $activity): array
    {
        $people = $user->assignableUsers()->get(['id', 'name', 'role', 'area', 'folio_number']);

        if ($activity->assigned_to && ! $people->contains('id', $activity->assigned_to)) {
            $people->push(User::find($activity->assigned_to, ['id', 'name', 'role', 'area', 'folio_number']));
        }
        $people = $people->filter();

        // Vista previa del folio: depende del número de la persona asignada (ID7.0001…)
        $previews = $people->mapWithKeys(fn ($p) => [$p->id => Activity::nextCode((int) $p->folio_number)]);
        $code = match (true) {
            $activity->exists => $activity->code,
            $user->selfAssignOnly() => Activity::nextCode((int) $user->folio_number),
            (bool) $activity->assigned_to => $previews[$activity->assigned_to] ?? Activity::nextCode(0),
            // Si todas las personas son del mismo equipo (caso del encargado), el folio ya se conoce
            $previews->unique()->count() === 1 => $previews->first(),
            default => null,
        };

        return [
            'activity' => $activity,
            'people' => $people,
            // Juan Mena (Coordinación): todo su organigrama de Coordinación General en «Asignar a»;
            // quien aún no tiene cuenta sale en la lista, pero no se puede elegir todavía
            'orgPeople' => $user->asignaPorOrganigrama()
                ? \App\Models\OrgMember::organigramaGeneral()->reject(fn ($m) => $m->user_id === $user->id)->values()
                : null,
            'folioPreviews' => $activity->exists ? collect() : $previews,
            'statuses' => ActivityStatus::editableOptions(),
            'types' => ActivityType::where(fn ($q) => $q->where('active', true)->availableTo($user))->orWhere('id', $activity->activity_type_id)->orderBy('name')->get(['id', 'name']),
            'communities' => Community::active()->orWhere('id', $activity->community_id)->orderBy('name')->get(['id', 'name']),
            'code' => $code,
        ];
    }

    private function teamsFor(User $user)
    {
        if ($user->seesEverything()) {
            return Team::orderBy('name')->get(['id', 'name']);
        }

        return collect();
    }

    private function visiblePeople(User $user)
    {
        if ($user->seesEverything()) {
            return User::orderBy('name')->get(['id', 'name']);
        }

        return User::whereKey($user->id)->get(['id', 'name']);
    }
}
