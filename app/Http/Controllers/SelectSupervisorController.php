<?php

namespace App\Http\Controllers;

use App\Models\Proposal;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SelectSupervisorController extends Controller
{
    public function index()
    {
        $student = auth()->user();

        // 1. If already assigned, show current supervisor
        if ($student->supervisor_id) {
            $current = User::find($student->supervisor_id);
            
            // Reverted back to your correct original path!
            return view('supervisor.select', [
                'current' => $current,
                'lecturers' => collect(), // empty
            ]);
        }

        // 2. List lecturers with taken count + remaining
        $lecturers = User::where('role', 'lecturer')
            ->select('users.*')
            ->withCount(['supervisedStudents as taken'])
            ->orderBy('name')
            ->get()
            ->map(function ($lec) {
                $lec->remaining = max(0, $lec->quota - $lec->taken);
                return $lec;
            });

        // Reverted back to your correct original path!
        return view('supervisor.select', [
            'current' => null,
            'lecturers' => $lecturers,
        ]);
    }

    public function store(User $lecturer)
    {
        $student = auth()->user();

        if ($student->role !== 'student') {
            abort(403);
        }

        if ($student->supervisor_id) {
            return back()->with('error', 'You already have a supervisor assigned.');
        }

        if ($lecturer->role !== 'lecturer') {
            abort(404);
        }

        if (!$lecturer->is_available) {
            return back()->with('error', 'This supervisor is not available right now.');
        }

        return DB::transaction(function () use ($student, $lecturer) {

            // check quota again inside transaction
            $taken = User::where('supervisor_id', $lecturer->id)->count();

            if ($taken >= $lecturer->quota) {
                return back()->with('error', "This supervisor's quota is full. Please choose another.");
            }

            // assign supervisor to student
            $student->update([
                'supervisor_id' => $lecturer->id
            ]);

            // attach student's current active pending proposal (if exists)
            $pending = Proposal::where('user_id', $student->id)
                ->where('status', 'pending')
                ->whereNull('supervisor_id')
                ->latest()
                ->first();

            if ($pending) {
                $pending->update(['supervisor_id' => $lecturer->id]);
            }

            return redirect()->route('supervisor.select')
                ->with('success', 'Supervisor selected successfully.');
        });
    }
}