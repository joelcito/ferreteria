<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TransferenciaDetalle extends Model
{
    use HasFactory, SoftDeletes;
    protected $table = 'transferencia_detalles';

    protected $fillable = [
        'usuario_creador_id',
        'usuario_modificador_id',
        'usuario_eliminador_id',
        'producto_id',
        'transferencia_id',
        'cantidad',
        'estado',
        'deleted_at'
    ];

    public function producto(){
        return $this->belongsTo(Producto::class, 'producto_id');
    }
}
