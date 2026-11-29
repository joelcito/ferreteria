<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Transferencia extends Model
{
    use HasFactory, SoftDeletes;
    protected $table = 'transferencias';

    protected $fillable = [
        'usuario_creador_id',
        'usuario_modificador_id',
        'usuario_eliminador_id',
        'de_sucursal_id',
        'a_sucursal_id',
        'usuario_envia_id',
        'usuario_recepciona_id',
        'tipo',
        'fecha_envio',
        'fecha_recepcion',
        'descripcion',
        'estado',
        'deleted_at'
    ];

    public function detalles(){
        return $this->hasMany(TransferenciaDetalle::class);
    }

    public function deSucursal(){
        return $this->belongsTo(Sucursal::class, 'de_sucursal_id');
    }

    public function aSucursal(){
        return $this->belongsTo(Sucursal::class, 'a_sucursal_id');
    }

    public function usuarioEnvia(){
        return $this->belongsTo(User::class, 'usuario_envia_id');
    }

    public function usuarioRecepcion(){
        return $this->belongsTo(User::class, 'usuario_recepciona_id');
    }


}
