<x-app-shell title="Edit Archive">
    <div class="space-y-6">

        <div class="flex items-start justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold text-gray-900">Edit Archive Item</h1>
                <p class="mt-1 text-sm text-gray-600">Update metadata or replace the PDF.</p>
            </div>

            <a href="{{ route('admin.archive.index') }}"
               class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-900 hover:bg-gray-50">
                Back
            </a>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white shadow-sm overflow-hidden">
            <div class="p-5">
                <form method="POST" action="{{ route('admin.archive.update', $item) }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    @method('PUT')

                    @include('admin.archive.partials.form', ['item' => $item])

                    <div class="flex justify-end">
                        <button class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                            Update
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</x-app-shell>