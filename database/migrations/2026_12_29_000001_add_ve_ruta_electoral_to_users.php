<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pedido del 29 de diciembre: el calendario «Ruta de la candidatura a la Presidencia Municipal»
 * solo lo ven Mario (cuenta de administrador) y Juan Mena.
 *
 * Es un permiso por usuario, no por rol: los demás gerentes no lo ven. Se lo da a las cuentas de
 * administrador y a la cuenta de Juan Mena; después solo el administrador lo cambia en Usuarios.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('ve_ruta_electoral')->default(false)->after('active');
        });

        DB::table('users')
            ->where(fn ($q) => $q->where('role', 'admin')
                ->orWhereRaw("LOWER(TRIM(name)) = 'juan mena'"))
            ->update(['ve_ruta_electoral' => true]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('ve_ruta_electoral');
        });
    }
};
