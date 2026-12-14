<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Cambia el organigrama que había en el sistema por el del archivo «Organigrama Coordinación General».
 *
 * Se quitan todas las personas que había (en producción: Jairo Morales, Juan Mena, Eduardo González y
 * Karen) y se carga el del archivo: Juan Mena con sus áreas, la Agenda y la Coordinación Territorial de
 * Eduardo con su equipo. No se crean usuarios: Juan Mena, Eduardo y la Agenda solo se ligan a la cuenta
 * que ya existe con ese puesto, igual que al cargarlo la primera vez.
 */
return new class extends Migration
{
    private const POR_ASIGNAR = 'Por asignar';

    private const AREAS_GENERAL = ['Legal', 'Presupuesto / Tesorería', 'Reporte IEQ', 'Redes Sociales', 'Comunicación',
        'Diseño', 'Compras', 'Particular', 'Cuarto de Guerra'];

    /** [puesto, nombre, notas] */
    private const AREAS_TERRITORIAL = [
        ['Delegados', 'Yadi', null],
        ['Migrantes', 'Gaby Aguilar', null],
        ['Jóvenes', 'Toño', null],
        ['Deporte', 'Juan Nabor', null],
        ['Mujeres', 'Karen S.', null],
        ['Profesionistas', 'Guille', null],
        ['Campo', 'Aidee / Edgar', 'Ejidos y Asoc. Ganadera'],
        ['Iglesia', 'Heriberto', null],
        ['Taxistas', 'Juan Pablo A.', null],
        ['Comerciantes', 'Cruz', null],
        ['Cumbres Cimatario', 'Lilia / Tona', null],
        ['Representante de Casilla', 'Sergio / Cristóbal', null],
    ];

    public function up(): void
    {
        DB::transaction(function () {
            DB::table('org_members')->update(['reporta_a_id' => null]);
            DB::table('org_members')->delete();

            $juan = $this->persona('Coordinación General', 'Juan Mena', null, 0, 'Coordinación');

            foreach (self::AREAS_GENERAL as $i => $area) {
                $this->persona($area, self::POR_ASIGNAR, $juan, $i + 1);
            }
            $this->persona('Agenda', self::POR_ASIGNAR, $juan, 20, 'Agenda del Presidente');

            $eduardo = $this->persona('Coordinación Territorial', 'Eduardo', $juan, 30, 'Territorial', aparte: true);
            foreach (self::AREAS_TERRITORIAL as $i => [$area, $nombre, $notas]) {
                $this->persona($area, $nombre, $eduardo, $i + 1, notas: $notas);
            }
        });
    }

    public function down(): void
    {
        // El organigrama anterior no se puede reconstruir; se deja el del archivo.
    }

    /** Crea a la persona y, si se indica un puesto del sistema, la liga a la única cuenta activa de gerente con ese puesto. */
    private function persona(string $puesto, string $nombre, ?int $jefe, int $orden, ?string $puestoSistema = null, bool $aparte = false, ?string $notas = null): int
    {
        $userId = null;
        if ($puestoSistema) {
            $cuentas = DB::table('users')->where('role', 'gerente')->where('area', $puestoSistema)->where('active', true)->get(['id', 'name']);
            if ($cuentas->count() === 1) {
                $userId = $cuentas->first()->id;
                // El archivo no trae el nombre de quien lleva la Agenda: se toma de su cuenta
                if ($nombre === self::POR_ASIGNAR) {
                    $nombre = $cuentas->first()->name;
                }
            }
        }

        $now = now();

        return DB::table('org_members')->insertGetId([
            'nombre' => $nombre,
            'puesto' => $puesto,
            'reporta_a_id' => $jefe,
            'user_id' => $userId,
            'servidor_publico' => false,
            'organigrama_aparte' => $aparte,
            'notas' => $notas,
            'orden' => $orden,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
};
