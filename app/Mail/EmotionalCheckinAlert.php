<?php

namespace App\Mail;

use App\Models\EmotionalCheckin;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EmotionalCheckinAlert extends Mailable
{
    use Queueable, SerializesModels;

    public EmotionalCheckin $checkin;

    public function __construct(EmotionalCheckin $checkin)
    {
        $this->checkin = $checkin;
    }

    public function envelope(): Envelope
    {
        $subject = $this->checkin->risk_level === 'high'
            ? 'ALERTA: Estudiante en Riesgo Alto - Buzon de Desahogo'
            : 'Notificacion: Estudiante en Riesgo Medio - Buzon de Desahogo';

        return new Envelope(
            subject: $subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.emotional-checkin-alert',
            with: [
                'checkin' => $this->checkin,
                'user' => $this->checkin->user,
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
