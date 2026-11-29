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
        Schema::create('transferencias', function (Blueprint $table) {
            $table->id();
            $table->foreign('usuario_creador_id')->references('id')->on('users');
            $table->unsignedBigInteger('usuario_creador_id')->nullable();
            $table->foreign('usuario_modificador_id')->references('id')->on('users');
            $table->unsignedBigInteger('usuario_modificador_id')->nullable();
            $table->foreign('usuario_eliminador_id')->references('id')->on('users');
            $table->unsignedBigInteger('usuario_eliminador_id')->nullable();

            $table->foreign('de_sucursal_id')->references('id')->on('sucursales');
            $table->unsignedBigInteger('de_sucursal_id')->nullable();
            $table->foreign('a_sucursal_id')->references('id')->on('sucursales');
            $table->unsignedBigInteger('a_sucursal_id')->nullable();
            $table->foreign('usuario_envia_id')->references('id')->on('users');
            $table->unsignedBigInteger('usuario_envia_id')->nullable();
            $table->foreign('usuario_recepciona_id')->references('id')->on('users');
            $table->unsignedBigInteger('usuario_recepciona_id')->nullable();

            $table->string('tipo')->nullable();
            $table->dateTime('fecha_envio')->nullable();
            $table->dateTime('fecha_recepcion')->nullable();
            $table->text('descripcion')->nullable();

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
        Schema::dropIfExists('transferencias');
    }
};
