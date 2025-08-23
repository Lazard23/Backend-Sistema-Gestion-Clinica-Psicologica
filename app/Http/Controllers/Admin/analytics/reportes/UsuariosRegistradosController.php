<?php

namespace App\Http\Controllers\Admin\Analytics\Reportes;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UsuariosRegistradosController extends Controller
{
    public function index(Request $request)
    {
        $perPage = (int) $request->input('per_page', 10);
        $perPage = max(1, min($perPage, 100));
        $page = (int) $request->input('page', 1);

        // Incluir usuarios inactivos (soft-deleted) y exponer deleted_at para la UI
        $q = User::withTrashed()
            ->select('id', 'name', 'surname', 'email', 'email_verified_at', 'birth_date', 'gender', 'address', 'created_at', 'deleted_at')
            ->with(['roles:id,name'])
            ->orderBy('created_at', 'desc');

        if ($request->filled('from')) {
            $q->whereDate('created_at', '>=', $request->input('from'));
        }
        if ($request->filled('to')) {
            $q->whereDate('created_at', '<=', $request->input('to'));
        }
        if ($request->filled('search')) {
            $search = $request->input('search');
            $q->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%$search%")->orWhere('email', 'like', "%$search%");
            });
        }

        $paginator = $q->paginate($perPage, ['*'], 'page', $page);

        $data = collect($paginator->items())->map(function ($u) {
            return [
                'id' => $u->id,
                'name' => $u->name,
                'surname' => $u->surname,
                'full_name' => trim(($u->name ?? '') . ' ' . ($u->surname ?? '')),
                'email' => $u->email,
                'email_verified_at' => $u->email_verified_at,
                'birth_date' => $u->birth_date,
                'gender' => $u->gender,
                'address' => $u->address,
                'roles' => collect($u->roles)->pluck('name')->values(),
                'created_at' => $u->created_at,
                'deleted_at' => $u->deleted_at,
            ];
        })->all();

        return response()->json([
            'data' => $data,
            'total' => $paginator->total(),
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'last_page' => $paginator->lastPage(),
        ]);
    }

    /**
     * Exporta primeros 1000 usuarios (según filtros/orden actual) en CSV.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $q = User::withTrashed()
            ->with(['roles:id,name'])
            ->select('id', 'name', 'surname', 'email', 'created_at')
            ->orderBy('created_at', 'desc');

        if ($request->filled('from')) {
            $q->whereDate('created_at', '>=', $request->input('from'));
        }
        if ($request->filled('to')) {
            $q->whereDate('created_at', '<=', $request->input('to'));
        }
        if ($request->filled('search')) {
            $search = $request->input('search');
            $q->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%$search%")
                    ->orWhere('surname', 'like', "%$search%")
                    ->orWhere('email', 'like', "%$search%");
            });
        }

        $filename = 'usuarios_registrados_' . now()->format('Ymd_His') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        return response()->streamDownload(function () use ($q) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['#', 'Nombre', 'Apellidos', 'Email', 'Roles', 'Fecha de Registro']);
            $q->limit(1000)->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $u) {
                    $roles = collect($u->roles)->pluck('name')->implode(', ');
                    fputcsv($out, [
                        $u->id,
                        $u->name,
                        $u->surname,
                        $u->email,
                        $roles,
                        optional($u->created_at)->toDateTimeString(),
                    ]);
                }
            });
            fclose($out);
        }, $filename, $headers);
    }

    /**
     * Exporta primeros 1000 usuarios (según filtros/orden actual) en XLSX.
     * Requiere phpoffice/phpspreadsheet.
     */
    public function exportXlsx(Request $request): StreamedResponse
    {
        $q = User::withTrashed()
            ->with(['roles:id,name'])
            ->select('id', 'name', 'surname', 'email', 'created_at')
            ->orderBy('created_at', 'desc');

        if ($request->filled('from')) {
            $q->whereDate('created_at', '>=', $request->input('from'));
        }
        if ($request->filled('to')) {
            $q->whereDate('created_at', '<=', $request->input('to'));
        }
        if ($request->filled('search')) {
            $search = $request->input('search');
            $q->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%$search%")
                    ->orWhere('surname', 'like', "%$search%")
                    ->orWhere('email', 'like', "%$search%");
            });
        }

        $filename = 'usuarios_registrados_' . now()->format('Ymd_His') . '.xlsx';
        $headers = [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        return response()->streamDownload(function () use ($q) {
            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->fromArray(['#', 'Nombre', 'Apellidos', 'Email', 'Roles', 'Fecha de Registro'], null, 'A1');
            $rowNum = 2;
            $q->limit(1000)->chunk(500, function ($rows) use ($sheet, &$rowNum) {
                foreach ($rows as $u) {
                    $roles = collect($u->roles)->pluck('name')->implode(', ');
                    $sheet->fromArray([
                        $u->id,
                        $u->name,
                        $u->surname,
                        $u->email,
                        $roles,
                        optional($u->created_at)->toDateTimeString(),
                    ], null, 'A' . $rowNum);
                    $rowNum++;
                }
            });
            foreach (range('A', $sheet->getHighestColumn()) as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);
        }, $filename, $headers);
    }

    public function inactivate($id)
    {
        $u = User::findOrFail($id);
        // Autorizar contra el modelo objetivo para permitir reglas de Policy por-usuario
        $this->authorize('delete', $u);
        $u->delete();
        return response()->json(['message' => 200]);
    }

    public function restore($id)
    {
        $this->authorize('update', User::class);
        $u = User::withTrashed()->findOrFail($id);
        if ($u->trashed()) {
            $u->restore();
        }
        return response()->json(['message' => 200]);
    }
}
