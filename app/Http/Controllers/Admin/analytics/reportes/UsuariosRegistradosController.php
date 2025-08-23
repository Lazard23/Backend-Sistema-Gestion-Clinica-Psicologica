<?php

namespace App\Http\Controllers\Admin\Analytics\Reportes;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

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
