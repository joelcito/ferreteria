<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Cotizacion extends Model
{
    use HasFactory, SoftDeletes;
    protected $table = 'cotizaciones';

    protected $fillable = [
        'usuario_creador_id',
        'usuario_modificador_id',
        'usuario_eliminador_id',
        'sucursal_id',
        'numero_cotizacion',
        'cliente',
        'fecha',
        'sub_total',
        'descuento',
        'total',
        'cotizacion',
        'estado',
        'deleted_at'
    ];

    public function sucursal(){
        return $this->belongsTo(Sucursal::class, 'sucursal_id');
    }

    public function usuarioCreador(){
        return $this->belongsTo(User::class, 'usuario_creador_id');
    }

    public function cliente(){
        return $this->belongsTo(Cliente::class, 'cliente');
    }
}
