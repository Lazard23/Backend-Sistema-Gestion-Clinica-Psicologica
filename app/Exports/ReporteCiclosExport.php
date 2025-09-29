<?php

namespace App\Exports;

use App\Models\User;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Illuminate\Support\Facades\DB;

class ReporteCiclosExport implements FromCollection, WithHeadings, WithStyles
{
    public function collection()
    {
        return DB::table('users as u')
            ->join('subjects_users as su', 'su.user_id', '=', 'u.id')
            ->join('subjects as s', 's.id', '=', 'su.subject_id')
            ->join('degree_programs as d', 'd.id', '=', 's.degree_programs_id')
            ->join('group_sequence as g', 'g.id', '=', 'su.group_id')
            ->selectRaw("
                d.name as carrera,
                g.academic_cycle as ciclo,
                CASE WHEN u.gender = 1 THEN 'M' ELSE 'F' END as sexo,
                COUNT(*) as total
            ")
            ->groupBy('d.name', 'g.academic_cycle', 'sexo')
            ->orderBy('d.name')
            ->get();
    }

    public function headings(): array
    {
        return ['Carrera', 'Ciclo', 'Sexo', 'Total'];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}