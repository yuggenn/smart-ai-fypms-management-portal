<x-app-shell title="Archive Library">
    <div class="space-y-6">

        <div class="flex items-start justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold text-gray-900">Archive Library</h1>
                <p class="mt-1 text-sm text-gray-600">Upload and manage past project reports (PDF).</p>
            </div>

            <a href="{{ route('admin.archive.create') }}"
               class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700">
                + Add Archive
            </a>
        </div>

        @if(session('success'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                {{ session('error') }}
            </div>
        @endif

        <div class="rounded-2xl border border-gray-200 bg-white shadow-sm overflow-hidden">
            <div class="p-4 border-b border-gray-100">
                <form method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-3">
                    <input type="text" name="q" value="{{ $q }}"
                           placeholder="Search title / student / supervisor..."
                           class="rounded-xl border-gray-200 focus:border-indigo-500 focus:ring-indigo-500 md:col-span-2" />

                    <select name="year" class="rounded-xl border-gray-200 focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">All years</option>
                        @foreach($years as $y)
                            <option value="{{ $y }}" @selected((string)$year === (string)$y)>{{ $y }}</option>
                        @endforeach
                    </select>

                    <select name="category" class="rounded-xl border-gray-200 focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">All categories</option>
                        @foreach($categories as $c)
                            <option value="{{ $c }}" @selected((string)$category === (string)$c)>{{ $c }}</option>
                        @endforeach
                    </select>

                    <select name="published" class="rounded-xl border-gray-200 focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">All visibility</option>
                        <option value="1" @selected((string)$published === "1")>Published</option>
                        <option value="0" @selected((string)$published === "0")>Hidden</option>
                    </select>

                    <div class="flex gap-2 md:col-span-5">
                        <button class="rounded-xl bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-800">
                            Filter
                        </button>
                        <a href="{{ route('admin.archive.index') }}"
                           class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-900 hover:bg-gray-50">
                            Reset
                        </a>
                    </div>
                </form>
            </div>

            @if($items->count() === 0)
                <div class="p-6 text-sm text-gray-600">No archive items found.</div>
            @else
                <div class="divide-y divide-gray-100">
                    @foreach($items as $item)
                        <div class="p-5 flex items-start justify-between gap-4">
                            <div class="min-w-0">
                                <div class="truncate text-sm font-semibold text-gray-900">
                                    {{ $item->title }}
                                </div>

                                <div class="mt-1 text-xs text-gray-500 space-y-1">
                                    <div>
                                        @if($item->student_name)
                                            <span class="font-semibold">Student:</span> {{ $item->student_name }}
                                        @endif
                                        @if($item->year)
                                            <span class="ml-2 font-semibold">Year:</span> {{ $item->year }}
                                        @endif
                                        @if($item->category)
                                            <span class="ml-2 font-semibold">Category:</span> {{ $item->category }}
                                        @endif
                                    </div>
                                    @if($item->supervisor_name)
                                        <div><span class="font-semibold">Supervisor:</span> {{ $item->supervisor_name }}</div>
                                    @endif
                                </div>

                                <div class="mt-3 flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center rounded-full border px-3 py-1 text-xs font-semibold
                                        {{ $item->is_published ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-gray-50 text-gray-700 border-gray-200' }}">
                                        {{ $item->is_published ? 'Published' : 'Hidden' }}
                                    </span>

                                    <a class="text-xs font-semibold text-indigo-600 hover:underline"
                                       href="{{ route('admin.archive.download', $item) }}">
                                        Download PDF →
                                    </a>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <a href="{{ route('admin.archive.show', $item) }}"
                                   class="rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm font-semibold text-gray-900 hover:bg-gray-50">
                                    View
                                </a>
                                <a href="{{ route('admin.archive.edit', $item) }}"
                                   class="rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm font-semibold text-gray-900 hover:bg-gray-50">
                                    Edit
                                </a>
                                <form method="POST" action="{{ route('admin.archive.destroy', $item) }}"
                                      onsubmit="return confirm('Delete this archive item?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-100">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="p-4 border-t border-gray-100">
                    {{ $items->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-shell>