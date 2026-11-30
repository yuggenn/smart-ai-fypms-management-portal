<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage; // <-- Added this to help delete files

class StudentAssignmentController extends Controller
{
    // Shows the assignments
    public function index()
    {
        $assignments = Assignment::orderBy('due_date', 'asc')->get();
        $submissions = AssignmentSubmission::where('student_id', Auth::id())
                        ->get()
                        ->keyBy('assignment_id'); 

        return view('student.assignments.index', compact('assignments', 'submissions'));
    }

    // Handles the file upload
    public function store(Request $request, Assignment $assignment)
    {
        $request->validate([
            'file' => 'required|mimes:pdf|max:10240', //
        ], [
            'file.mimes' => 'Error: Strictly requires a PDF file.',
        ]);

        $path = $request->file('file')->store('submissions', 'public');

        AssignmentSubmission::updateOrCreate(
            ['assignment_id' => $assignment->id, 'student_id' => Auth::id()],
            ['file_path' => $path, 'submitted_at' => now(), 'status' => 'Turned In']
        );

        return back()->with('success', 'Assignment submitted successfully!');
    }

    // Handles the "Undo Turn In"
    public function unsubmit(Assignment $assignment)
    {
        $submission = AssignmentSubmission::where('assignment_id', $assignment->id)
                        ->where('student_id', Auth::id())
                        ->first();

        if ($submission) {
            // 1. Delete the physical file from the server folder
            if (Storage::disk('public')->exists($submission->file_path)) {
                Storage::disk('public')->delete($submission->file_path);
            }
            // 2. Delete the record from the database
            $submission->delete();
        }

        return back()->with('success', 'Submission cancelled. You can now upload a new file.');
    }
}