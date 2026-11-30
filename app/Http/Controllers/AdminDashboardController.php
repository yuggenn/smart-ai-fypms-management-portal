<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\User;

class AdminDashboardController extends Controller
{
    private function ensureAdmin(): void
    {
        if (!auth()->check() || auth()->user()->role !== 'admin') abort(403);
    }

    public function index(Request $request)
    {
        $this->ensureAdmin();

        // ----------------------------
        // KPI Cards Data
        // ----------------------------
        $totalUsers = Schema::hasTable('users') ? (int) DB::table('users')->count() : 0;

        $studentCount = (Schema::hasTable('users') && Schema::hasColumn('users', 'role'))
            ? (int) DB::table('users')->where('role', 'student')->count() : 0;

        $lecturerCount = (Schema::hasTable('users') && Schema::hasColumn('users', 'role'))
            ? (int) DB::table('users')->where('role', 'lecturer')->count() : 0;

        $unassignedCount = (Schema::hasTable('users') && Schema::hasColumn('users', 'role'))
            ? (int) DB::table('users')->where('role', 'student')->whereNull('supervisor_id')->count() : 0;

        $pendingProposals = 0;
        if (Schema::hasTable('proposals')) {
            $q = DB::table('proposals');
            if (Schema::hasColumn('proposals', 'status')) {
                $q->whereIn('status', ['pending', 'submitted']);
            } elseif (Schema::hasColumn('proposals', 'proposal_status')) {
                $q->whereIn('proposal_status', ['pending', 'submitted']);
            }
            $pendingProposals = (int) $q->count();
        }

        $publishedArchives = (Schema::hasTable('archive_items') && Schema::hasColumn('archive_items', 'is_published'))
            ? (int) DB::table('archive_items')->where('is_published', 1)->count() : 0;

        // ----------------------------
        // Student Progress & Meetings Math
        // ----------------------------
        $totalAssignments = Schema::hasTable('assignments') ? DB::table('assignments')->count() : 0;

        // Map through all students to attach their specific progress and meeting stats
        $allStudents = User::where('role', 'student')->get()->map(function($student) use ($totalAssignments) {
            
            // 1. Calculate Assignment Progress %
            $completed = Schema::hasTable('assignment_submissions') 
                ? DB::table('assignment_submissions')->where('student_id', $student->id)->count() : 0;
            $student->progress_percentage = $totalAssignments > 0 ? round(($completed / $totalAssignments) * 100) : 0;

            // 2. Calculate Completed Meetings (FIXED: Added all casing variations and fallbacks)
            $student->completed_meetings = 0;
            if (Schema::hasTable('consultations')) {
                $student->completed_meetings = DB::table('consultations')
                    ->where(function($q) use ($student) {
                        $q->where('student_id', $student->id);
                        if (Schema::hasColumn('consultations', 'user_id')) {
                            $q->orWhere('user_id', $student->id);
                        }
                    })
                    ->where(function($q) {
                        $q->whereIn('status', [
                            'completed', 'Completed', 'COMPLETED',
                            'approved', 'Approved', 'APPROVED',
                            'accepted', 'Accepted', 'ACCEPTED',
                            'verified', 'Verified', 'VERIFIED'
                        ]);
                    })
                    ->count();
            }
            
            return $student;
        });

        // Calculate At-Risk count (Progress < 40%)
        $atRiskCount = $allStudents->where('progress_percentage', '<', 40)->count();

        // ----------------------------
        // Charts Data Preparation
        // ----------------------------
        $chartStudentNames = [];
        $chartCompletedMeetings = [];
        $chartPendingMeetings = [];

        $totalMeetingTarget = 6; // FYP target

        // Only take the first 6 for the chart so it doesn't look messy
        foreach($allStudents->take(6) as $student) {
            $chartStudentNames[] = $student->name;
            $chartCompletedMeetings[] = (int) $student->completed_meetings;
            // Ensure pending doesn't drop below 0
            $chartPendingMeetings[] = max(0, $totalMeetingTarget - (int) $student->completed_meetings);
        }

        // User role distribution for Donut Chart
        $roleLabels = ['Students', 'Lecturers', 'Admins'];
        $adminCount = max(0, $totalUsers - $studentCount - $lecturerCount);
        $roleCounts = [$studentCount, $lecturerCount, $adminCount];

        return view('admin.dashboard', compact(
            'totalUsers',
            'studentCount',
            'lecturerCount',
            'unassignedCount',
            'pendingProposals',
            'publishedArchives',
            'atRiskCount',
            'allStudents',
            'chartStudentNames',
            'chartCompletedMeetings',
            'chartPendingMeetings',
            'roleLabels',
            'roleCounts'
        ));
    }
}