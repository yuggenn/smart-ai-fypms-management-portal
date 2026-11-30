<?php

namespace App\Http\Controllers;

use App\Exports\AdminReportExport;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class AdminReportController extends Controller
{
    private function ensureAdmin(): void
    {
        if (auth()->user()->role !== 'admin') abort(403);
    }

    public function index(Request $request)
    {
        $this->ensureAdmin();

        // filters
        $from = $request->query('from'); // YYYY-MM-DD
        $to   = $request->query('to');   // YYYY-MM-DD

        // Proposals filtered by date
        $proposalQuery = Proposal::query();

        if ($from) $proposalQuery->whereDate('created_at', '>=', $from);
        if ($to)   $proposalQuery->whereDate('created_at', '<=', $to);

        $totalProposals = (clone $proposalQuery)->count();
        $pendingCount   = (clone $proposalQuery)->where('status', 'pending')->count();
        $approvedCount  = (clone $proposalQuery)->where('status', 'approved')->count();
        $rejectedCount  = (clone $proposalQuery)->where('status', 'rejected')->count();

        // Supervisor workloads
        $lecturers = User::where('role', 'lecturer')
            ->withCount(['supervisedStudents as taken'])
            ->orderBy('name')
            ->get()
            ->map(function ($lec) {
                // if your DB doesn't have quota/is_available yet, set defaults to avoid crash
                $lec->quota = $lec->quota ?? 0;
                $lec->is_available = $lec->is_available ?? 0;

                $lec->remaining = max(0, (int)$lec->quota - (int)$lec->taken);
                return $lec;
            });

        // Student latest proposal status + supervisor
        $students = User::where('role', 'student')
            ->with(['supervisor', 'latestProposal'])
            ->orderBy('name')
            ->get();

        return view('admin.reports.index', compact(
            'from','to',
            'totalProposals','pendingCount','approvedCount','rejectedCount',
            'lecturers','students'
        ));
    }

    public function exportExcel(Request $request)
    {
        $this->ensureAdmin();

        $from = $request->query('from');
        $to   = $request->query('to');

        $filename = 'FYPMS_Report_' . now()->format('Y-m-d_His') . '.xlsx';

        return Excel::download(new AdminReportExport($from, $to), $filename);
    }

    public function exportPdf(Request $request)
    {
        $this->ensureAdmin();

        // reuse same data logic as index
        $from = $request->query('from');
        $to   = $request->query('to');

        $proposalQuery = Proposal::query();
        if ($from) $proposalQuery->whereDate('created_at', '>=', $from);
        if ($to)   $proposalQuery->whereDate('created_at', '<=', $to);

        $data = [
            'from' => $from,
            'to' => $to,
            'totalProposals' => (clone $proposalQuery)->count(),
            'pendingCount'   => (clone $proposalQuery)->where('status','pending')->count(),
            'approvedCount'  => (clone $proposalQuery)->where('status','approved')->count(),
            'rejectedCount'  => (clone $proposalQuery)->where('status','rejected')->count(),
            'lecturers' => User::where('role','lecturer')
                ->withCount(['supervisedStudents as taken'])
                ->orderBy('name')
                ->get()
                ->map(function ($lec) {
                    $lec->quota = $lec->quota ?? 0;
                    $lec->is_available = $lec->is_available ?? 0;
                    $lec->remaining = max(0, (int)$lec->quota - (int)$lec->taken);
                    return $lec;
                }),
            'students' => User::where('role','student')
                ->with(['supervisor','latestProposal'])
                ->orderBy('name')
                ->get(),
            'generatedAt' => now(),
        ];

        $pdf = Pdf::loadView('admin.reports.pdf', $data)->setPaper('a4', 'portrait');

        return $pdf->download('FYPMS_Report_' . now()->format('Y-m-d_His') . '.pdf');
    }
}