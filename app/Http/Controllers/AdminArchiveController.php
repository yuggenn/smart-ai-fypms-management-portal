<?php

namespace App\Http\Controllers;

use App\Models\ArchiveItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AdminArchiveController extends Controller
{
    private function ensureAdmin(): void
    {
        if (!auth()->check() || auth()->user()->role !== 'admin') abort(403);
    }

    public function index(Request $request)
    {
        $this->ensureAdmin();

        $q        = trim((string) $request->query('q', ''));
        $year     = $request->query('year');
        $category = $request->query('category');
        $published = $request->query('published'); // 1 / 0 / null

        $items = ArchiveItem::query()
            ->when($q, function ($query) use ($q) {
                $query->where(function ($qq) use ($q) {
                    $qq->where('title', 'like', "%{$q}%")
                       ->orWhere('student_name', 'like', "%{$q}%")
                       ->orWhere('supervisor_name', 'like', "%{$q}%");
                });
            })
            ->when($year, fn($query) => $query->where('year', $year))
            ->when($category, fn($query) => $query->where('category', $category))
            ->when($published !== null && $published !== '', fn($query) => $query->where('is_published', (bool)$published))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        // For filter dropdowns
        $years = ArchiveItem::query()->whereNotNull('year')->distinct()->orderByDesc('year')->pluck('year');
        $categories = ArchiveItem::query()->whereNotNull('category')->distinct()->orderBy('category')->pluck('category');

        return view('admin.archive.index', compact('items', 'q', 'year', 'category', 'published', 'years', 'categories'));
    }

    public function create()
    {
        $this->ensureAdmin();
        return view('admin.archive.create');
    }

    public function store(Request $request)
    {
        $this->ensureAdmin();

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'student_name' => ['nullable', 'string', 'max:255'],
            'student_id_number' => ['nullable', 'string', 'max:50'],
            'programme' => ['nullable', 'string', 'max:255'],
            'year' => ['nullable', 'integer', 'min:2000', 'max:' . (date('Y') + 1)],
            'category' => ['nullable', 'string', 'max:100'],
            'supervisor_name' => ['nullable', 'string', 'max:255'],
            'abstract' => ['nullable', 'string', 'max:5000'],
            'keywords' => ['nullable', 'string', 'max:500'], // comma separated
            'is_published' => ['nullable', 'boolean'],

            'file' => ['required', 'file', 'mimes:pdf', 'max:10240'], // 10MB
        ]);

        $file = $request->file('file');
        $path = $file->store('archives', 'public');

        $keywordsArray = null;
        if (!empty($data['keywords'])) {
            $keywordsArray = collect(explode(',', $data['keywords']))
                ->map(fn($x) => trim($x))
                ->filter()
                ->values()
                ->all();
        }

        ArchiveItem::create([
            'created_by' => auth()->id(),
            'title' => $data['title'],
            'student_name' => $data['student_name'] ?? null,
            'student_id_number' => $data['student_id_number'] ?? null,
            'programme' => $data['programme'] ?? null,
            'year' => $data['year'] ?? null,
            'category' => $data['category'] ?? null,
            'supervisor_name' => $data['supervisor_name'] ?? null,
            'abstract' => $data['abstract'] ?? null,
            'keywords' => $keywordsArray,
            'file_path' => $path,
            'file_original_name' => $file->getClientOriginalName(),
            'file_size' => $file->getSize(),
            'is_published' => (bool)($data['is_published'] ?? true),
        ]);

        return redirect()->route('admin.archive.index')->with('success', 'Archive item added.');
    }

    public function show(ArchiveItem $item)
    {
        $this->ensureAdmin();
        return view('admin.archive.show', compact('item'));
    }

    public function edit(ArchiveItem $item)
    {
        $this->ensureAdmin();
        return view('admin.archive.edit', compact('item'));
    }

    public function update(Request $request, ArchiveItem $item)
    {
        $this->ensureAdmin();

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'student_name' => ['nullable', 'string', 'max:255'],
            'student_id_number' => ['nullable', 'string', 'max:50'],
            'programme' => ['nullable', 'string', 'max:255'],
            'year' => ['nullable', 'integer', 'min:2000', 'max:' . (date('Y') + 1)],
            'category' => ['nullable', 'string', 'max:100'],
            'supervisor_name' => ['nullable', 'string', 'max:255'],
            'abstract' => ['nullable', 'string', 'max:5000'],
            'keywords' => ['nullable', 'string', 'max:500'],
            'is_published' => ['nullable', 'boolean'],

            'file' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        $keywordsArray = null;
        if (!empty($data['keywords'])) {
            $keywordsArray = collect(explode(',', $data['keywords']))
                ->map(fn($x) => trim($x))
                ->filter()
                ->values()
                ->all();
        }

        // Replace file if uploaded
        if ($request->hasFile('file')) {
            if ($item->file_path && Storage::disk('public')->exists($item->file_path)) {
                Storage::disk('public')->delete($item->file_path);
            }

            $file = $request->file('file');
            $path = $file->store('archives', 'public');

            $item->file_path = $path;
            $item->file_original_name = $file->getClientOriginalName();
            $item->file_size = $file->getSize();
        }

        $item->fill([
            'title' => $data['title'],
            'student_name' => $data['student_name'] ?? null,
            'student_id_number' => $data['student_id_number'] ?? null,
            'programme' => $data['programme'] ?? null,
            'year' => $data['year'] ?? null,
            'category' => $data['category'] ?? null,
            'supervisor_name' => $data['supervisor_name'] ?? null,
            'abstract' => $data['abstract'] ?? null,
            'keywords' => $keywordsArray,
            'is_published' => (bool)($data['is_published'] ?? false),
        ])->save();

        return redirect()->route('admin.archive.index')->with('success', 'Archive item updated.');
    }

    public function destroy(ArchiveItem $item)
    {
        $this->ensureAdmin();

        if ($item->file_path && Storage::disk('public')->exists($item->file_path)) {
            Storage::disk('public')->delete($item->file_path);
        }

        $item->delete();

        return redirect()->route('admin.archive.index')->with('success', 'Archive item deleted.');
    }

public function download(ArchiveItem $item)
{
    $this->ensureAdmin();

    // Support BOTH admin uploads (file_path) and lecturer uploads (document_path)
    $path = $item->document_path ?: $item->file_path;

    if (!$path || !Storage::disk('public')->exists($path)) {
        return back()->with('error', 'File not found.');
    }

    // Use best filename available
    $downloadName =
        $item->file_original_name
        ?: ($item->title ? str($item->title)->slug('-') . '.pdf' : ('archive-' . $item->id . '.pdf'));

    return Storage::disk('public')->download($path, $downloadName);
}
}