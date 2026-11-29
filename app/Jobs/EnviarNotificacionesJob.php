<?php

namespace App\Jobs;

use App\Mail\NotificacionAutomaticaMail;
use App\Models\Configuracion;
use App\Models\Sucursal;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use PDF;
class EnviarNotificacionesJob implements ShouldQueue
{
    // use Queueable;
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {

        Log::info("🔥 ENTRÓ AL JOB: " . now());

        try {
            $this->procesarEnvio();
        } catch (\Throwable $e) {
            Log::error("💥 ERROR EN JOB: " . $e->getMessage());
        }
    }

    private function procesarEnvio(): void
    {
        echo "=== INICIANDO PROCESAR ENVIO ===\n";

        try {

            // 1. Obtener destinatarios y CC desde la configuración
            $destinatarios = Configuracion::obtenerEmails('CORREO', 'DESTINATARIO');
            $conCopias = Configuracion::obtenerEmails('CORREO', 'CON_COPIA');

            echo "📧 Destinatarios: " . implode(', ', $destinatarios) . "\n";
            echo "📋 Con Copia (CC): " . implode(', ', $conCopias) . "\n";

            if (empty($destinatarios)) {
                echo "❌ No hay destinatarios configurados\n";
                return;
            }

            // 2. Generar PDF
            $pdfPath = $this->generarPDF();
            echo "✅ PDF generado: " . $pdfPath . "\n";

            // 3. Enviar email CON PDF y CC (si hay)
            $enviados = 0;
            foreach ($destinatarios as $correo) {
                try {
                    // Crear el email base
                    $email = Mail::to($correo);

                    // Agregar CC solo si hay destinatarios en copia
                    if (!empty($conCopias)) {
                        $email->cc($conCopias);
                        echo "📋 CC enviados a: " . implode(', ', $conCopias) . "\n";
                        // Log::info("📋 CC enviados a: {$correo}");
                    }

                    // Enviar el email
                    $email->send(new \App\Mail\NotificacionAutomaticaMail(
                        "Reporte Automático - " . now()->format('d/m/Y'),
                        $pdfPath
                    ));

                    // echo "✅ Email CON PDF enviado a: {$correo}\n";
                    Log::info("✅ Email CON PDF enviado a: {$correo}");
                    $enviados++;
                } catch (\Exception $e) {
                    // echo "❌ Error enviando a {$correo}: " . $e->getMessage() . "\n";
                    Log::error("❌ Error enviando a {$correo}: " . $e->getMessage());
                }
            }

            echo "🎯 PROCESO COMPLETADO - {$enviados} email(s) enviado(s)\n";


        } catch (\Exception $e) {
            // echo "💥 ERROR GENERAL: " . $e->getMessage() . "\n";
            Log::error("💥 ERROR GENERAL: " . $e->getMessage());
        }
    }

    private function generarPDF(): string
    {
        // Obtener datos para el reporte
        $datosReporte = $this->obtenerDatosReporte();

        $pdf = PDF::loadView('emails.reporte-automatico', [
            'datos' => $datosReporte,
            'fecha' => now()->format('d/m/Y H:i:s'),
            'titulo' => 'Reporte Automático del Sistema'
        ]);

        // Mejorar calidad del PDF
        $pdf->setPaper('A4', 'portrait');
        $pdf->setOptions([
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled' => true,
            'defaultFont' => 'Arial'
        ]);

        $fileName = "reporte-automatico-" . now()->format('Y-m-d-H-i') . '.pdf';
        $pdfPath = storage_path("app/pdf/{$fileName}");

        // Asegurar que existe el directorio
        if (!file_exists(dirname($pdfPath))) {
            mkdir(dirname($pdfPath), 0755, true);
        }

        $pdf->save($pdfPath);

        Log::info("📄 PDF generado: {$pdfPath}");

        return $pdfPath;
    }

    private function obtenerDatosReporte(): array
    {
        // EJEMPLO - PERSONALIZA ESTO CON TUS TABLAS REALES
        try {

            //SACAMOS LA FECHA ACTUAL
            // $enviaDias = $this->obtenerEnviaDias();
            $enviaDias = Configuracion::obtener('CORREO', 'ENVIA_DIAS');

            if ($enviaDias) {
                $frecuenciaDias = Configuracion::obtenerFrecuenciaDias();
                $rango = $this->calcularRangoFechas($frecuenciaDias);
            } else {
                $frecuenciaMinutos = Configuracion::obtenerFrecuenciaMinutos();
                $rango = $this->calcularRangoFechas(1);
            }

            $sucursales = Sucursal::all();

            return [
                'reporte_pagos' => [
                    'fecha_ini' => $rango['inicio'],
                    'fecha_fin' => $rango['fin'],
                    'sucursales' => $sucursales,
                ],
                'estadisticas_generales' => [
                    'total_usuarios' => DB::table('users')
                                            // ->where('estado', 'A')
                                            ->count(),
                    'total_configuraciones' => DB::table('configuraciones')
                                                    // ->where('estado', 'A')
                                                    ->count(),
                    'configuraciones_correo' => DB::table('configuraciones')
                        ->where('grupo', 'CORREO')
                        // ->where('estado', 'A')
                        ->count(),
                ],
                'configuraciones_activas' => DB::table('configuraciones')
                    // ->where('estado', 'A')
                    ->select('grupo', 'dominio', 'valor')
                    ->get()
                    ->groupBy('grupo'),
                'ultima_actualizacion' => now()->format('d/m/Y H:i:s'),
                'sistema' => [
                    'nombre' => env('APP_NAME', 'Laravel'),
                    'version' => '1.0',
                    'ambiente' => app()->environment()
                ]
            ];
        } catch (\Exception $e) {
            Log::error("❌ Error obteniendo datos para reporte: " . $e->getMessage());

            return [
                'estadisticas_generales' => [
                    'total_usuarios' => 'N/A',
                    'total_configuraciones' => 'N/A',
                    'configuraciones_correo' => 'N/A',
                ],
                'error' => $e->getMessage(),
                'ultima_actualizacion' => now()->format('d/m/Y H:i:s')
            ];
        }
    }

    public function failed(\Exception $exception): void
    {
        Log::error("❌ Job EnviarNotificacionesJob falló: " . $exception->getMessage());
    }

    private function calcularRangoFechas(int $dias): array
    {
        $fechaFin = now()->endOfDay();
        $fechaInicio = now()->subDays($dias - 1)->startOfDay();
        return [
            'inicio' => $fechaInicio,
            'fin' => $fechaFin,
            'dias' => $dias
        ];
    }
}
