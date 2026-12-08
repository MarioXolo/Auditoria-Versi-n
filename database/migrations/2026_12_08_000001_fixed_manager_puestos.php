<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Los 4 puestos debajo del administrador quedan fijos: Coordinación, Territorial,
 * Secretaría Técnica y Agenda del Presidente. Los gerentes que ya tenían el área escrita
 * con el nombre corto pasan al nombre completo. No se crea ningún usuario.
 */
return new class extends Migration
{
    private const RENOMBRAR = [
        'Técnica' => 'Secretaría Técnica',
        'Tecnica' => 'Secretaría Técnica',
        'Secretaria Técnica' => 'Secretaría Técnica',
        'Agenda' => 'Agenda del Presidente',
        'Coordinacion' => 'Coordinación',
    ];

    public function up(): void
    {
        foreach (self::RENOMBRAR as $antes => $ahora) {
            DB::table('users')->where('area', $antes)->update(['area' => $ahora]);
        }
    }

    public function down(): void
    {
        DB::table('users')->where('area', 'Secretaría Técnica')->update(['area' => 'Técnica']);
        DB::table('users')->where('area', 'Agenda del Presidente')->update(['area' => 'Agenda']);
    }
};
