<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Antes del 27 de noviembre de 2026, lo que alguien escribía en «Otro…» se guardaba en la lista
 * común de tipos de actividad. La migración de esa fecha los pasó a privados solo si tenían una
 * actividad que mostrara quién los escribió; los que ya no tenían ninguna (p. ej. pruebas borradas)
 * se quedaron a la vista de todos. Esos tipos se desactivan: dejan de salir en «Tipo de actividad»,
 * pero no se borran y el administrador puede volver a activarlos en Catálogos.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('activity_types')
            ->whereNull('owner_id')
            ->where('active', true)
            ->where('created_at', '<', '2026-11-27 00:00:00')
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('activities')->whereColumn('activities.activity_type_id', 'activity_types.id'))
            ->update(['active' => false, 'updated_at' => now()]);
    }

    public function down(): void
    {
        // No se sabe cuáles estaban activos por esta migración; se reactivan a mano en Catálogos.
    }
};
