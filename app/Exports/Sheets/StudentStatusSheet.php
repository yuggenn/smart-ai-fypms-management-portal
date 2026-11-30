<?php

namespace App\Exports\Sheets;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\WithTitle;

class StudentStatusSheet implements FromView, WithTitle
{
    public function title(): string { return 'Students'; }

    public function view(): View
    {
        $students = User::where('role','student')
            ->with(['supervisor','latestProposal'])
            ->orderBy('name')
            ->get();

        return view('admin.reports.excel.students', compact('students'));
    }
}