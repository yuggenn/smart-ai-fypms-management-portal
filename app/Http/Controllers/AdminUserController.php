<?php

namespace App\Http\Controllers;

use App\Models\Proposal;
use App\Models\User;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminUserController extends Controller
{
    private function ensureAdmin(): void
    {
        if (auth()->user()->role !== 'admin') abort(403);
    }

    public function index(Request $request)
    {
        $this->ensureAdmin();

        $role = $request->get('role');
        $q = $request->get('q');

        // Total Assignments needed to calculate progress
        $totalAssignments = Assignment::count();

        // 1. Calculate the exact counts for the top boxes
        $allUsersCount = User::count();
        
        $allStudents = User::where('role', 'student')->get();
        $studentCount = $allStudents->count();
        $lecturerCount = User::where('role', 'lecturer')->count();

        // Calculate At-Risk count
        $atRiskCount = 0;
        foreach ($allStudents as $student) {
            $completedCount = AssignmentSubmission::where('student_id', $student->id)
                                ->whereNotNull('file_path')
                                ->count();
            
            $progress = $totalAssignments > 0 ? round(($completedCount / $totalAssignments) * 100) : 0;
            
            if ($progress < 40) {
                $atRiskCount++;
            }
        }

        // 2. Fetch the actual users for the table based on the filter
        $query = User::query()
            ->when($q, function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhere('student_id', 'like', "%{$q}%");
                });
            });

        // Apply Role/At-Risk Filters
        if ($role === 'at-risk') {
            // Only get students for the at-risk filter initially
            $query->where('role', 'student');
        } elseif ($role) {
            // Get specific role (student, lecturer, admin)
            $query->where('role', $role);
        }

        $users = $query->orderBy('role')->orderBy('name')->paginate(12)->withQueryString();

        // 3. Post-process the paginated users to inject progress and filter out non-at-risk if needed
        if ($role === 'at-risk') {
            // Filter the paginated collection
            $filteredCollection = $users->getCollection()->filter(function ($user) use ($totalAssignments) {
                $completedCount = AssignmentSubmission::where('student_id', $user->id)
                                    ->whereNotNull('file_path')
                                    ->count();
                $progress = $totalAssignments > 0 ? round(($completedCount / $totalAssignments) * 100) : 0;
                $user->calculated_progress = $progress;
                
                return $progress < 40;
            });
            // Re-assign the filtered collection back to the paginator
            $users->setCollection($filteredCollection);
        } else {
             // Just inject the progress for students so the blade file doesn't have to query again
             $users->getCollection()->transform(function ($user) use ($totalAssignments) {
                 if($user->role === 'student') {
                     $completedCount = AssignmentSubmission::where('student_id', $user->id)
                                        ->whereNotNull('file_path')
                                        ->count();
                     $user->calculated_progress = $totalAssignments > 0 ? round(($completedCount / $totalAssignments) * 100) : 0;
                 }
                 return $user;
             });
        }

        return view('admin.users.index', compact('users', 'role', 'q', 'allUsersCount', 'studentCount', 'lecturerCount', 'atRiskCount'));
    }

    public function create()
    {
        $this->ensureAdmin();
        return view('admin.users.create');
    }

    public function store(Request $request)
    {
        $this->ensureAdmin();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(['student', 'lecturer', 'admin'])],
            'password' => ['required', 'string', 'min:8', 'max:255'],
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'password' => bcrypt($validated['password']),
            'account_status' => 'approved', 
            'fyp_status' => $validated['role'] === 'student' ? 'FYP 1' : null,
        ]);

        return redirect()->route('admin.users.index')->with('success', 'User created.');
    }

    public function edit(User $user)
    {
        $this->ensureAdmin();
        return view('admin.users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $this->ensureAdmin();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(['student', 'lecturer', 'admin'])],
            'password' => ['nullable', 'string', 'min:8', 'max:255'],
        ]);

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
        ]);

        if (!empty($validated['password'])) {
            $user->update(['password' => bcrypt($validated['password'])]);
        }

        return redirect()->route('admin.users.index')->with('success', 'User updated.');
    }

    public function destroy(User $user)
    {
        $this->ensureAdmin();

        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        if ($user->role === 'lecturer') {
            $hasStudents = User::where('supervisor_id', $user->id)->exists();
            if ($hasStudents) return back()->with('error', 'Cannot delete lecturer: still supervising students.');
        }

        if ($user->role === 'student') {
            $hasProposals = Proposal::where('user_id', $user->id)->exists();
            if ($hasProposals) return back()->with('error', 'Cannot delete student: proposals exist.');
        }

        $user->delete();
        return back()->with('success', 'User deleted.');
    }

    public function approve(User $user)
    {
        $this->ensureAdmin();

        if ($user->account_status === 'pending') {
            $user->update(['account_status' => 'approved']);
            return back()->with('success', 'Student ' . $user->name . ' has been approved.');
        }
        return back()->with('error', 'User is already approved.');
    }

    /**
     * Promote a student to FYP 2 with 100% completion check
     */
    public function promote(User $user)
    {
        $this->ensureAdmin();

        // 🌟 SAFETY: CHECK FOR 100% COMPLETION
        // Replace 'project_completion' with your actual progress column/logic
        if ($user->project_completion < 100) {
            return back()->with('error', 'Student ' . $user->name . ' has not reached 100% completion.');
        }

        if ($user->fyp_status === 'FYP 1') {
            $user->update(['fyp_status' => 'FYP 2']);
            return back()->with('success', 'Student ' . $user->name . ' has been promoted to FYP 2.');
        }

        return back()->with('error', 'Student is already in FYP 2.');
    }
}