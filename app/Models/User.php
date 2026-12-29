<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'access_profile_id',
        'team_id',
        'area',
        'folio_number',
        'phone',
        'active',
        've_ruta_electoral',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'folio_number' => 'integer',
            'team_id' => 'integer',
            'active' => 'boolean',
            've_ruta_electoral' => 'boolean',
        ];
    }

    // ---------- Relaciones ----------

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /** Equipos donde este usuario es el encargado. */
    public function ledTeams(): HasMany
    {
        return $this->hasMany(Team::class, 'leader_id');
    }

    public function assignedActivities(): HasMany
    {
        return $this->hasMany(Activity::class, 'assigned_to');
    }

    public function createdActivities(): HasMany
    {
        return $this->hasMany(Activity::class, 'created_by');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    // ---------- Roles ----------

    public function hasRole(Role|string ...$roles): bool
    {
        foreach ($roles as $role) {
            $value = $role instanceof Role ? $role->value : $role;
            if ($this->role->value === $value) {
                return true;
            }
        }

        return false;
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    protected static function booted(): void
    {
        // Cada encargado tiene su número en secuencia (ID1, ID2…) para el folio de sus actividades
        static::saving(function (User $u) {
            if ($u->role === Role::Encargado && ! $u->folio_number) {
                $u->folio_number = self::nextFolioNumber();
            }
        });
    }

    public static function nextFolioNumber(): int
    {
        return max((int) self::max('folio_number'), (int) Activity::max('folio_group'), (int) Team::max('number')) + 1;
    }

    /** «ID7» del encargado, o null. */
    public function folioLabel(): ?string
    {
        return $this->folio_number ? 'ID'.$this->folio_number : null;
    }

    /**
     * Los 4 puestos que hay debajo del administrador. Cada gerente tiene uno, y es lo único
     * que ve un encargado cuando le asignan o le aprueban algo («Asignada por Territorial»).
     * Los usuarios los crea el administrador a mano; aquí solo quedan los puestos.
     */
    public const PUESTOS = ['Coordinación', 'Territorial', 'Secretaría Técnica', 'Agenda del Presidente'];

    /**
     * Cómo lo ve un encargado cuando le asignan algo: el puesto del gerente («Territorial»),
     * no su nombre. Administración para el admin.
     */
    public function areaLabel(): string
    {
        return $this->area ?: match ($this->role) {
            Role::Admin => 'Administración',
            Role::Gerente => 'Gerencia',
            default => $this->name,
        };
    }

    /**
     * Etiqueta que se ve debajo del nombre (menú lateral, perfil, listas). Solo es lo que se
     * muestra: los permisos siguen saliendo del rol (admin, gerente, encargado) y del puesto.
     */
    public const ETIQUETA_PUESTO = [
        'Coordinación' => 'Coordinador',
        'Territorial' => 'Gerente',
        'Secretaría Técnica' => 'Secretaria Técnica',
        'Agenda del Presidente' => 'Agenda',
    ];

    /** «Coordinador», «Secretaria Técnica»… o el rol («Administrador», «Encargado») si no hay etiqueta. */
    public function puestoLabel(): string
    {
        if ($this->role === Role::Gerente && isset(self::ETIQUETA_PUESTO[$this->area])) {
            return self::ETIQUETA_PUESTO[$this->area];
        }

        return $this->role->label();
    }

    /** Cómo firma un puesto las actividades que asigna: «Asignado por Coordinador General». */
    public const ASIGNADO_POR = [
        'Coordinación' => 'Coordinador General',
        'Territorial' => 'Coordinación Territorial',
    ];

    /** «Coordinador General», «Coordinación Territorial»; los demás puestos, como siempre (areaLabel). */
    public function asignadorLabel(): string
    {
        return self::ASIGNADO_POR[$this->area] ?? $this->areaLabel();
    }

    /**
     * Juan Mena (puesto Coordinación) asigna a todas las personas de su organigrama de
     * Coordinación General, además de a los encargados.
     */
    public function asignaPorOrganigrama(): bool
    {
        return $this->role === Role::Gerente && in_array($this->area, self::PUESTOS_CON_ORGANIGRAMA, true);
    }

    /** Puestos que no ven la hoja «5. Mapeo de Actores» (estructura de líderes políticos). */
    public const PUESTOS_SIN_ACTORES = ['Territorial'];

    /** ¿Puede ver y abrir el Mapeo de Actores? El admin siempre; un gerente Territorial no. */
    public function puedeVerActores(): bool
    {
        return $this->role === Role::Admin || ! in_array($this->area, self::PUESTOS_SIN_ACTORES, true);
    }

    /**
     * Puestos de gerente que no ven Minutas, el Cuaderno Maestro (todas sus hojas y puntos 11-20)
     * ni la Agenda del Presidente. Siguen siendo gerentes en todo lo demás (actividades, dashboard…).
     */
    public const PUESTOS_SIN_CUADERNO = ['Territorial'];

    /** Puestos que asignan actividades a las personas de su organigrama de Coordinación General. */
    public const PUESTOS_CON_ORGANIGRAMA = ['Coordinación'];

    /** Puestos que en el Organigrama ven solo el organigrama aparte que encabezan (Coordinación Territorial), sin el general. */
    public const PUESTOS_SOLO_ORGANIGRAMA_APARTE = ['Territorial'];

    /** Puestos que ven el organigrama aparte desplegado dentro del general, sin repetirlo abajo (Coordinación). */
    public const PUESTOS_ORGANIGRAMA_APARTE_DESPLEGABLE = ['Coordinación'];

    public function veSoloOrganigramaAparte(): bool
    {
        return $this->role === Role::Gerente && in_array($this->area, self::PUESTOS_SOLO_ORGANIGRAMA_APARTE, true);
    }

    public function despliegaOrganigramaAparte(): bool
    {
        return $this->role === Role::Gerente && in_array($this->area, self::PUESTOS_ORGANIGRAMA_APARTE_DESPLEGABLE, true);
    }

    /** Módulos de permisos que forman el Cuaderno Maestro, más Minutas. El Organigrama queda fuera. */
    public const MODULOS_CUADERNO_Y_MINUTAS = ['cuaderno', 'promotores', 'votantes', 'estrategia', 'diad', 'apoyo', 'cuartos',
        'mensajes', 'estadisticas', 'cierre', 'sectores', 'agenda', 'minutas'];

    /** ¿Ve la sección Agenda del Presidente? Admin y gerentes, salvo los puestos sin Cuaderno. */
    public function puedeVerAgendaPresidente(): bool
    {
        return $this->isAdmin() || ($this->isGerente() && ! in_array($this->area, self::PUESTOS_SIN_CUADERNO, true));
    }

    /**
     * ¿Ve la Ruta electoral (calendario de la candidatura PEL 2026-2027)? Permiso por usuario, no por rol:
     * solo quien lo tenga marcado en Usuarios (Mario y Juan Mena), aunque sea administrador.
     */
    public function veRutaElectoral(): bool
    {
        return $this->active && $this->ve_ruta_electoral;
    }

    /** Puesto que solo ve la Agenda del Presidente y solo asigna actividades ahí. */
    public const PUESTO_SOLO_AGENDA = 'Agenda del Presidente';

    public function soloAgendaPresidente(): bool
    {
        return $this->role === Role::Gerente && $this->area === self::PUESTO_SOLO_AGENDA;
    }

    /** «Juanita Pérez (Secretaría Técnica)»: como lo ven gerentes y admin. */
    public function nameWithPuesto(): string
    {
        return $this->name.($this->area ? ' ('.$this->area.')' : '');
    }

    public function isGerente(): bool
    {
        return $this->role === Role::Gerente;
    }

    public function isEncargado(): bool
    {
        return $this->role === Role::Encargado;
    }

    public function isEmpleado(): bool
    {
        return $this->role === Role::Empleado;
    }

    /** Administradores y gerentes ven todo y tienen dashboard. */
    public function seesEverything(): bool
    {
        return $this->hasRole(Role::Admin, Role::Gerente);
    }

    public function accessProfile(): BelongsTo
    {
        return $this->belongsTo(AccessProfile::class);
    }

    /**
     * Punto 19 · ¿Puede hacer esta acción en este módulo? (ver App\Support\Access)
     * Administrador: todo. Con perfil: lo que diga el perfil. Sin perfil: el gerente conserva
     * el acceso completo que ya tenía y el encargado no entra.
     */
    public function puede(string $module, string $action = 'ver'): bool
    {
        if ($this->isAdmin()) {
            return true;
        }
        // El Organigrama lo ven los usuarios principales (gerentes), menos el puesto Agenda del Presidente.
        // Solo el administrador lo cambia. Los usuarios de abajo no lo ven, tengan el perfil que tengan.
        if ($module === 'organigrama') {
            return $action === 'ver' && $this->isGerente() && $this->area !== self::PUESTO_SOLO_AGENDA;
        }
        // El puesto Territorial no entra a Minutas ni a nada del Cuaderno Maestro, tenga el perfil que tenga
        if (in_array($this->area, self::PUESTOS_SIN_CUADERNO, true) && in_array($module, self::MODULOS_CUADERNO_Y_MINUTAS, true)) {
            return false;
        }
        if ($this->access_profile_id) {
            return (bool) $this->accessProfile?->allows($module, $action);
        }

        // Gerente sin perfil: todo lo de antes, menos los módulos restringidos (campaña de apoyo y estadísticas)
        return $this->isGerente() && ! in_array($module, \App\Support\Access::RESTRICTED, true);
    }

    /** Promotor: en la base de votantes solo ve y captura a los suyos. */
    public function soloSusVotantes(): bool
    {
        return ! $this->isAdmin() && (bool) $this->accessProfile?->solo_sus_votantes;
    }

    /** ¿Ve al menos un módulo del Cuaderno Maestro? */
    public function puedeVerCuaderno(): bool
    {
        if (! $this->isAdmin() && in_array($this->area, self::PUESTOS_SIN_CUADERNO, true)) {
            return false;
        }
        foreach (['cuaderno', 'promotores', 'votantes', 'estrategia', 'diad', 'apoyo', 'cuartos', 'mensajes', 'estadisticas', 'cierre', 'sectores', 'agenda', 'organigrama'] as $m) {
            if ($this->puede($m)) {
                return true;
            }
        }

        return false;
    }

    /** Todos pueden cargar actividades; el encargado solo para sí mismo. */
    public function canCreateActivities(): bool
    {
        return true;
    }

    /** Asignar a otras personas, revisar (verde/rojo) y ver la actividad de todos: administradores y gerentes. */
    public function canManageActivities(): bool
    {
        return $this->seesEverything();
    }

    /** El encargado (y las cuentas anteriores de empleado) solo se carga actividades a sí mismo. */
    public function selfAssignOnly(): bool
    {
        return ! $this->seesEverything();
    }

    /** IDs de los equipos que encabeza (para encargados). */
    public function ledTeamIds(): array
    {
        return $this->ledTeams()->pluck('id')->all();
    }

    /** IDs de los miembros de los equipos que encabeza. */
    public function teamMemberIds(): array
    {
        $teamIds = $this->ledTeamIds();

        if ($teamIds === []) {
            return [];
        }

        return static::whereIn('team_id', $teamIds)->pluck('id')->all();
    }

    /**
     * Usuarios a los que este usuario puede asignar actividades.
     * - Administrador: cualquiera activo.
     * - Gerente: encargados. Coordinación (Juan Mena) también a quienes tienen cuenta en su
     *   organigrama de Coordinación General.
     * - Encargado: solo a sí mismo.
     */
    public function assignableUsers(): Builder
    {
        $query = static::query()->where('active', true)->orderBy('name');

        return match ($this->role) {
            // El puesto Agenda del Presidente no recibe actividades normales: solo usa su agenda
            Role::Admin => $query->where(fn ($q) => $q->whereNull('area')->orWhere('area', '!=', self::PUESTO_SOLO_AGENDA)),
            Role::Gerente => $this->asignaPorOrganigrama()
                ? $query->whereKeyNot($this->id)
                    ->where(fn ($q) => $q->whereNull('area')->orWhere('area', '!=', self::PUESTO_SOLO_AGENDA))
                    ->where(fn ($q) => $q->where('role', Role::Encargado->value)
                        ->orWhereIn('id', OrgMember::organigramaGeneral()->pluck('user_id')->filter()->all()))
                : $query->where('role', Role::Encargado->value),
            Role::Encargado, Role::Empleado => $query->whereKey($this->id),
        };
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $initials = '';
        foreach (array_slice($parts, 0, 2) as $part) {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return $initials ?: '?';
    }
}
