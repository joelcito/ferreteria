<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Solicitud extends Model
{
    use HasFactory, SoftDeletes;
    protected $table = 'solicitudes';

    protected $fillable = [
        'usuario_creador_id',
        'usuario_modificador_id',
        'usuario_eliminador_id',
        'soporte_garantia_id',
        'producto_id',
        'usuario_aprobacion_id',
        'cantidad',
        'estado_solicitud',
        'descripcion_respuesta',
        'descripcion',
        'fecha_solicitud',
        'fecha_entrega',
        'estado_utilizado',
        'estado',
        'deleted_at'
    ];

    public function producto(){
        return $this->belongsTo(Producto::class);
    }

    public function usuarioAprobacion(){
        return $this->belongsTo(User::class, 'usuario_aprobacion_id');
    }
}
