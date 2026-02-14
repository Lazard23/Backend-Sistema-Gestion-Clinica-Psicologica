<?php

namespace App\Jobs;

use App\Mail\EmotionalCheckinAlert;
use App\Models\EmotionalCheckin;
use App\Services\AIService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class AnalyzeEmotionalCheckin implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;

    public $backoff = [30, 60, 120];

    public $timeout = 120;

    protected EmotionalCheckin $checkin;

    public function __construct(EmotionalCheckin $checkin)
    {
        $this->checkin = $checkin;
    }

    public function handle(AIService $aiService): void
    {
        try {
            // Marcar como procesando
            $this->checkin->update(['analysis_status' => 'processing']);

            // Llamar al servicio de IA
            $result = $aiService->analyzeConversation($this->checkin->chat_history);

            if (! $result['success']) {
                throw new \Exception($result['error']);
            }

            // Actualizar el checkin con el analisis
            $this->checkin->update([
                'conversation_summary' => $result['data']['summary'],
                'risk_level' => $result['data']['risk_level'],
                'main_emotion' => $result['data']['main_emotion'],
                'key_topics' => $result['data']['key_topics'],
                'ai_analysis' => $result['data'],
                'ai_provider' => $result['provider'],
                'ai_model' => $result['model'],
                'analysis_status' => 'completed',
            ]);

            // Enviar notificacion si es riesgo alto o medio
            if (in_array($result['data']['risk_level'], ['high', 'medium'])) {
                $this->sendAlert();
            }

            Log::info('Analisis emocional completado', [
                'checkin_id' => $this->checkin->id,
                'user_id' => $this->checkin->user_id,
                'risk_level' => $result['data']['risk_level'],
            ]);

        } catch (\Exception $e) {
            $this->fail($e);
        }
    }

    public function failed(\Throwable $exception): void
    {
        $this->checkin->update([
            'analysis_status' => 'failed',
            'analysis_error' => $exception->getMessage(),
        ]);

        Log::error('Fallo el analisis emocional', [
            'checkin_id' => $this->checkin->id,
            'error' => $exception->getMessage(),
        ]);
    }

    protected function sendAlert(): void
    {
        $email = config('services.psychology_team_email', 'pg21005@ues.edu.sv');

        try {
            Mail::to($email)->send(new EmotionalCheckinAlert($this->checkin));

            $this->checkin->update(['notified_at' => now()]);

            Log::info('Alerta enviada al equipo de psicologia', [
                'checkin_id' => $this->checkin->id,
                'email' => $email,
            ]);
        } catch (\Exception $e) {
            Log::error('Error enviando alerta de psicologia', [
                'checkin_id' => $this->checkin->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
