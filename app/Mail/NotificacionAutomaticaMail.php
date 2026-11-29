<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class NotificacionAutomaticaMail extends Mailable
{
    use Queueable, SerializesModels;

    public $mensaje;
    public $nombreReporte;
    public $pdfPath;


    /**
     * Create a new message instance.
     */
    // Constructor con 2 parámetros
    public function __construct($nombreReporte, $pdfPath = null)
    {
        $this->nombreReporte = $nombreReporte;
        $this->pdfPath = $pdfPath;

        Log::info("📧 Mailable creado - Reporte: {$nombreReporte}, PDF: " . ($pdfPath ?? 'NULL'));
    }

    public function build()
    {
        Log::info("📧 Construyendo email para: {$this->nombreReporte}");

        $email = $this->subject("Reporte: {$this->nombreReporte} - " . now()->format('d/m/Y'))
            ->view('emails.notificacion')
            ->with([
                'nombreReporte' => $this->nombreReporte,
                'fecha' => now()->format('d/m/Y H:i:s')
            ]);

        // Solo adjuntar PDF si existe
        if ($this->pdfPath && file_exists($this->pdfPath)) {
            Log::info("✅ Adjuntando PDF: " . $this->pdfPath);

            $email->attach($this->pdfPath, [
                'as' => "reporte-" . now()->format('Y-m-d-H-i-s') . '.pdf',
                'mime' => 'application/pdf',
            ]);
            Log::info("✅ PDF adjuntado correctamente");
        } else {
            Log::info("ℹ️  No hay PDF para adjuntar");
        }

        return $email;
    }

    public function attachments(): array
    {
        return [];
    }
}
