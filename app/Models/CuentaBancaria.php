<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CuentaBancaria extends Model
{
    use HasFactory, SoftDeletes;
    protected $table = 'cuenta_bancarias';

    protected $fillable = [
        'usuario_creador_id',
        'usuario_modificador_id',
        'usuario_eliminador_id',
        'tipo_pago_id',
        'entidad_financiera',
        'tipo_cuenta',
        'numero_cuenta',
        'estado',
        'deleted_at'
    ];
}
