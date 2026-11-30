<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;

class LecturerSettingsController extends Controller
{
    public function edit()
    {
        $user = auth()->user();
        
        // Safety check to ensure only lecturers access this
        if ($user->role !== 'lecturer') {
            abort(403, 'Unauthorized action.');
        }

        // Count how many students are currently assigned to this lecturer
        $currentStudentsCount = User::where('supervisor_id', $user->id)->count();

        return view('lecturer.settings', compact('user', 'currentStudentsCount'));
    }

    public function update(Request $request)
    {
        $user = auth()->user();

        if ($user->role !== 'lecturer') {
            abort(403);
        }

        // Count current students to prevent setting quota lower than active students
        $currentStudentsCount = User::where('supervisor_id', $user->id)->count();

        // 1. Validation Rules (Removed Personal Info & Password)
        $rules = [
            'quota' => ['required', 'integer', 'min:' . max(1, $currentStudentsCount), 'max:15'], 
            'major' => ['nullable', 'string', 'max:1000'],
            'interests' => ['nullable', 'string'],
        ];

        // Custom error message for the quota logic
        $messages = [
            'quota.min' => 'You cannot set your quota lower than your current active student count (' . $currentStudentsCount . ').'
        ];

        $validated = $request->validate($rules, $messages);

        // 2. Execution
        $user->update([
            'quota' => (int) $validated['quota'],
            'is_available' => $request->has('is_available'),
            'major' => $validated['major'],
            'interests' => $validated['interests'],
        ]);

        return back()->with('success', 'Supervision quota and profile updated successfully!');
    }
}