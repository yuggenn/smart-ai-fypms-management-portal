<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\Consultation;

class LecturerDashboardController extends Controller
{
    private function ensureLecturer(): void
    {
        if (!auth()->check() || auth()->user()->role !== 'lecturer') abort(403);
    }

    public function index(Request $request)
    {
        $this->ensureLecturer();

        $lecturerId = auth()->id();

        // ----------------------------
        // 1. Pending Proposals Count
        // ----------------------------
        $pendingProposalsCount = 0;
        if (Schema::hasTable('proposals')) {
            $q = DB::table('proposals');

            if (Schema::hasColumn('proposals', 'lecturer_id')) {
                $q->where('lecturer_id', $lecturerId);
            } elseif (Schema::hasColumn('proposals', 'supervisor_id')) {
                $q->where('supervisor_id', $lecturerId);
            }

            if (Schema::hasColumn('proposals', 'status')) {
                $q->whereIn('status', ['pending', 'submitted']);
            } elseif (Schema::hasColumn('proposals', 'proposal_status')) {
                $q->whereIn('proposal_status', ['pending', 'submitted']);
            }

            $pendingProposalsCount = (int) $q->count();
        }

        // ----------------------------
        // 2. Upcoming Bookings List
        // ----------------------------
        $upcomingBookings = collect();
        
        if (class_exists(\App\Models\Consultation::class) && Schema::hasTable('availability_slots')) {
            
            // Hardcoded perfectly to match your database schema
            $upcomingBookings = Consultation::with('student')
                ->join('availability_slots', 'consultations.slot_id', '=', 'availability_slots.id')
                ->select(
                    'consultations.*', 
                    'availability_slots.start_at as date',      
                    'availability_slots.start_at as start_time', 
                    'availability_slots.end_at as end_time'      
                )
                ->where('consultations.lecturer_id', $lecturerId)
                ->where('consultations.status', 'booked') 
                ->where('availability_slots.start_at', '>=', now()->startOfDay())
                ->orderBy('availability_slots.start_at', 'asc')
                ->take(5)
                ->get();
        }

        // ----------------------------
        // 3. Unread Notifications Count
        // ----------------------------
        $unreadCount = auth()->user()->unreadNotifications()->count();

        // ----------------------------
        // Return to View
        // ----------------------------
        return view('lecturer.dashboard', compact(
            'pendingProposalsCount',
            'upcomingBookings',
            'unreadCount'
        ));
    }
}