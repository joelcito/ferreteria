<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SoporteGarantia extends Model
{
    use HasFactory, SoftDeletes;
    protected $table = 'soporte_garantias';

    protected $fillable = [
        'usuario_creador_id',
        'usuario_modificador_id',
        'usuario_eliminador_id',
        'sucursal_id',
        'producto_id',
        'factura_id',
        'detalle_id',
        'tipo',
        'estado_garantia',
        'descripcion',
        'informe',
        'objetos_adjuntos',
        'fecha_recepcion',
        'fecha_conclusion',
        'estado',
        'deleted_at'
    ];

    public function producto()
    {
        return $this->belongsTo(Producto::class);
    }

    public function sucursal()
    {
        return $this->belongsTo(Sucursal::class);
    }

    public function factura()
    {
        return $this->belongsTo(Factura::class);
    }

    public function detalle()
    {
        return $this->belongsTo(Detalle::class);
    }

    public function solicitudes()
    {
        return $this->hasMany(Solicitud::class);
    }
}
