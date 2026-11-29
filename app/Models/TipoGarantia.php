<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TipoGarantia extends Model
{
    use HasFactory, SoftDeletes;
    protected $table = 'tipo_garantias';

    protected $fillable = [
        'usuario_creador_id',
        'usuario_modificador_id',
        'usuario_eliminador_id',
        'nombre',
        'dias_garantia',
        'estado',
        'deleted_at'
    ];
}
