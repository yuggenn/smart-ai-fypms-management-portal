<?php

namespace App\Exports\Sheets;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\WithTitle;

class SupervisorWorkloadSheet implements FromView, WithTitle
{
    public function title(): string { return 'Supervisor Workload'; }

    public function view(): View
    {
        $lecturers = User::where('role','lecturer')
            ->withCount(['supervisedStudents as taken'])
            ->orderBy('name')
            ->get()
            ->map(function ($lec) {
                $lec->quota = $lec->quota ?? 0;
                $lec->is_available = $lec->is_available ?? 0;
                $lec->remaining = max(0, (int)$lec->quota - (int)$lec->taken);
                return $lec;
            });

        return view('admin.reports.excel.supervisors', compact('lecturers'));
    }
}