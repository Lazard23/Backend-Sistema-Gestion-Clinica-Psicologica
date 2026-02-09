<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Alerta de Buzon de Desahogo</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #ffc107; color: white; padding: 20px; border-radius: 5px; }
        .header.high-risk { background: #dc3545; }
        .content { background: #f8f9fa; padding: 20px; margin-top: 20px; border-radius: 5px; }
        .alert-box { background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0; }
        .footer { margin-top: 30px; font-size: 12px; color: #6c757d; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { text-align: left; padding: 10px; border-bottom: 1px solid #ddd; }
        th { background: #e9ecef; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header {{ $checkin->risk_level === 'high' ? 'high-risk' : '' }}">
            <h1>{{ $checkin->risk_level === 'high' ? 'ALERTA DE RIESGO ALTO' : 'Notificacion de Riesgo Medio' }}</h1>
            <p>Un estudiante ha completado el Buzon de Desahogo y requiere atencion.</p>
        </div>

        <div class="content">
            <h2>Informacion del Estudiante</h2>
            <table>
                <tr>
                    <th>Nombre:</th>
                    <td>{{ $user->name }} {{ $user->surname }}</td>
                </tr>
                <tr>
                    <th>Email:</th>
                    <td>{{ $user->email }}</td>
                </tr>
                <tr>
                    <th>Carnet:</th>
                    <td>{{ $user->carnet ?? 'N/A' }}</td>
                </tr>
                <tr>
                    <th>Fecha del check-in:</th>
                    <td>{{ $checkin->created_at->format('d/m/Y H:i:s') }}</td>
                </tr>
            </table>

            <h2>Analisis de IA</h2>
            <div class="alert-box">
                <strong>Nivel de Riesgo:</strong> {{ strtoupper($checkin->risk_level) }}<br>
                <strong>Emocion Principal:</strong> {{ $checkin->main_emotion }}<br>
                <strong>Temas Clave:</strong> {{ implode(', ', $checkin->key_topics ?? []) }}
            </div>

            <h3>Resumen Ejecutivo:</h3>
            <p>{{ $checkin->conversation_summary }}</p>

            @if(!empty($checkin->ai_analysis['urgency_indicators']))
            <h3>Indicadores de Urgencia:</h3>
            <ul>
                @foreach($checkin->ai_analysis['urgency_indicators'] as $indicator)
                    <li>{{ $indicator }}</li>
                @endforeach
            </ul>
            @endif

            @if(!empty($checkin->ai_analysis['recommended_approach']))
            <h3>Enfoque Recomendado:</h3>
            <p>{{ $checkin->ai_analysis['recommended_approach'] }}</p>
            @endif
        </div>

        <div class="footer">
            <p>Este es un mensaje automatico del Sistema de Atencion Psicologica.</p>
            <p>Por favor, no responda a este correo.</p>
        </div>
    </div>
</body>
</html>
