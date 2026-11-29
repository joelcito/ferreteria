<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Sucursal extends Model
{
    use HasFactory, SoftDeletes;
    protected $table = 'sucursales';

    protected $fillable = [
        'usuario_creador_id',
        'usuario_modificador_id',
        'usuario_eliminador_id',
        'nit_id',
        'nombre',
        'direccion',
        'codigo_sucursal',
        'tipo',
        'celular',
        'estado',
        'deleted_at'
    ];

    public function movimientos(){
        return $this->hasMany(Movimiento::class);
    }

    public function puntoVentas(){
        return $this->hasMany(PuntoVenta::class);
    }

    public function movimientoImportaciones(){
        return $this->hasMany(MovimientoImportacion::class);
    }

    public function nit(){
        return $this->belongsTo('App\Models\Nit', 'nit_id');
    }
}
