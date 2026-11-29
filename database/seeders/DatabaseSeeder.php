<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (User::query()->exists()) {
            $this->command?->warn('La base ya tiene usuarios. Se conservaron las cuentas existentes.');

            return;
        }

        $email = 'admin@ferreteria.test';
        $password = Str::random(20);

        DB::transaction(function () use ($email, $password) {
            foreach ([1 => 'ADMINISTRADOR', 2 => 'VENDEDOR', 6 => 'COLABORADOR', 7 => 'CAJERO'] as $id => $nombre) {
                DB::table('roles')->insert(['id' => $id, 'nombre' => $nombre]);
            }

            $sucursal = DB::table('sucursales')->insertGetId([
                'nombre' => 'Sucursal principal',
                'codigo_sucursal' => '0',
                'tipo' => 'VENTA',
            ]);
            $puntoVenta = DB::table('punto_ventas')->insertGetId([
                'sucursal_id' => $sucursal,
                'codigo' => '0',
                'nombre' => 'Punto de venta principal',
            ]);
            DB::table('categorias')->insert(['nombre' => 'General']);

            User::create([
                'name' => 'Administrador',
                'nombres' => 'Administrador',
                'email' => $email,
                'password' => $password,
                'rol_id' => 1,
                'punto_venta_id' => $puntoVenta,
            ]);
        });

        $this->command?->info("Administrador: {$email}");
        $this->command?->info("Clave inicial: {$password}");
    }
}
