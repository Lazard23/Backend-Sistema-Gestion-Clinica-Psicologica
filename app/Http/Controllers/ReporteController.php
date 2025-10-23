<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ReporteCiclosExport;

class ReporteController extends Controller
{
    public function exportar()
    {
        // Genera y descarga el archivo Excel
        return Excel::download(new ReporteCiclosExport, 'reporte_ciclos.xlsx');
    }
}