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
        Schema::create('solicitudes', function (Blueprint $table) {
            $table->id();
            $table->foreign('usuario_creador_id')->references('id')->on('users');
            $table->unsignedBigInteger('usuario_creador_id')->nullable();
            $table->foreign('usuario_modificador_id')->references('id')->on('users');
            $table->unsignedBigInteger('usuario_modificador_id')->nullable();
            $table->foreign('usuario_eliminador_id')->references('id')->on('users');
            $table->unsignedBigInteger('usuario_eliminador_id')->nullable();

            $table->foreign('soporte_garantia_id')->references('id')->on('soporte_garantias');
            $table->unsignedBigInteger('soporte_garantia_id')->nullable();
            $table->foreign('producto_id')->references('id')->on('productos');
            $table->unsignedBigInteger('producto_id')->nullable();
            $table->foreign('usuario_aprobacion_id')->references('id')->on('users');
            $table->unsignedBigInteger('usuario_aprobacion_id')->nullable();

            $table->decimal('cantidad', 12, 2)->nullable();
            $table->string('estado_solicitud')->nullable();
            $table->string('descripcion_respuesta')->nullable();
            $table->text('descripcion')->nullable();
            $table->datetime('fecha_solicitud')->nullable();
            $table->datetime('fecha_entrega')->nullable();
            $table->string('estado_utilizado')->nullable();

            $table->string('estado')->nullable();
            $table->datetime('deleted_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('solicitud_repuestos');
    }
};
