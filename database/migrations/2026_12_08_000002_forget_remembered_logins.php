<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Se quitó «Mantener sesión iniciada». Se borran los tokens que ya existían para que
 * ningún navegador siga entrando solo con la cookie que tenía guardada.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->update(['remember_token' => null]);
    }

    public function down(): void
    {
        // No hay nada que restaurar.
    }
};
