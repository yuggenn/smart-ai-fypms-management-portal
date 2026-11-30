@php
    $keywordsValue = old('keywords');
    if ($keywordsValue === null && isset($item) && $item?->keywords) {
        $keywordsValue = implode(', ', $item->keywords);
    }
@endphp

<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div class="md:col-span-2">
        <label class="block text-sm font-semibold text-gray-900">Title *</label>
        <input name="title" value="{{ old('title', $item->title ?? '') }}"
               class="mt-2 w-full rounded-xl border-gray-200 focus:border-indigo-500 focus:ring-indigo-500" />
        @error('title') <div class="mt-2 text-sm text-rose-600">{{ $message }}</div> @enderror
    </div>

    <div>
        <label class="block text-sm font-semibold text-gray-900">Student Name</label>
        <input name="student_name" value="{{ old('student_name', $item->student_name ?? '') }}"
               class="mt-2 w-full rounded-xl border-gray-200 focus:border-indigo-500 focus:ring-indigo-500" />
        @error('student_name') <div class="mt-2 text-sm text-rose-600">{{ $message }}</div> @enderror
    </div>

    <div>
        <label class="block text-sm font-semibold text-gray-900">Student ID (optional)</label>
        <input name="student_id_number" value="{{ old('student_id_number', $item->student_id_number ?? '') }}"
               class="mt-2 w-full rounded-xl border-gray-200 focus:border-indigo-500 focus:ring-indigo-500" />
        @error('student_id_number') <div class="mt-2 text-sm text-rose-600">{{ $message }}</div> @enderror
    </div>

    <div>
        <label class="block text-sm font-semibold text-gray-900">Programme</label>
        <input name="programme" value="{{ old('programme', $item->programme ?? '') }}"
               class="mt-2 w-full rounded-xl border-gray-200 focus:border-indigo-500 focus:ring-indigo-500" />
        @error('programme') <div class="mt-2 text-sm text-rose-600">{{ $message }}</div> @enderror
    </div>

    <div>
        <label class="block text-sm font-semibold text-gray-900">Year</label>
        <input type="number" name="year" value="{{ old('year', $item->year ?? '') }}"
               class="mt-2 w-full rounded-xl border-gray-200 focus:border-indigo-500 focus:ring-indigo-500" />
        @error('year') <div class="mt-2 text-sm text-rose-600">{{ $message }}</div> @enderror
    </div>

    <div>
        <label class="block text-sm font-semibold text-gray-900">Category</label>
        <input name="category" value="{{ old('category', $item->category ?? '') }}"
               placeholder="e.g. AI, Web, IoT"
               class="mt-2 w-full rounded-xl border-gray-200 focus:border-indigo-500 focus:ring-indigo-500" />
        @error('category') <div class="mt-2 text-sm text-rose-600">{{ $message }}</div> @enderror
    </div>

    <div>
        <label class="block text-sm font-semibold text-gray-900">Supervisor Name</label>
        <input name="supervisor_name" value="{{ old('supervisor_name', $item->supervisor_name ?? '') }}"
               class="mt-2 w-full rounded-xl border-gray-200 focus:border-indigo-500 focus:ring-indigo-500" />
        @error('supervisor_name') <div class="mt-2 text-sm text-rose-600">{{ $message }}</div> @enderror
    </div>

    <div class="md:col-span-2">
        <label class="block text-sm font-semibold text-gray-900">Abstract</label>
        <textarea name="abstract" rows="4"
                  class="mt-2 w-full rounded-xl border-gray-200 focus:border-indigo-500 focus:ring-indigo-500">{{ old('abstract', $item->abstract ?? '') }}</textarea>
        @error('abstract') <div class="mt-2 text-sm text-rose-600">{{ $message }}</div> @enderror
    </div>

    <div class="md:col-span-2">
        <label class="block text-sm font-semibold text-gray-900">Keywords (comma separated)</label>
        <input name="keywords" value="{{ $keywordsValue }}"
               placeholder="e.g. computer vision, yolo, tracking"
               class="mt-2 w-full rounded-xl border-gray-200 focus:border-indigo-500 focus:ring-indigo-500" />
        @error('keywords') <div class="mt-2 text-sm text-rose-600">{{ $message }}</div> @enderror
    </div>

    <div class="md:col-span-2">
        <label class="block text-sm font-semibold text-gray-900">
            PDF File {{ isset($item) && $item ? '(upload to replace)' : '*' }}
        </label>
        <input type="file" name="file" accept="application/pdf"
               class="mt-2 block w-full text-sm" />
        @error('file') <div class="mt-2 text-sm text-rose-600">{{ $message }}</div> @enderror

        @if(isset($item) && $item && $item->file_original_name)
            <div class="mt-2 text-xs text-gray-500">
                Current: {{ $item->file_original_name }}
            </div>
        @endif
    </div>

    <div class="md:col-span-2 flex items-center gap-2">
        <input type="checkbox" name="is_published" value="1"
               class="rounded border-gray-300"
               @checked(old('is_published', $item->is_published ?? true)) />
        <span class="text-sm text-gray-700">Published (visible when you later enable lecturer/student view)</span>
        @error('is_published') <div class="mt-2 text-sm text-rose-600">{{ $message }}</div> @enderror
    </div>
</div>