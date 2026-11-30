<x-app-shell title="Assignment Details">
    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200">
                <div class="flex justify-between items-start">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-900">{{ $assignment->title }}</h2>
                        <p class="text-sm text-gray-500 mt-1">Due: {{ \Carbon\Carbon::parse($assignment->due_date)->format('d M Y, h:i A') }}</p>
                        <div class="mt-4 p-4 bg-gray-50 rounded-lg text-sm text-gray-700 whitespace-pre-wrap">
                            <strong>Instructions:</strong><br>
                            {{ $assignment->instructions ?? 'No instructions provided.' }}
                        </div>
                    </div>
                    <a href="{{ route('admin.assignments.index') }}" class="text-indigo-600 hover:text-indigo-900 font-semibold text-sm bg-indigo-50 px-4 py-2 rounded-lg">
                        &larr; Back to List
                    </a>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-xl border border-gray-200">
                <div class="px-6 py-4 border-b border-gray-200 bg-gray-50 flex justify-between items-center">
                    <h3 class="text-lg font-bold text-gray-800">Student Submissions ({{ $assignment->submissions->count() }})</h3>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Student Name</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Submitted On</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Status</th>
                                <th scope="col" class="px-6 py-4 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Document</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse($assignment->submissions as $submission)
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="flex-shrink-0 h-10 w-10 bg-indigo-100 rounded-full flex items-center justify-center text-indigo-700 font-bold">
                                                {{ strtoupper(substr($submission->student->name, 0, 1)) }}
                                            </div>
                                            <div class="ml-4">
                                                <div class="text-sm font-bold text-gray-900">{{ $submission->student->name }}</div>
                                                <div class="text-sm text-gray-500">{{ $submission->student->email }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                        {{ \Carbon\Carbon::parse($submission->submitted_at)->format('d M Y, h:i A') }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                                            Turned In
                                        </span>
                                    </td>
                                    
                                    {{-- SECURE VIEW AND DOWNLOAD BUTTONS --}}
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        @if($submission->file_path)
                                            <div class="flex items-center justify-end gap-3">
                                                <a href="{{ route('admin.submissions.view', $submission->id) }}" target="_blank" class="text-indigo-600 hover:text-indigo-900 flex items-center gap-1 font-bold transition-colors">
                                                    📄 View PDF
                                                </a>
                                                <span class="text-gray-300">|</span>
                                                <a href="{{ route('admin.submissions.download', $submission->id) }}" class="text-emerald-600 hover:text-emerald-900 flex items-center gap-1 font-bold transition-colors">
                                                    📥 Download
                                                </a>
                                            </div>
                                        @else
                                            <span class="text-gray-400 italic">No file uploaded</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-12 text-center text-gray-500">
                                        No students have submitted this assignment yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</x-app-shell>