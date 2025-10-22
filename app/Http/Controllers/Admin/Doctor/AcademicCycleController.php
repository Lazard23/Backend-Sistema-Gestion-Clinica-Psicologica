<?php

namespace App\Http\Controllers\Admin\Doctor;

use App\Http\Controllers\Controller;
use App\Models\AcademicCycle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

use Illuminate\Support\Facades\Artisan;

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

        Artisan::call('cycle:check-end');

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
            return response()->json([
                'success' => false,
                'message' => 'Ciclo no encontrado'
            ], 404);
        }

        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
        ]);

        $startDate = new \DateTime($request->start_date);
        $endDate = new \DateTime($request->end_date);
        $today = new \DateTime();
        $serverYear = (int) $today->format('Y');

        // ⚙️ Validar que el ciclo pertenece al año actual del servidor
        $cycleYear = (int) $startDate->format('Y');
        if ($cycleYear !== $serverYear) {
            return response()->json([
                'success' => false,
                'message' => "Solo se pueden modificar ciclos pertenecientes al año actual del servidor ({$serverYear})."
            ], 422);
        }

        // Actualizar fechas
        $cycle->update([
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $endDate->format('Y-m-d'),
        ]);

        /**
         * 🔁 Recalcular el ciclo activo:
         *  1️⃣ Desactivar todos los ciclos primero
         *  2️⃣ Buscar el ciclo correspondiente al año actual del servidor
         *  3️⃣ Activar el ciclo cuya fecha cubra el día actual
         *      (es decir: start_date <= hoy <= end_date)
         *  4️⃣ Si ninguno cubre hoy, activar el ciclo más reciente anterior a hoy
         */
        AcademicCycle::query()->update(['is_active' => false]);

        // 1️⃣ Buscar ciclo que cubra hoy dentro del año actual
        $currentCycle = AcademicCycle::whereYear('start_date', $serverYear)
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->first();

        // 2️⃣ Si no hay un ciclo que cubra el día actual,
        //     buscar el ciclo más reciente que haya iniciado antes de hoy (del mismo año)
        if (!$currentCycle) {
            $currentCycle = AcademicCycle::whereYear('start_date', $serverYear)
                ->whereDate('start_date', '<=', $today)
                ->orderBy('start_date', 'desc')
                ->first();
        }

        // 3️⃣ Activar el ciclo encontrado, si existe
        if ($currentCycle) {
            $currentCycle->update(['is_active' => true]);
        }

        // 4️⃣ Construir respuesta
        $message = $currentCycle
            ? "Fechas actualizadas correctamente. El ciclo {$this->getCycleName($currentCycle->cycle_type)} ({$currentCycle->start_date} - {$currentCycle->end_date}) es ahora el activo."
            : "Fechas actualizadas correctamente. No hay un ciclo activo actualmente.";


        Artisan::call('cycle:check-end');

        return response()->json([
            'success' => true,
            'message' => $message,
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
