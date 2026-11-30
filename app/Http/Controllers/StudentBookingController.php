<?php

namespace App\Http\Controllers;

use App\Models\AvailabilitySlot;
use App\Models\Consultation;
use App\Models\User;
use App\Notifications\ConsultationBooked;
use App\Notifications\ConsultationCancelled;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentBookingController extends Controller
{
    private function ensureStudent(): void
    {
        if (auth()->user()->role !== 'student') abort(403);
    }

    public function index()
    {
        $this->ensureStudent();

        $student = auth()->user();

        if (!$student->supervisor_id) {
            return view('student.booking.no_supervisor');
        }

        $slots = AvailabilitySlot::with('lecturer')
            ->where('lecturer_id', $student->supervisor_id)
            ->where('is_active', true)
            ->where('is_booked', false)
            ->where('start_at', '>=', now())
            ->orderBy('start_at')
            ->get();

        $myBookings = Consultation::with('slot')
            ->where('student_id', $student->id)
            ->orderByDesc('created_at')
            ->get();

        return view('student.booking.index', compact('slots', 'myBookings'));
    }

public function book(Request $request, AvailabilitySlot $slot)
{
    $this->ensureStudent();

    $student = auth()->user();

    // Must have supervisor, and can only book with their supervisor
    if (!$student->supervisor_id || $slot->lecturer_id !== $student->supervisor_id) {
        abort(403);
    }

    $validated = $request->validate([
        'student_note' => ['nullable', 'string', 'max:2000'],
    ]);

    if (!$slot->is_active || $slot->is_booked || $slot->start_at->lt(now())) {
        return back()->with('error', 'This slot is not available.');
    }

    $consultation = null;

    try {
        DB::transaction(function () use ($slot, $student, $validated, &$consultation) {
            // Lock slot row to prevent race condition
            $slotFresh = AvailabilitySlot::where('id', $slot->id)->lockForUpdate()->first();

            if (!$slotFresh->is_active || $slotFresh->is_booked) {
                throw new \Exception("Slot already booked.");
            }

            // ✅ capture created consultation
            $consultation = Consultation::create([
                'slot_id' => $slotFresh->id,
                'student_id' => $student->id,
                'lecturer_id' => $slotFresh->lecturer_id,
                'status' => 'booked',
                'student_note' => $validated['student_note'] ?? null,
            ]);

            $slotFresh->update(['is_booked' => true]);
        });
    } catch (\Throwable $e) {
        return back()->with('error', 'Slot already booked by another student. Please refresh.');
    }

    // ✅ Send notifications (student + lecturer)
    if ($consultation) {
        $student->notify(new ConsultationBooked($consultation));

        $lecturer = User::find($consultation->lecturer_id);
        $lecturer?->notify(new ConsultationBooked($consultation));
    }

    return back()->with('success', 'Booking confirmed.');
}

public function cancel(Consultation $consultation)
{
    $this->ensureStudent();

    if ($consultation->student_id !== auth()->id()) abort(403);

    if ($consultation->status !== 'booked') {
        return back()->with('error', 'Only booked consultations can be cancelled.');
    }

    DB::transaction(function () use ($consultation) {
        $consultation->update(['status' => 'cancelled']);

        $consultation->slot()->update([
            'is_booked' => false,
        ]);
    });

    // ✅ Send notifications (student + lecturer)
    $student = auth()->user();
    $student->notify(new ConsultationCancelled($consultation));

    $lecturer = User::find($consultation->lecturer_id);
    $lecturer?->notify(new ConsultationCancelled($consultation));

    return back()->with('success', 'Booking cancelled.');
}
}