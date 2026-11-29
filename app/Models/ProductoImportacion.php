<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ProductoImportacion extends Model
{
    use HasFactory, SoftDeletes;
    protected $table = 'producto_importaciones';

    protected $fillable = [
        'usuario_creador_id',
        'usuario_modificador_id',
        'usuario_eliminador_id',
        'producto_servicio_id',
        'depende_actividad_id',
        'unidad_medida_id',
        'nombre',
        'tipo_producto',
        'codigo_seguimiento',
        'precio',
        'estado',
        'deleted_at'
    ];

    public function siatDependeActividad(){
        return $this->belongsTo('App\Models\DependeActividad', 'depende_actividad_id');
    }

    public function siatProductoServicio(){
        return $this->belongsTo('App\Models\ProductoServicio', 'producto_servicio_id');
    }

    public function unidadMedida(){
        return $this->belongsTo('App\Models\UnidadMedida', 'unidad_medida_id');
    }

}
