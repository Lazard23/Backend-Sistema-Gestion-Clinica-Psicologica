<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmotionalCheckin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmotionalCheckinAdminController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:api', 'role:Super-Admin|Psicologa']);
    }

    /**
     * Listar todos los check-ins (con filtros)
     */
    public function index(Request $request): JsonResponse
    {
        $query = EmotionalCheckin::with('user');

        // Filtros
        if ($request->has('risk_level')) {
            $query->where('risk_level', $request->risk_level);
        }

        if ($request->has('analysis_status')) {
            $query->where('analysis_status', $request->analysis_status);
        }

        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->has('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // Busqueda por nombre/email del usuario
        if ($request->has('search')) {
            $search = $request->search;
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $checkins = $query->orderBy('created_at', 'desc')
            ->paginate($request->get('per_page', 20));

        return response()->json([
            'success' => true,
            'data' => $checkins,
        ]);
    }

    /**
     * Ver detalle completo de un check-in
     */
    public function show(int $id): JsonResponse
    {
        $checkin = EmotionalCheckin::with('user')->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $checkin,
        ]);
    }

    /**
     * Obtener estadisticas del dashboard
     */
    public function dashboardStats(): JsonResponse
    {
        $stats = [
            'total_checkins' => EmotionalCheckin::count(),
            'pending_analysis' => EmotionalCheckin::where('analysis_status', 'pending')->count(),
            'high_risk' => EmotionalCheckin::where('risk_level', 'high')->count(),
            'medium_risk' => EmotionalCheckin::where('risk_level', 'medium')->count(),
            'low_risk' => EmotionalCheckin::where('risk_level', 'low')->count(),
            'today_checkins' => EmotionalCheckin::whereDate('created_at', today())->count(),
            'recent_high_risk' => EmotionalCheckin::where('risk_level', 'high')
                ->where('created_at', '>=', now()->subDays(7))
                ->with('user')
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get(),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    /**
     * Reprocesar un analisis fallido
     */
    public function reanalyze(int $id): JsonResponse
    {
        $checkin = EmotionalCheckin::findOrFail($id);

        if ($checkin->analysis_status !== 'failed') {
            return response()->json([
                'success' => false,
                'message' => 'Solo se pueden reprocesar analisis fallidos',
            ], 400);
        }

        $checkin->update([
            'analysis_status' => 'pending',
            'analysis_error' => null,
        ]);

        \App\Jobs\AnalyzeEmotionalCheckin::dispatch($checkin);

        return response()->json([
            'success' => true,
            'message' => 'Analisis reprocesado exitosamente',
        ]);
    }
}
