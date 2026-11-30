<?php

namespace App\Http\Controllers;

use App\Models\ArchiveItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class StudentArchiveController extends Controller
{
    private function ensureStudent(): void
    {
        if (!auth()->check() || auth()->user()->role !== 'student') abort(403);
    }

    public function index(Request $request)
    {
        $this->ensureStudent();

        $q        = trim((string) $request->query('q', ''));
        $year     = $request->query('year');
        $category = $request->query('category');

        $items = ArchiveItem::query()
            ->where('is_published', true)
            ->when(\Schema::hasColumn('archive_items', 'status'), fn($qq) => $qq->where('status', 'published'))
            // THE FIX: Changed this to ONLY show 'public' items to students (not 'all_lecturers')
            ->when(\Schema::hasColumn('archive_items', 'visibility'), fn($qq) => $qq->where('visibility', 'public'))
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('title', 'like', "%{$q}%")
                        ->orWhere('student_name', 'like', "%{$q}%")
                        ->orWhere('supervisor_name', 'like', "%{$q}%")
                        ->orWhere('programme', 'like', "%{$q}%");
                });
            })
            ->when($year, fn($query) => $query->where('year', $year))
            ->when($category, fn($query) => $query->where('category', $category))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $years = ArchiveItem::query()
            ->where('is_published', true)
            ->whereNotNull('year')
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year');

        $categories = ArchiveItem::query()
            ->where('is_published', true)
            ->whereNotNull('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        return view('student.archive.index', compact('items', 'q', 'year', 'category', 'years', 'categories'));
    }

    public function show(ArchiveItem $item)
    {
        $this->ensureStudent();
        if (!$this->canStudentView($item)) abort(403);

        return view('student.archive.show', compact('item'));
    }

    public function viewPdf(ArchiveItem $item)
    {
        $this->ensureStudent();
        if (!$this->canStudentView($item)) abort(403);

        $path = $this->getPdfPath($item);

        if (!$path || !Storage::disk('public')->exists($path)) {
            return back()->with('error', 'File not found.');
        }

        return response()->file(storage_path('app/public/' . $path));
    }

    public function download(ArchiveItem $item)
    {
        $this->ensureStudent();
        if (!$this->canStudentView($item)) abort(403);

        $path = $this->getPdfPath($item);

        if (!$path || !Storage::disk('public')->exists($path)) {
            return back()->with('error', 'File not found.');
        }

        $downloadName =
            $item->file_original_name
            ?: ('archive-' . $item->id . '.pdf');

        return Storage::disk('public')->download($path, $downloadName);
    }

    private function getPdfPath(ArchiveItem $item): ?string
    {
        // Admin uploads use file_path
        if (!empty($item->file_path)) return $item->file_path;

        // Lecturer uploads use document_path
        if (!empty($item->document_path)) return $item->document_path;

        return null;
    }

    private function canStudentView(ArchiveItem $item): bool
    {
        if (!$item->is_published) return false;

        if (isset($item->status) && $item->status !== 'published') return false;
        
        // THE FIX: Allow student to view the file if the visibility is 'public'
        if (isset($item->visibility) && $item->visibility !== 'public') return false;

        return true;
    }
}