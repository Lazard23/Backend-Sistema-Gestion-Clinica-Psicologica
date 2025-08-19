<?php

namespace App\Http\Controllers\Admin\Analytics\Reportes;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class UsuariosRegistradosController extends Controller
{
    public function index()
    {
        // Obtener usuarios con campos deseados
        $usuarios = User::select('id', 'name', 'email', 'created_at')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($usuarios);
    }
}
