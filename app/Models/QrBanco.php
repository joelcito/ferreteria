<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class QrBanco extends Model
{
    use HasFactory, SoftDeletes;
    protected $table = 'qr_bancos';

    protected $fillable = [
        'usuario_creador_id',
        'usuario_modificador_id',
        'usuario_eliminador_id',
        'banco',
        'imagen',
        'numero_cuenta',
        'estado',
        'deleted_at'
    ];
}
