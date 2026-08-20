<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('conditions', function (Blueprint $table) {
            /*
             * Operador lógico con el que esta condición se combina con el
             * resultado acumulado de las condiciones anteriores ('and'/'or').
             * En la primera condición de la automatización no tiene efecto.
             */
            $table->string('logic')
                ->default('and')
                ->after('position');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('conditions', function (Blueprint $table) {
            $table->dropColumn('logic');
        });
    }
};
