<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Assignment;
use App\Models\User; 
use App\Models\AssignmentSubmission; // <-- Added to handle submission models
use Illuminate\Support\Facades\Notification; 
use App\Notifications\NewAssignmentNotification; 
use Illuminate\Support\Facades\Storage; 

class AssignmentController extends Controller
{
    private function ensureAdmin(): void
    {
        if (auth()->user()->role !== 'admin') abort(403);
    }

    public function index()
    {
        $this->ensureAdmin();

        $assignments = Assignment::withCount('submissions')
            ->orderBy('due_date', 'desc')
            ->paginate(10);

        return view('admin.assignments.index', compact('assignments'));
    }

    public function create()
    {
        $this->ensureAdmin();
        return view('admin.assignments.create');
    }

    public function store(Request $request)
    {
        $this->ensureAdmin();

        $request->validate([
            'title' => 'required|string|max:255',
            'due_date' => 'required|date',
            'instructions' => 'nullable|string',
            'points' => 'nullable|integer',
        ]);

        $assignment = Assignment::create($request->all());

        $students = User::where('role', 'student')->get();
        Notification::send($students, new NewAssignmentNotification($assignment));

        return redirect()->route('admin.assignments.index')->with('success', 'Assignment published & students notified successfully!');
    }

    public function show(Assignment $assignment)
    {
        $this->ensureAdmin();
        
        $assignment->load('submissions.student');
        return view('admin.assignments.show', compact('assignment'));
    }

    /**
     * Delete Assignment Function
     */
    public function destroy(Assignment $assignment)
    {
        $this->ensureAdmin();

        // 1. First, delete any PDF files students uploaded for this assignment
        foreach ($assignment->submissions as $submission) {
            if ($submission->file_path && Storage::disk('public')->exists($submission->file_path)) {
                Storage::disk('public')->delete($submission->file_path);
            }
        }
        
        // 2. Delete the assignment itself (Database will auto-delete submissions)
        $assignment->delete();

        return redirect()->route('admin.assignments.index')->with('success', 'Assignment deleted successfully.');
    }

    // ---------------------------------------------------------
    // NEW METHODS: Securely View and Download Submission PDFs
    // ---------------------------------------------------------

    public function viewPdf(AssignmentSubmission $submission)
    {
        $this->ensureAdmin();

        if (!$submission->file_path || !Storage::disk('public')->exists($submission->file_path)) {
            abort(404, 'File not found.');
        }

        // Safely streams the file to the browser
        return Storage::disk('public')->response($submission->file_path);
    }

    public function downloadPdf(AssignmentSubmission $submission)
    {
        $this->ensureAdmin();

        if (!$submission->file_path || !Storage::disk('public')->exists($submission->file_path)) {
            abort(404, 'File not found.');
        }

        // Forces the file to download
        return Storage::disk('public')->download($submission->file_path);
    }
}