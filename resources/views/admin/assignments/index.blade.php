<x-app-shell title="Manage Assignments">

    <style>
        body, main { background-color: #ffffff !important; }
        h1, h2, h3, .premium-title { font-family: 'Playfair Display', serif !important; letter-spacing: -0.01em; }
        .system-mono { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, monospace !important; }
    </style>

    <div class="max-w-[1400px] mx-auto py-4">

        @if(session('success'))
            <div class="mb-6 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-bold rounded-xl flex items-center gap-3 shadow-sm">
                <svg class="w-5 h-5 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                {{ session('success') }}
            </div>
        @endif

        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
            <div>
                <h2 class="premium-title text-3xl font-bold text-slate-900">Manage Assignments</h2>
                <p class="text-slate-500 text-sm mt-1">Oversee project milestones and student submission progress.</p>
            </div>
            
            <a href="{{ route('admin.assignments.create') }}" class="inline-flex items-center justify-center gap-2 bg-[#0f172a] hover:bg-slate-800 text-white font-bold text-xs uppercase tracking-widest px-6 py-3.5 rounded-xl transition-all shadow-sm">
                <span class="text-base font-normal">➕</span>
                Create New Assignment
            </a>
        </div>

        <!-- Assignments Table -->
        <div class="bg-white border border-slate-200 rounded-[2rem] overflow-hidden shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-100 bg-slate-50/70 text-[11px] font-black text-slate-400 uppercase tracking-widest">
                            <th class="py-5 px-8">Assignment Title</th>
                            <th class="py-5 px-6">Due Date</th>
                            <th class="py-5 px-6">Submissions</th>
                            <th class="py-5 px-8 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm font-medium text-slate-700">
                        @forelse($assignments as $assignment)
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="py-5 px-8">
                                    <div class="flex flex-col">
                                        <span class="font-bold text-slate-900 leading-tight">{{ $assignment->title }}</span>
                                        <span class="text-xs text-slate-400 font-medium mt-0.5">No points</span>
                                    </div>
                                </td>
                                <td class="py-5 px-6">
                                    <span class="system-mono font-semibold text-slate-700 text-xs">
                                        {{ \Carbon\Carbon::parse($assignment->due_date)->format('d M Y, h:i A') }}
                                    </span>
                                </td>
                                <td class="py-5 px-6">
                                    <span class="inline-flex items-center gap-1.5 text-[11px] font-bold text-indigo-700 bg-indigo-50 border border-indigo-100 px-3 py-1 rounded-md">
                                        {{ $assignment->submissions_count ?? 0 }} Turned In
                                    </span>
                                </td>
                                <td class="py-5 px-8 text-right">
                                    <div class="inline-flex items-center justify-end gap-2 w-full">
                                        <!-- View Button -->
                                        <a href="{{ route('admin.assignments.show', $assignment->id) }}" 
                                           class="text-indigo-600 hover:text-indigo-800 bg-indigo-50 hover:bg-indigo-100 px-4 py-2 rounded-lg transition-all text-[11px] font-bold uppercase tracking-wider">
                                            View Work →
                                        </a>
                                        
                                        <!-- Delete Button -->
                                        <form action="{{ route('admin.assignments.destroy', $assignment->id) }}" method="POST" 
                                              onsubmit="return confirm('Are you sure? All submissions will be permanently deleted.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" 
                                                    class="text-rose-600 hover:text-rose-800 bg-rose-50 hover:bg-rose-100 px-4 py-2 rounded-lg transition-all text-[11px] font-bold uppercase tracking-wider">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-12 text-center text-slate-400 font-medium">No assignments published yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            @if($assignments->hasPages())
                <div class="px-8 py-4 border-t border-slate-100 bg-slate-50/50">
                    {{ $assignments->links() }}
                </div>
            @endif
        </div>

    </div>
</x-app-shell>