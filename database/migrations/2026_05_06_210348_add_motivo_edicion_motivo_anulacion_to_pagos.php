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
        Schema::table('pagos', function (Blueprint $table) {
            $table->json('edicion')->nullable()->after('tipo_pago');
            $table->datetime('fecha_anulacion')->nullable()->after('edicion');
            $table->text('motivo_anulacion')->nullable()->after('fecha_anulacion');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pagos', function (Blueprint $table) {
            $table->dropColumn('edicion');
            $table->dropColumn('fecha_anulacion');
            $table->dropColumn('motivo_anulacion');
        });
    }
};
