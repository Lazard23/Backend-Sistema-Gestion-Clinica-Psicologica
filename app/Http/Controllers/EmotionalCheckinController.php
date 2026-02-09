<?php

namespace App\Http\Controllers;

use App\Jobs\AnalyzeEmotionalCheckin;
use App\Models\EmotionalCheckin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EmotionalCheckinController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:api');
    }

    /**
     * Crear un nuevo check-in emocional (cualquier usuario autenticado)
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'chat_history' => 'required|array|min:1',
            'chat_history.*.role' => 'required|in:bot,user',
            'chat_history.*.message' => 'required|string|max:5000',
            'chat_history.*.timestamp' => 'nullable|date',
        ]);

        $checkin = EmotionalCheckin::create([
            'user_id' => Auth::id(),
            'chat_history' => $validated['chat_history'],
            'analysis_status' => 'pending',
        ]);

        // Disparar analisis asincrono
        AnalyzeEmotionalCheckin::dispatch($checkin);

        return response()->json([
            'success' => true,
            'message' => 'Check-in registrado exitosamente. El analisis esta en proceso.',
            'data' => [
                'id' => $checkin->id,
                'status' => 'pending',
                'created_at' => $checkin->created_at,
            ],
        ], 201);
    }

    /**
     * Ver el historial del usuario autenticado
     */
    public function myHistory(Request $request): JsonResponse
    {
        $checkins = EmotionalCheckin::where('user_id', Auth::id())
            ->orderBy('created_at', 'desc')
            ->paginate($request->get('per_page', 10));

        return response()->json([
            'success' => true,
            'data' => $checkins,
        ]);
    }

    /**
     * Ver un check-in especifico del usuario autenticado
     */
    public function show(int $id): JsonResponse
    {
        $checkin = EmotionalCheckin::where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        return response()->json([
            'success' => true,
            'data' => $checkin,
        ]);
    }
}
