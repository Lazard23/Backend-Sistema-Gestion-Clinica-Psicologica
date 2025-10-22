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

        // Desactivar ciclo anterior
        AcademicCycle::where('is_active', true)->update(['is_active' => false]);

        // Crear nuevo ciclo
        $cycle = AcademicCycle::create([
            'cycle_type' => $request->cycle_type,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'is_active' => true,
        ]);

        return response()->json([
            'message' => 'Ciclo académico configurado exitosamente',
            'data' => $cycle
        ], 201);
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
