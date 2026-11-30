<?php

namespace App\Http\Controllers;

use App\Models\Proposal;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminSupervisorController extends Controller
{
    public function index(Request $request)
    {
        $admin = auth()->user();
        if ($admin->role !== 'admin') abort(403);

        // students list
        $studentsQuery = User::where('role', 'student')
            ->with('supervisor');

        // filter: unassigned only
        if ($request->get('filter') === 'unassigned') {
            $studentsQuery->whereNull('supervisor_id');
        }

        $students = $studentsQuery->orderBy('name')->get();

        // lecturers with quota status
        $lecturers = User::where('role', 'lecturer')
            ->withCount(['supervisedStudents as taken'])
            ->orderBy('name')
            ->get()
            ->map(function ($lec) {
                $lec->remaining = max(0, $lec->quota - $lec->taken);
                return $lec;
            });

        return view('admin.assign_supervisor', compact('students', 'lecturers'));
    }

public function assign(Request $request, User $student)
{
    $admin = auth()->user();
    if ($admin->role !== 'admin') abort(403);
    if ($student->role !== 'student') abort(404);

    $validated = $request->validate([
        'supervisor_id' => ['required', 'exists:users,id'],
        'mode' => ['required', 'in:assign,change'], // new
        'force' => ['nullable'],
        'confirm_change' => ['nullable'], // checkbox required only for change
    ]);

    $lecturer = User::findOrFail($validated['supervisor_id']);
    if ($lecturer->role !== 'lecturer') {
        return back()->with('error', 'Selected user is not a lecturer.');
    }

    // if student already has supervisor, must use mode=change + confirm checkbox
    if ($student->supervisor_id && $validated['mode'] !== 'change') {
        return back()->with('error', 'This student already has a supervisor. Use Change Supervisor.');
    }

    if ($validated['mode'] === 'change' && !$request->has('confirm_change')) {
        return back()->with('error', 'Please confirm supervisor reassignment.');
    }

    return DB::transaction(function () use ($student, $lecturer, $request, $validated) {

        $taken = User::where('supervisor_id', $lecturer->id)->count();
        $isFull = $taken >= $lecturer->quota;
        $force = $request->has('force');

        if (!$force) {
            if (!$lecturer->is_available) {
                return back()->with('error', 'This supervisor is not accepting new students.');
            }
            if ($isFull) {
                return back()->with('error', "This supervisor's quota is full. Use Force Assign if allowed.");
            }
        }

        // Assign / Change supervisor
        $student->update(['supervisor_id' => $lecturer->id]);

        // Attach student's active pending proposal to supervisor (if exists)
        $activePending = Proposal::where('user_id', $student->id)
            ->where('status', 'pending')
            ->latest()
            ->first();

        if ($activePending) {
            $activePending->update(['supervisor_id' => $lecturer->id]);
        }

        return back()->with('success',
            $validated['mode'] === 'change'
                ? 'Supervisor changed successfully.'
                : 'Supervisor assigned successfully.'
        );
    });
}

    public function unassign(User $student)
    {
        $admin = auth()->user();
        if ($admin->role !== 'admin') abort(403);

        if ($student->role !== 'student') abort(404);

        return DB::transaction(function () use ($student) {

            // remove student supervisor
            $student->update(['supervisor_id' => null]);

            // detach supervisor from student's pending proposal(s)
            Proposal::where('user_id', $student->id)
                ->where('status', 'pending')
                ->update(['supervisor_id' => null]);

            return back()->with('success', 'Supervisor unassigned successfully.');
        });
    }
}