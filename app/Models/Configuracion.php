<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Configuracion extends Model
{
    use HasFactory, SoftDeletes;
    protected $table = 'configuraciones';

    protected $fillable = [
        'usuario_creador_id',
        'usuario_modificador_id',
        'usuario_eliminador_id',
        'grupo',
        'dominio',
        'valor',
        'estado',
        'deleted_at'
    ];

    public static function obtener($grupo, $dominio)
    {
        $config = static::where('grupo', $grupo)
            ->where('dominio', $dominio)
            // ->where('estado', 'A')
            ->first();

        return $config ? $config->valor : null;
    }

    public static function obtenerEmails($grupo, $dominio): array
    {

        // Obtener TODOS los registros con ese grupo y dominio
        $configs = static::where('grupo', $grupo)
            ->where('dominio', $dominio)
            // ->where('estado', 'A')
            ->get();

        $emails = [];

        foreach ($configs as $config) {
            if (!empty($config->valor)) {
                // Cada registro tiene un email individual
                $email = trim($config->valor);
                if (!empty($email)) {
                    $emails[] = $email;
                }
            }
        }

        // Filtrar emails vacíos y duplicados
        $emails = array_filter($emails);
        $emails = array_unique($emails);

        return array_values($emails); // Reindexar array

        // $valor = static::obtener($grupo, $dominio);

        // if (empty($valor))
        //     return [];

        // $emails = array_map('trim', explode(',', $valor));
        // return array_filter($emails);
    }

    public static function obtenerFrecuenciaDias(): int
    {
        $frecuencia = static::obtener('CORREO', 'CANTIDAD_DIA');
        return $frecuencia ? (int)$frecuencia : 1;
    }

    public static function obtenerFrecuenciaMinutos(): int
    {
        $minutos = static::obtener('CORREO', 'CANTIDAD_MIN');

        return $minutos ? (int)$minutos : 5;
    }

    public static function obtenerHoraEnvio(): string
    {
        return static::obtener('CORREO', 'HORA_ENVIO') ?? '08:00';
    }

    public function usuarioCreador()
    {
        return $this->belongsTo(User::class, 'usuario_creador_id');
    }

    public function usuarioModificador()
    {
        return $this->belongsTo(User::class, 'usuario_modificador_id');
    }
}
