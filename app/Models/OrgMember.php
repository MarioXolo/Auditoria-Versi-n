<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Persona del organigrama (punto 19). No necesita cuenta; si la tiene, se muestra su rol en el sistema. */
class OrgMember extends Model
{
    protected $fillable = ['nombre', 'puesto', 'reporta_a_id', 'team_id', 'delegacion', 'section_id', 'telefono', 'user_id', 'servidor_publico', 'organigrama_aparte', 'notas', 'orden'];

    protected function casts(): array
    {
        return ['servidor_publico' => 'boolean', 'organigrama_aparte' => 'boolean', 'reporta_a_id' => 'integer', 'user_id' => 'integer', 'orden' => 'integer'];
    }

    public function jefe(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reporta_a_id');
    }

    public function subordinados(): HasMany
    {
        return $this->hasMany(self::class, 'reporta_a_id');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** «Gerente · Coordinación territorial», o null si no tiene cuenta. */
    public function rolEnSistema(): ?string
    {
        if (! $this->user) {
            return null;
        }

        return $this->user->puestoLabel().($this->user->accessProfile ? ' · '.$this->user->accessProfile->name : '').($this->user->active ? '' : ' (inactivo)');
    }

    /**
     * Personas que salen en el organigrama de Coordinación General: desde quien está hasta arriba
     * hacia abajo, sin entrar al equipo de quien tiene su organigrama aparte (Coordinación
     * Territorial). Esa persona sí sale; su equipo no.
     *
     * @return Collection<int, OrgMember>
     */
    public static function organigramaGeneral(): Collection
    {
        $all = self::with('user')->orderBy('orden')->orderBy('nombre')->get();
        $children = $all->groupBy(fn ($m) => $m->reporta_a_id ?? 0);

        $out = new Collection;
        $visit = function (OrgMember $m) use (&$visit, $children, $out) {
            $out->push($m);
            if (! $m->organigrama_aparte) {
                foreach ($children[$m->id] ?? [] as $child) {
                    $visit($child);
                }
            }
        };
        foreach ($children[0] ?? [] as $root) {
            $visit($root);
        }

        return $out;
    }

    /** IDs de esta persona y de todos los que dependen de ella (para no crear ciclos al elegir a quién reporta). */
    public static function descendantIds(int $id): array
    {
        $ids = [$id];
        $frontier = [$id];
        while ($frontier) {
            $frontier = self::whereIn('reporta_a_id', $frontier)->whereNotIn('id', $ids)->pluck('id')->all();
            $ids = array_merge($ids, $frontier);
        }

        return $ids;
    }
}
