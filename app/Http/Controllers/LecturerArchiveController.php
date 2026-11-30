<?php

namespace App\Http\Controllers;

use App\Models\ArchiveItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class LecturerArchiveController extends Controller
{
    private function ensureLecturer(): void
    {
        if (!auth()->check() || auth()->user()->role !== 'lecturer') abort(403);
    }

    public function index(Request $request)
    {
        $this->ensureLecturer();
        $q = trim((string) $request->get('q', ''));
        $userId = auth()->id();

        $items = ArchiveItem::query()
            ->where(function ($query) use ($userId) {
                // 1. Show their own items
                $query->where('created_by', $userId)
                      // 2. OR show published items from others (public or all_lecturers)
                      ->orWhere(function ($sub) {
                          $sub->where('status', 'published')
                              ->whereIn('visibility', ['all_lecturers', 'public']);
                      });
            })
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('title', 'like', "%{$q}%")
                        ->orWhere('year', 'like', "%{$q}%")
                        ->orWhere('student_name', 'like', "%{$q}%")
                        ->orWhere('supervisor_name', 'like', "%{$q}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('lecturer.archive.index', compact('items', 'q'));
    }

    public function create()
    {
        $this->ensureLecturer();
        return view('lecturer.archive.create');
    }

    public function store(Request $request)
    {
        $this->ensureLecturer();

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'abstract' => ['nullable', 'string', 'max:5000'],
            'keywords' => ['nullable', 'string', 'max:255'],
            'year' => ['nullable', 'integer', 'min:2000', 'max:' . now()->year],
            
            'student_name' => ['nullable', 'string', 'max:255'],
            'student_id' => ['nullable', 'string', 'max:255'],
            'programme' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'supervisor_name' => ['nullable', 'string', 'max:255'],

            'status' => ['required', 'in:draft,published'],
            'visibility' => ['required', 'in:public,all_lecturers,private,admin_only'],

            'document' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:102400'],
            'attachment' => ['nullable', 'file', 'mimes:zip', 'max:51200'],
        ]);

        $docPath = null;
        $attPath = null;

        if ($request->hasFile('document')) {
            $docPath = $request->file('document')->store('archive/documents', 'public');
        }

        if ($request->hasFile('attachment')) {
            $attPath = $request->file('attachment')->store('archive/attachments', 'public');
        }

        $keywordsArray = null;
        if (!empty($data['keywords'])) {
            $keywordsArray = array_values(array_filter(array_map('trim', explode(',', $data['keywords']))));
        }

        ArchiveItem::create([
            'created_by' => auth()->id(),
            'lecturer_id' => auth()->id(),
            'title' => $data['title'],
            'abstract' => $data['abstract'] ?? null,
            'keywords' => $keywordsArray,
            'year' => $data['year'] ?? null,
            
            'student_name' => $data['student_name'] ?? null,
            'student_id_number' => $data['student_id'] ?? null,
            'programme' => $data['programme'] ?? null,
            'category' => $data['category'] ?? null,
            'supervisor_name' => $data['supervisor_name'] ?? null,

            'status' => $data['status'],
            'visibility' => $data['visibility'],
            'document_path' => $docPath,
            'attachment_path' => $attPath,
        ]);

        return redirect()->route('lecturer.archive.index')->with('success', 'Archive item created.');
    }

    public function edit(ArchiveItem $item)
    {
        $this->ensureLecturer();
        if ($item->created_by !== auth()->id()) abort(403);
        return view('lecturer.archive.edit', compact('item'));
    }

    public function update(Request $request, ArchiveItem $item)
    {
        $this->ensureLecturer();
        if ($item->created_by !== auth()->id()) abort(403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'abstract' => ['nullable', 'string', 'max:5000'],
            'keywords' => ['nullable', 'string', 'max:255'],
            'year' => ['nullable', 'integer', 'min:2000', 'max:' . now()->year],
            
            'student_name' => ['nullable', 'string', 'max:255'],
            'student_id' => ['nullable', 'string', 'max:255'],
            'programme' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'supervisor_name' => ['nullable', 'string', 'max:255'],

            'status' => ['required', 'in:draft,published'],
            'visibility' => ['required', 'in:public,all_lecturers,private,admin_only'],

            'document' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:102400'],
            'attachment' => ['nullable', 'file', 'mimes:zip', 'max:51200'],
            'remove_document' => ['nullable'],
            'remove_attachment' => ['nullable'],
        ]);

        if ($request->boolean('remove_document') && $item->document_path) {
            Storage::disk('public')->delete($item->document_path);
            $item->document_path = null;
        }

        if ($request->boolean('remove_attachment') && $item->attachment_path) {
            Storage::disk('public')->delete($item->attachment_path);
            $item->attachment_path = null;
        }

        if ($request->hasFile('document')) {
            if ($item->document_path) Storage::disk('public')->delete($item->document_path);
            $item->document_path = $request->file('document')->store('archive/documents', 'public');
        }

        if ($request->hasFile('attachment')) {
            if ($item->attachment_path) Storage::disk('public')->delete($item->attachment_path);
            $item->attachment_path = $request->file('attachment')->store('archive/attachments', 'public');
        }

        $keywordsArray = null;
        if (!empty($data['keywords'])) {
            $keywordsArray = array_values(array_filter(array_map('trim', explode(',', $data['keywords']))));
        }

        $item->fill([
            'title' => $data['title'],
            'abstract' => $data['abstract'] ?? null,
            'keywords' => $keywordsArray,
            'year' => $data['year'] ?? null,
            
            'student_name' => $data['student_name'] ?? null,
            'student_id_number' => $data['student_id'] ?? null,
            'programme' => $data['programme'] ?? null,
            'category' => $data['category'] ?? null,
            'supervisor_name' => $data['supervisor_name'] ?? null,

            'status' => $data['status'],
            'visibility' => $data['visibility'],
        ])->save();

        return redirect()->route('lecturer.archive.index')->with('success', 'Archive item updated.');
    }

    public function viewDocument(ArchiveItem $item)
    {
        $this->ensureLecturer();
        if ($item->created_by !== auth()->id() && !in_array($item->visibility, ['all_lecturers', 'public'])) abort(403);
        if (!$item->document_path) abort(404);
        return response()->file(storage_path('app/public/' . $item->document_path));
    }

    public function downloadAttachment(ArchiveItem $item)
    {
        $this->ensureLecturer();
        if ($item->created_by !== auth()->id() && !in_array($item->visibility, ['all_lecturers', 'public'])) abort(403);
        if (!$item->attachment_path) abort(404);
        return response()->download(storage_path('app/public/' . $item->attachment_path));
    }

    public function destroy(ArchiveItem $item)
    {
        $this->ensureLecturer();
        if ($item->created_by !== auth()->id()) abort(403);

        if ($item->document_path) Storage::disk('public')->delete($item->document_path);
        if ($item->attachment_path) Storage::disk('public')->delete($item->attachment_path);

        $item->delete();

        return back()->with('success', 'Archive item deleted.');
    }
}