<?php

namespace App\Http\Controllers;

use App\Models\Proposal;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProposalController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        // Student: only their proposals
        if ($user->role === 'student') {
            $proposals = Proposal::where('user_id', $user->id)
                ->latest()
                ->get();

            return view('proposal.index', compact('proposals'));
        }

        // Lecturer: show proposals that are assigned to them (review queue)
        if ($user->role === 'lecturer') {
            $proposals = Proposal::where('supervisor_id', $user->id)
                ->latest()
                ->get();

            return view('proposal.index_lecturer', compact('proposals'));
        }

        // Admin (optional): show all
        $proposals = Proposal::latest()->get();
        return view('proposal.index_admin', compact('proposals'));
    }

public function create()
{
    $user = auth()->user();

    if ($user->role !== 'student') {
        abort(403);
    }

    // Only allow new proposal if student has NO active proposal (pending/approved)
    $hasActive = Proposal::where('user_id', $user->id)
        ->whereIn('status', ['pending', 'approved'])
        ->exists();

    if ($hasActive) {
        return redirect()
            ->route('proposal.index')
            ->with('error', 'You already have an active proposal. Please edit or delete it before submitting a new one.');
    }

    return view('proposal.create');
}

    public function store(Request $request)
    {
        $user = auth()->user();

        if ($user->role !== 'student') {
    abort(403);
}

$hasActive = Proposal::where('user_id', $user->id)
    ->whereIn('status', ['pending', 'approved'])
    ->exists();

if ($hasActive) {
    return redirect()
        ->route('proposal.index')
        ->with('error', 'You already have an active proposal. Please edit or delete it before submitting a new one.');
}
        
        $validated = $request->validate([
            'title'    => ['required','string','max:255'],
            'abstract' => ['nullable','string'],
            'file'     => ['required','file','mimes:pdf','max:10240'],
        ]);
        
        $file = $request->file('file');
        $path = $file->store('proposals', 'public');
        
$proposal = Proposal::create([
    'user_id'   => $user->id,
    'title'     => $validated['title'],
    'abstract'  => $validated['abstract'] ?? null,
    'status'    => 'pending',

    // if student already has supervisor, attach directly
    'supervisor_id' => $user->supervisor_id,

    'file_path' => $path,
    'file_name' => $file->getClientOriginalName(),
    'file_mime' => $file->getMimeType(),
    'file_size' => $file->getSize(),
]);

        return redirect()
            ->route('proposal.show', $proposal)
            ->with('success', 'Proposal submitted successfully.');
    }

    public function show(Proposal $proposal)
    {
        $this->authorizeAccess($proposal);

        return view('proposal.show', compact('proposal'));
    }

    public function edit(Proposal $proposal)
    {
        $this->authorizeOwner($proposal);

        return view('proposal.edit', compact('proposal'));
    }

    public function update(Request $request, Proposal $proposal)
    {
        $this->authorizeOwner($proposal);

        $validated = $request->validate([
            'title'    => ['required', 'string', 'max:255'],
            'abstract' => ['nullable', 'string'],
            'file'     => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        $proposal->update([
            'title'    => $validated['title'],
            'abstract' => $validated['abstract'] ?? null,
        ]);

        // Replace file if uploaded
        if ($request->hasFile('file')) {
            // delete old
            if ($proposal->file_path && Storage::disk('public')->exists($proposal->file_path)) {
                Storage::disk('public')->delete($proposal->file_path);
            }

            $file = $request->file('file');
            $path = $file->store('proposals', 'public');

            $proposal->update([
                'file_path' => $path,
                'file_name' => $file->getClientOriginalName(),
                'file_mime' => $file->getMimeType(),
                'file_size' => $file->getSize(),
            ]);
        }

        // If proposal was rejected and student edits/resubmits, set it back to pending
if ($proposal->status === 'rejected') {
    $proposal->update([
        'status' => 'pending',
        'review_comment' => null,
        'reviewed_at' => null,
        'reviewed_by' => null,
    ]);
}

        return redirect()
            ->route('proposal.show', $proposal)
            ->with('success', 'Proposal updated successfully.');
    }

    public function destroy(Proposal $proposal)
    {
        $this->authorizeOwner($proposal);

        if ($proposal->file_path && Storage::disk('public')->exists($proposal->file_path)) {
            Storage::disk('public')->delete($proposal->file_path);
        }

        $proposal->delete();

        return redirect()
            ->route('proposal.index')
            ->with('success', 'Proposal deleted.');
    }

    /**
     * View/Download the PDF in browser
     */
    public function file(Proposal $proposal)
    {
        $this->authorizeAccess($proposal);

        if (!$proposal->file_path || !Storage::disk('public')->exists($proposal->file_path)) {
            abort(404, 'File not found.');
        }

        $fullPath = Storage::disk('public')->path($proposal->file_path);

        // open in browser (PDF)
        return response()->file($fullPath, [
            'Content-Type' => $proposal->file_mime ?? 'application/pdf',
        ]);
    }

    /**
     * Lecturer approves/rejects
     */
    public function review(Request $request, Proposal $proposal)
    {
        $user = auth()->user();

        if ($user->role !== 'lecturer' || $proposal->supervisor_id !== $user->id) {
            abort(403);
        }

        $validated = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'review_comment' => ['nullable', 'string', 'max:2000'],
        ]);

        $proposal->update([
            'status' => $validated['status'],
            'review_comment' => $validated['review_comment'] ?? null,
            'reviewed_at' => now(),
        ]);

        return back()->with('success', 'Review saved.');
    }

    private function authorizeOwner(Proposal $proposal): void
    {
        if ($proposal->user_id !== auth()->id()) {
            abort(403);
        }
    }

    private function authorizeAccess(Proposal $proposal): void
    {
        $user = auth()->user();

        // Student owner can access
        if ($proposal->user_id === $user->id) return;

        // Lecturer assigned to this proposal can access
        if ($user->role === 'lecturer' && $proposal->supervisor_id === $user->id) return;

        // Admin can access
        if ($user->role === 'admin') return;

        abort(403);
    }
}