<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Meta de votos fija: la dirección decide el número (10,000) aunque la calculadora dé otro.
 * La campaña que hoy da 9,075 con la calculadora pasa a 10,000.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            $table->unsignedInteger('meta_fija')->nullable()->after('colchon');
        });

        foreach (DB::table('campaigns')->get() as $c) {
            $calculada = $c->listado_nominal * $c->participacion * $c->objetivo * (1 + $c->colchon);
            if ((int) round($calculada) === 9075) {
                DB::table('campaigns')->where('id', $c->id)->update(['meta_fija' => 10000]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('campaigns', fn (Blueprint $table) => $table->dropColumn('meta_fija'));
    }
};
