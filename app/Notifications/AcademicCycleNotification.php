<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AcademicCycleNotification extends Notification
{
    use Queueable;

    public $cycleType;
    public $cycleEndDate;

    public function __construct($cycleType, $cycleEndDate)
    {
        $this->cycleType = $cycleType;
        $this->cycleEndDate = $cycleEndDate;
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'mensaje' => "El ciclo académico ha finalizado. Por favor, actualiza tus materias para el nuevo ciclo.",
            'tipo' => 'cycle_end',
            'cycle_type' => $this->cycleType,
            'cycle_end_date' => $this->cycleEndDate,
            'requires_action' => true
        ];
    }

    public function toArray(object $notifiable): array
    {
        return [];
    }
}
