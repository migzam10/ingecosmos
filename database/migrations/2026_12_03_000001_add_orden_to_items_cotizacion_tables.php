<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['items_cotizacion_mo', 'items_cotizacion_repuesto', 'items_cotizacion_insumo'] as $tabla) {
            Schema::table($tabla, function (Blueprint $table) {
                $table->unsignedInteger('orden')->default(0)->after('id_cotizacion');
            });
        }
    }

    public function down(): void
    {
        foreach (['items_cotizacion_mo', 'items_cotizacion_repuesto', 'items_cotizacion_insumo'] as $tabla) {
            Schema::table($tabla, function (Blueprint $table) {
                $table->dropColumn('orden');
            });
        }
    }
};
