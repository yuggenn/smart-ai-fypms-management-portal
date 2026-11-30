<?php

namespace App\Http\Controllers;

use App\Models\Consultation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LecturerAttendanceController extends Controller
{
    private function ensureLecturer(): void
    {
        if (auth()->user()->role !== 'lecturer') abort(403);
    }

    public function index()
    {
        $this->ensureLecturer();

        $consultations = Consultation::with(['student', 'slot'])
            ->where('lecturer_id', auth()->id())
            ->orderByDesc('created_at')
            ->get();

        return view('lecturer.attendance.index', compact('consultations'));
    }

    public function mark(Request $request, Consultation $consultation)
    {
        $this->ensureLecturer();

        if ($consultation->lecturer_id !== auth()->id()) abort(403);

        $validated = $request->validate([
            'status' => ['required', 'in:completed,cancelled'],
            'lecturer_note' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($consultation, $validated) {
            $consultation->update([
                'status' => $validated['status'],
                'lecturer_note' => $validated['lecturer_note'] ?? null,
                'attended_at' => $validated['status'] === 'completed' ? now() : null,
            ]);

            // If cancelled by lecturer, free slot
            if ($validated['status'] === 'cancelled') {
                $consultation->slot()->update(['is_booked' => false]);
            }
        });

        return back()->with('success', 'Attendance updated.');
    }
}