<x-app-shell title="Archive Details">
    <div class="space-y-6">

        <div class="flex items-start justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold text-gray-900">{{ $item->title }}</h1>
                <p class="mt-1 text-sm text-gray-600">Archive details.</p>
            </div>

            <div class="flex gap-2">
                <a href="{{ route('admin.archive.download', $item) }}"
                   class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    Download PDF
                </a>
                <a href="{{ route('admin.archive.edit', $item) }}"
                   class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-900 hover:bg-gray-50">
                    Edit
                </a>
                <a href="{{ route('admin.archive.index') }}"
                   class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-900 hover:bg-gray-50">
                    Back
                </a>
            </div>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white shadow-sm overflow-hidden">
            <div class="p-6 space-y-4 text-sm">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div><span class="font-semibold">Student:</span> {{ $item->student_name ?? '-' }}</div>
                    <div><span class="font-semibold">Student ID:</span> {{ $item->student_id_number ?? '-' }}</div>
                    <div><span class="font-semibold">Programme:</span> {{ $item->programme ?? '-' }}</div>
                    <div><span class="font-semibold">Year:</span> {{ $item->year ?? '-' }}</div>
                    <div><span class="font-semibold">Category:</span> {{ $item->category ?? '-' }}</div>
                    <div><span class="font-semibold">Supervisor:</span> {{ $item->supervisor_name ?? '-' }}</div>
                </div>

                <div>
                    <div class="font-semibold mb-1">Abstract</div>
                    <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 whitespace-pre-wrap">
                        {{ $item->abstract ?? '—' }}
                    </div>
                </div>

                <div>
                    <div class="font-semibold mb-1">Keywords</div>
                    <div class="text-gray-700">
                        {{ $item->keywords ? implode(', ', $item->keywords) : '—' }}
                    </div>
                </div>

                <div class="text-xs text-gray-500">
                    Uploaded by: {{ optional($item->creator)->name ?? 'Admin' }} •
                    File: {{ $item->file_original_name ?? 'PDF' }} •
                    Size: {{ $item->file_size ? number_format($item->file_size / 1024, 0) . ' KB' : '-' }}
                </div>
            </div>
        </div>

    </div>
</x-app-shell>