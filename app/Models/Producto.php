<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Producto extends Model
{
    use HasFactory, SoftDeletes;
    protected $table = 'productos';

    protected $fillable = [
        'usuario_creador_id',
        'usuario_modificador_id',
        'usuario_eliminador_id',
        'proveedor_id',
        'categoria_id',
        'familia',
        'sub_categoria_id',
        'producto_servicio_id',
        'unidad_medida_id',
        'nombre',
        'precio_compra',
        'precio_venta',
        'minimo_stock',
        'numero_serie',
        'numero_imei',
        'registro_serie',
        'estado_producto',
        'caracteristicas',
        'multiuso',
        'accesorio',
        'garantia',
        'garantia_venta',
        'estado_garantia',
        'descripcion_anulacion_garantia',
        'estado',
        'deleted_at'
    ];

    public function unidadMedida()
    {
        return $this->belongsTo(UnidadMedida::class);
    }

    public function movimientos(){
        return $this->hasMany(Movimiento::class);
    }

    public function categoria()
    {
        return $this->belongsTo(Categoria::class)->withTrashed();
    }

    public function subCategoria(){
        return $this->belongsTo(SubCategoria::class, 'sub_categoria_id');
    }

    public function siatDependeActividad(){
        return $this->belongsTo('App\Models\DependeActividad', 'depende_actividad_id');
    }

    public function siatProductoServicio(){
        return $this->belongsTo('App\Models\ProductoServicio', 'producto_servicio_id');
    }

    public function proveedor()
    {
        return $this->belongsTo('App\Models\Proveedor', 'proveedor_id');
    }

    public function ultimoMovimiento()
    {
        return $this->hasOne(Movimiento::class, 'producto_id')
            ->latestOfMany('id');
    }
}
