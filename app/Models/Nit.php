<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Nit extends Model
{
    use HasFactory, SoftDeletes;
    protected $table = 'nits';

    protected $fillable = [
        'usuario_creador_id',
        'usuario_modificador_id',
        'usuario_eliminador_id',
        'numero',
        'razon_social',
        'api_key',
        'ciudad',
        'municipio',
        'codigo_ambiente',
        'codigo_modalidad',
        'codigo_sistema',
        'cafc',
        'archivop12',
        'contrasenia',
        'estado',
        'deleted_at'
    ];

    public function sucursales(){
        return $this->hasMany(Sucursal::class);
    }
}
