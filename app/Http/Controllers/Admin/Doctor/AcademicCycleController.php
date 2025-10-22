<?php

namespace App\Http\Controllers\Admin\Doctor;

use App\Http\Controllers\Controller;
use App\Models\AcademicCycle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AcademicCycleController extends Controller
{
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'cycle_type' => 'required|in:EVEN,ODD',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $cycleType = $request->cycle_type;
        $startDate = new \DateTime($request->start_date);
        $endDate = new \DateTime($request->end_date);
        $year = (int) $startDate->format('Y');

        // Validar que las fechas sean del mismo año
        if ($startDate->format('Y') !== $endDate->format('Y')) {
            return response()->json([
                'success' => false,
                'message' => 'Las fechas de inicio y fin deben pertenecer al mismo año.'
            ], 422);
        }

        // Verificar si ya existe un ciclo del mismo tipo en el mismo año
        $existingCycle = AcademicCycle::where('cycle_type', $cycleType)
            ->whereYear('start_date', $year)
            ->first();

        if ($existingCycle) {
            return response()->json([
                'success' => false,
                'message' => "Ya existe un ciclo {$this->getCycleName($cycleType)} para el año {$year}."
            ], 422);
        }

        // Reglas específicas según tipo
        if ($cycleType === 'ODD') {
            // Ciclo Impar (Ciclo I) → Debe iniciar entre enero y junio
            if ((int)$startDate->format('m') > 6) {
                return response()->json([
                    'success' => false,
                    'message' => 'El ciclo Impar (Ciclo I) debe iniciar en los primeros 6 meses del año.'
                ], 422);
            }

            // Si ya existe un ciclo PAR en ese año, validar que las fechas sean anteriores
            $evenCycle = AcademicCycle::where('cycle_type', 'EVEN')
                ->whereYear('start_date', $year)
                ->first();
            if ($evenCycle && $endDate >= new \DateTime($evenCycle->start_date)) {
                return response()->json([
                    'success' => false,
                    'message' => 'El ciclo Impar no puede tener fechas que se superpongan o sean posteriores al ciclo Par del mismo año.'
                ], 422);
            }
        }

        if ($cycleType === 'EVEN') {
            // Ciclo Par (Ciclo II) → Debe iniciar entre julio y diciembre
            if ((int)$startDate->format('m') < 7) {
                return response()->json([
                    'success' => false,
                    'message' => 'El ciclo Par (Ciclo II) debe iniciar en la segunda mitad del año (julio a diciembre).'
                ], 422);
            }

            // Si ya existe un ciclo IMPAR en ese año, validar que comience después de ese
            $oddCycle = AcademicCycle::where('cycle_type', 'ODD')
                ->whereYear('start_date', $year)
                ->first();
            if ($oddCycle && $startDate <= new \DateTime($oddCycle->end_date)) {
                return response()->json([
                    'success' => false,
                    'message' => 'El ciclo Par debe comenzar después de que finalice el ciclo Impar del mismo año.'
                ], 422);
            }
        }

        // Desactivar ciclo anterior activo
        AcademicCycle::where('is_active', true)->update(['is_active' => false]);

        // Crear nuevo ciclo
        $cycle = AcademicCycle::create([
            'cycle_type' => $cycleType,
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $endDate->format('Y-m-d'),
            'is_active' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Ciclo académico configurado exitosamente.',
            'data' => $cycle
        ], 201);
    }

    /**
     * Helper para mostrar nombres de ciclos
     */
    private function getCycleName($type)
    {
        return $type === 'EVEN' ? 'Par (Ciclo II)' : 'Impar (Ciclo I)';
    }

    public function getActiveCycle()
    {
        $cycle = AcademicCycle::getActiveCycle();

        if (!$cycle) {
            return response()->json(['message' => 'No hay ciclo activo'], 404);
        }

        return response()->json(['data' => $cycle]);
    }

    public function index()
    {
        $cycles = AcademicCycle::orderBy('created_at', 'desc')->get();
        return response()->json(['data' => $cycles]);
    }

    public function update(Request $request, $id)
    {
        $cycle = AcademicCycle::find($id);
        if (!$cycle) {
            return response()->json(['success' => false, 'message' => 'Ciclo no encontrado'], 404);
        }

        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
        ]);

        $cycle->update([
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Fechas del ciclo actualizadas correctamente',
            'data' => $cycle
        ]);
    }

    public function destroy($id)
    {
        $cycle = AcademicCycle::find($id);
        if (!$cycle) {
            return response()->json(['success' => false, 'message' => 'Ciclo no encontrado'], 404);
        }

        $cycle->delete();

        return response()->json([
            'success' => true,
            'message' => 'Ciclo académico eliminado correctamente'
        ]);
    }
}
