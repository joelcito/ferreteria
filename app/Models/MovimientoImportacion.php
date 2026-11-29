<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MovimientoImportacion extends Model
{
    use HasFactory, SoftDeletes;
    protected $table = 'movimiento_importaciones';

    protected $fillable = [
        'usuario_creador_id',
        'usuario_modificador_id',
        'usuario_eliminador_id',
        'categoria_id',
        'detalle_id',
        'sucursal_id',
        'producto_importacion_id',
        'ingreso',
        'salida',
        'fecha',
        'descripcion',
        'estado',
        'deleted_at'
    ];

    public function cantidaDisponileACiertaFecha($sucursal_id, $servicio_id, $fecha_ini, $fecha_fin){

        $ingresos = MovimientoImportacion::where('sucursal_id', $sucursal_id)
                                    ->where('producto_importacion_id', $servicio_id)
                                    ->where('ingreso', '>',0)
                                    ->where('fecha' , '<=', $fecha_ini)
                                    ->sum('ingreso');

        $salidas = MovimientoImportacion::where('sucursal_id', $sucursal_id)
                                ->where('producto_importacion_id', $servicio_id)
                                ->where('salida', '>',0)
                                ->where('fecha' , '<=', $fecha_fin)
                                ->sum('salida');

        return $ingresos - $salidas;

    }

    public function cantidaDisponile($sucursal_id, $servicio_id){

        $ingresos = MovimientoImportacion::where('sucursal_id', $sucursal_id)
                                    ->where('producto_importacion_id', $servicio_id)
                                    ->where('ingreso', '>',0)
                                    ->sum('ingreso');

        $salidas = MovimientoImportacion::where('sucursal_id', $sucursal_id)
                                ->where('producto_importacion_id', $servicio_id)
                                ->where('salida', '>',0)
                                ->sum('salida');

        // dd($ingresos, $salidas);

        return $ingresos - $salidas;

    }
}
