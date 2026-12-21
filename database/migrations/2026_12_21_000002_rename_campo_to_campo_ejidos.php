<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Pedido del 21 de diciembre: en el organigrama de Coordinación Territorial, el área «Campo» pasa a
 * llamarse «Campo Ejidos», con Aidee / Edgar / Asociación Ganadera como asignados.
 *
 * Solo cambia el recuadro «Campo» que depende de un organigrama aparte (Coordinación Territorial).
 * La nota «Ejidos y Asoc. Ganadera» se quita porque ya va en el puesto y en los asignados.
 * No crea usuarios ni liga cuentas. Si el recuadro ya se había cambiado, no hace nada.
 */
return new class extends Migration
{
    public function up(): void
    {
        $territoriales = DB::table('org_members')->where('organigrama_aparte', true)->pluck('id');

        DB::table('org_members')
            ->where('puesto', 'Campo')
            ->whereIn('reporta_a_id', $territoriales)
            ->update([
                'puesto' => 'Campo Ejidos',
                'nombre' => 'Aidee / Edgar / Asociación Ganadera',
                'notas' => null,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        DB::table('org_members')
            ->where('puesto', 'Campo Ejidos')
            ->where('nombre', 'Aidee / Edgar / Asociación Ganadera')
            ->update([
                'puesto' => 'Campo',
                'nombre' => 'Aidee / Edgar',
                'notas' => 'Ejidos y Asoc. Ganadera',
                'updated_at' => now(),
            ]);
    }
};
