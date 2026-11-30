<?php

namespace App\Http\Controllers;

use App\Models\AvailabilitySlot;
use Illuminate\Http\Request;
use Carbon\Carbon;

class LecturerAvailabilityController extends Controller
{
    private function ensureLecturer(): void
    {
        if (auth()->user()->role !== 'lecturer') abort(403);
    }

    public function index()
    {
        $this->ensureLecturer();

        $slots = AvailabilitySlot::where('lecturer_id', auth()->id())
            ->orderBy('start_at')
            ->get();

        return view('lecturer.availability.index', compact('slots'));
    }

    public function store(Request $request)
    {
        $this->ensureLecturer();

        // 1. Validate the new incoming data format
        $request->validate([
            'date' => ['required', 'date'],
            'selected_slots' => ['required', 'string'],
        ]);

        // 2. Decode the JSON array of slots sent by the UI grid
        $slots = json_decode($request->selected_slots, true);

        // Check if they clicked "Save" without selecting any boxes
        if (!$slots || count($slots) === 0) {
            return back()->with('error', 'Please select at least one time slot.');
        }

        $createdCount = 0;
        $skippedCount = 0;

        // 3. Loop through each clicked box and save it
        foreach ($slots as $slot) {
            // The slot looks like "08:30-09:30", split it to get start and end
            $times = explode('-', $slot);
            if (count($times) !== 2) continue;

            // Combine the chosen Date with the Start and End times using Carbon
            $startAt = Carbon::parse($request->date . ' ' . trim($times[0]));
            $endAt = Carbon::parse($request->date . ' ' . trim($times[1]));

            // 4. Prevent overlapping slots using your original logic
            $overlap = AvailabilitySlot::where('lecturer_id', auth()->id())
                ->where(function ($q) use ($startAt, $endAt) {
                    $q->whereBetween('start_at', [$startAt, $endAt])
                      ->orWhereBetween('end_at', [$startAt, $endAt])
                      ->orWhere(function ($q2) use ($startAt, $endAt) {
                          $q2->where('start_at', '<=', $startAt)
                             ->where('end_at', '>=', $endAt);
                      });
                })
                ->exists();

            // If it overlaps, skip it and count it
            if ($overlap) {
                $skippedCount++;
                continue; 
            }

            // 5. Save to database
            AvailabilitySlot::create([
                'lecturer_id' => auth()->id(),
                'start_at' => $startAt,
                'end_at' => $endAt,
                'is_active' => true,
                'is_booked' => false,
            ]);
            
            $createdCount++;
        }

        // Return appropriate messages based on what happened
        if ($createdCount > 0 && $skippedCount > 0) {
            return back()->with('success', "Saved $createdCount slots. Skipped $skippedCount slots because they overlapped with existing ones.");
        } elseif ($createdCount > 0) {
            return back()->with('success', 'Availability slots saved successfully!');
        } else {
            return back()->with('error', 'No slots saved. All selected slots overlapped with your existing schedule.');
        }
    }

    public function toggle(AvailabilitySlot $slot)
    {
        $this->ensureLecturer();

        if ($slot->lecturer_id !== auth()->id()) abort(403);

        if ($slot->is_booked) {
            return back()->with('error', 'Booked slot cannot be disabled.');
        }

        $slot->update(['is_active' => !$slot->is_active]);

        return back()->with('success', 'Slot updated.');
    }

    public function destroy(AvailabilitySlot $slot)
    {
        $this->ensureLecturer();
        
        if ($slot->lecturer_id !== auth()->id()) abort(403);

        if ($slot->is_booked) {
            return back()->with('error', 'Booked slot cannot be deleted.');
        }

        $slot->delete();
        return back()->with('success', 'Slot deleted.');
    }
}