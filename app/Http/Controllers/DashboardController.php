<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\AssignmentSubmission; 
use App\Models\Consultation;         
use App\Models\ArchiveItem; 
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        // ==========================================
        // 1. ADMIN & LECTURER BYPASS
        // Staff members go straight to their dashboards!
        // ==========================================
        if ($user->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        if ($user->role === 'lecturer') {
            return redirect()->route('lecturer.dashboard');
        }

        // ==========================================
        // 2. THE GATEKEEPER (For Students Only)
        // ==========================================
        if ($user->account_status === 'onboarding') { 
            return redirect()->route('onboarding');
        }

        if ($user->account_status === 'pending') {
            return redirect()->route('waiting.approval');
        }

        // ==========================================
        // 3. STUDENT DASHBOARD ROUTING
        // ==========================================
        if ($user->role === 'student') {
            $totalAssignments = Assignment::count();
            
            $completedAssignments = AssignmentSubmission::where('student_id', $user->id)
                                                      ->whereNotNull('file_path')
                                                      ->count();

            // FIXED DEADLINES LOGIC: 
            // 1. Find all assignments this student already submitted
            $submittedIds = AssignmentSubmission::where('student_id', $user->id)
                                                ->whereNotNull('file_path')
                                                ->pluck('assignment_id');

            // 2. Fetch up to 5 assignments they haven't submitted yet (including overdue!)
            $deadlines = Assignment::whereNotIn('id', $submittedIds)
                                   ->orderBy('due_date', 'asc')
                                   ->limit(5)
                                   ->get();

            $progress = ($totalAssignments > 0) ? ($completedAssignments / $totalAssignments) * 100 : 0;
            $totalMeetings = 6; 
            
            $completedMeetings = Consultation::where('student_id', $user->id)
                                             ->where('status', 'verified')
                                             ->count();

            // Fetch Past Projects Stats for the UI
            $totalPublished = ArchiveItem::count();
            
            // Group the archives to populate the colored progress bars
            $categoryStats = ArchiveItem::selectRaw('category as name, count(*) as count')
                                        ->groupBy('category')
                                        ->get();

            return view('dashboard', compact(
                'totalAssignments', 
                'completedAssignments', 
                'progress', 
                'totalMeetings', 
                'completedMeetings',
                'deadlines',
                'totalPublished',  
                'categoryStats'    
            ));
        }

        return redirect()->route('landing');
    }
}