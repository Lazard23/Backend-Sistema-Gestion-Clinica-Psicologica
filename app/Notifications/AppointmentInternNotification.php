<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Models\Appointment\Appointment;

class AppointmentInternNotification extends Notification
{
    use Queueable;

    public $appointment;

    /**
     * Create a new notification instance.
     */
    public function __construct($appointment)
    {
        //
        $this->appointment = $appointment;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database']; // Guardar en base de datos
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
                    ->line('The introduction to the notification.')
                    ->action('Notification Action', url('/'))
                    ->line('Thank you for using our application!');
    }

    public function toDatabase($notifiable)
    {
        $hourStart = $this->appointment
            ->doctor_schedule_join_hour
            ->doctor_schedule_hour
            ->hour_start;

        $hourEnd = $this->appointment
            ->doctor_schedule_join_hour
            ->doctor_schedule_hour
            ->hour_end;

        $response = [
            'mensaje' => "Se ha agendado una cita para ti con el estudiante {$this->appointment->patient->name}.",
            'fecha'   => $this->appointment->date_appointment,
            'hora' => \Carbon\Carbon::parse($hourStart)->format('H:i')
                    . ' - '
                    . \Carbon\Carbon::parse($hourEnd)->format('H:i'),
            'cita_id' => $this->appointment->id
        ];

        return $response;
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
