<?php

namespace App\Http\Controllers;

use App\Models\Proposal;
use Illuminate\Http\Request;

class LecturerProposalController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        if ($user->role !== 'lecturer') abort(403);

        $proposals = Proposal::with('student')
            ->where('supervisor_id', $user->id)
            ->latest()
            ->get();

        return view('lecturer.proposals.index', compact('proposals'));
    }

    public function review(Request $request, Proposal $proposal)
    {
        $user = auth()->user();

        if ($user->role !== 'lecturer') abort(403);
        if ($proposal->supervisor_id !== $user->id) abort(403);

        $validated = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'review_comment' => ['nullable', 'string', 'max:2000'],
        ]);

        $proposal->update([
            'status' => $validated['status'],
            'review_comment' => $validated['review_comment'] ?? null,
            'reviewed_at' => now(),
            'reviewed_by' => $user->id,
        ]);

        return back()->with('success', 'Review saved.');
    }
}