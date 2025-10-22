<?php

namespace App\Console\Commands;

use App\Models\AcademicCycle;
use App\Models\User;
use App\Notifications\AcademicCycleNotification;
use App\Events\AcademicCycleEvent;
use Illuminate\Console\Command;
use Carbon\Carbon;

class CheckCycleEnd extends Command
{
    protected $signature = 'cycle:check-end';
    protected $description = 'Verifica si el ciclo académico ha finalizado y notifica a los estudiantes';

    public function handle()
    {
        $activeCycle = AcademicCycle::getActiveCycle();

        if (!$activeCycle) {
            $this->info('No hay ciclo activo configurado.');
            return;
        }

        $today = Carbon::today();

        // Verificar si hoy es el día de fin de ciclo
        if ($today->equalTo($activeCycle->start_date)) {
            $this->info('¡Hoy inicia el ciclo académico! Notificando estudiantes...');

            // Obtener todos los estudiantes
            $students = User::role('Estudiante', 'api')->get();

            foreach ($students as $student) {
                // Marcar que el estudiante necesita actualizar materias
                $student->subjects_updated_for_cycle = false;
                $student->current_cycle_id = $activeCycle->id;
                $student->save();

                // Enviar notificación
                $student->notify(new AcademicCycleNotification(
                    $activeCycle->cycle_type,
                    $activeCycle->end_date
                ));

                // Obtener la última notificación
                $notification = $student->notifications()->latest()->first();

                // Emitir evento por Reverb
                event(new AcademicCycleEvent($notification, $student->id));
            }

            $this->info("Se notificó a {$students->count()} estudiantes.");
        } else {
            $this->info('Hoy no es el día de inicio de ciclo.');
        }
    }
}
