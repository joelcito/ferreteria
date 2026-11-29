<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->string('codigo', 80)->nullable()->index();
            $table->string('pais_origen', 100)->nullable();
            $table->string('foto')->nullable();
            $table->decimal('precio_venta_b', 12, 2)->nullable();
            $table->decimal('precio_venta_c', 12, 2)->nullable();
        });

        Schema::table('movimientos', function (Blueprint $table) {
            $table->foreignId('proveedor_id')->nullable()->constrained('proveedores');
            $table->uuid('referencia_compra')->nullable()->index();
            $table->decimal('costo_unitario', 12, 2)->nullable();
            $table->decimal('precio_venta_registrado', 12, 2)->nullable();
        });

        Schema::table('detalles', function (Blueprint $table) {
            $table->decimal('costo_unitario', 12, 2)->nullable();
            $table->char('lista_precio', 1)->nullable();
        });

        Schema::table('cajas', function (Blueprint $table) {
            $table->json('arqueo')->nullable();
        });

        if (! DB::table('unidad_medidas')->exists()) {
            foreach (['UNIDAD', 'PAR', 'SET', 'JUEGO', 'METRO'] as $descripcion) {
                DB::table('unidad_medidas')->insert(compact('descripcion') + ['estado' => 'LOCAL']);
            }
        }

        if (DB::table('roles')->exists() && ! DB::table('roles')->where('nombre', 'CAJERO')->exists()) {
            DB::table('roles')->insert(['nombre' => 'CAJERO']);
        }
    }

    public function down(): void
    {
        Schema::table('cajas', fn (Blueprint $table) => $table->dropColumn('arqueo'));
        Schema::table('detalles', fn (Blueprint $table) => $table->dropColumn(['costo_unitario', 'lista_precio']));
        Schema::table('movimientos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('proveedor_id');
            $table->dropColumn(['referencia_compra', 'costo_unitario', 'precio_venta_registrado']);
        });
        Schema::table('productos', fn (Blueprint $table) => $table->dropColumn(['codigo', 'pais_origen', 'foto', 'precio_venta_b', 'precio_venta_c']));
    }
};
