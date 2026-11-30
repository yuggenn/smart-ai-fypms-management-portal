<x-app-shell title="Assign Supervisor">

    <style>
        body, main { background-color: #ffffff !important; }
        h1, h2, h3, .premium-title { font-family: 'Playfair Display', serif !important; letter-spacing: -0.01em; }
        .system-mono { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, monospace !important; }
        
        /* Custom scrollbar for the sticky supervisor list */
        .custom-scrollbar::-webkit-scrollbar { width: 4px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
        .custom-scrollbar:hover::-webkit-scrollbar-thumb { background: #cbd5e1; }
    </style>

    <div class="max-w-[1400px] mx-auto py-4">

        {{-- Header & Alerts --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
            <div>
                <h2 class="premium-title text-3xl font-bold text-slate-900">Supervisor Allocation</h2>
                <p class="text-slate-500 text-sm mt-1">Distribute students to faculty based on available supervision quotas.</p>
            </div>
            <a href="{{ route('dashboard') }}" class="inline-flex items-center justify-center gap-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs uppercase tracking-widest px-6 py-3.5 rounded-xl transition-all shadow-sm">
                &larr; Back to Dashboard
            </a>
        </div>

        @if(session('success'))
            <div class="mb-6 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-bold rounded-xl flex items-center gap-3 shadow-sm">
                <svg class="w-5 h-5 text-emerald-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="mb-6 p-4 bg-rose-50 border border-rose-200 text-rose-800 text-sm font-bold rounded-xl flex items-center gap-3 shadow-sm">
                <svg class="w-5 h-5 text-rose-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                {{ session('error') }}
            </div>
        @endif

        {{-- Filters --}}
        <div class="flex items-center gap-3 mb-6">
            <a href="{{ route('admin.assign.index') }}" class="rounded-xl border {{ request('filter') !== 'unassigned' ? 'bg-indigo-50 border-indigo-200 text-indigo-700 font-bold' : 'bg-white border-slate-200 text-slate-600 font-medium hover:bg-slate-50' }} px-5 py-2.5 text-xs uppercase tracking-widest transition-colors">
                All Students
            </a>
            <a href="{{ route('admin.assign.index', ['filter' => 'unassigned']) }}" class="rounded-xl border {{ request('filter') === 'unassigned' ? 'bg-amber-50 border-amber-200 text-amber-700 font-bold' : 'bg-white border-slate-200 text-slate-600 font-medium hover:bg-slate-50' }} px-5 py-2.5 text-xs uppercase tracking-widest transition-colors flex items-center gap-2">
                Unassigned Only
            </a>
        </div>

        <div class="grid gap-8 lg:grid-cols-3 items-start">

            {{-- 1. Sticky Supervisor Roster --}}
            <div class="lg:col-span-1 sticky top-6 bg-white rounded-[2rem] border border-slate-200 shadow-sm flex flex-col max-h-[calc(100vh-2rem)]">
                <div class="p-6 border-b border-slate-100 bg-slate-50/50 rounded-t-[2rem]">
                    <h3 class="premium-title text-lg font-bold text-slate-800">Faculty Quotas</h3>
                    <p class="text-[11px] text-slate-500 mt-1 uppercase tracking-wider font-bold">Live Availability</p>
                </div>

                <div class="p-4 overflow-y-auto custom-scrollbar flex-1 space-y-3">
                    @foreach($lecturers as $lec)
                        @php
                            $available = $lec->is_available && $lec->remaining > 0;
                        @endphp
                        <div class="p-4 rounded-2xl border {{ $available ? 'border-slate-100 bg-white hover:border-indigo-100 hover:shadow-md' : 'border-rose-100 bg-rose-50/30' }} transition-all">
                            <div class="flex justify-between items-start mb-2">
                                <div>
                                    <h4 class="font-bold text-slate-900 text-sm">{{ $lec->name }}</h4>
                                    <p class="text-[10px] text-slate-400 system-mono mt-0.5">{{ $lec->email }}</p>
                                </div>
                                <span class="w-2.5 h-2.5 rounded-full {{ $available ? 'bg-emerald-400 shadow-[0_0_8px_rgba(52,211,153,0.5)]' : 'bg-rose-400' }}"></span>
                            </div>
                            
                            <div class="flex items-center gap-4 mt-3 pt-3 border-t {{ $available ? 'border-slate-50' : 'border-rose-100' }}">
                                <div class="flex-1 text-center">
                                    <div class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Total</div>
                                    <div class="font-black text-slate-700">{{ $lec->quota }}</div>
                                </div>
                                <div class="w-px h-6 bg-slate-200"></div>
                                <div class="flex-1 text-center">
                                    <div class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Taken</div>
                                    <div class="font-black text-slate-700">{{ $lec->taken }}</div>
                                </div>
                                <div class="w-px h-6 bg-slate-200"></div>
                                <div class="flex-1 text-center">
                                    <div class="text-[10px] uppercase font-bold {{ $available ? 'text-indigo-500' : 'text-rose-500' }} tracking-wider">Left</div>
                                    <div class="font-black {{ $available ? 'text-indigo-600' : 'text-rose-600' }} text-lg leading-none">{{ $lec->remaining }}</div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- 2. Student Assignment Cards --}}
            <div class="lg:col-span-2 space-y-5">
                @if($students->count() === 0)
                    <div class="bg-white rounded-[2rem] border border-slate-200 p-12 text-center shadow-sm">
                        <div class="w-16 h-16 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-4 text-slate-300">
                            <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        </div>
                        <h3 class="premium-title text-xl font-bold text-slate-700 mb-1">All Caught Up!</h3>
                        <p class="text-slate-500 text-sm">No students currently match this filter.</p>
                    </div>
                @else
                    @foreach($students as $stu)
                        <div class="bg-white rounded-[2rem] border border-slate-200 shadow-sm overflow-hidden relative group hover:border-indigo-200 transition-colors">
                            
                            {{-- Decorative Status Line --}}
                            <div class="absolute top-0 left-0 w-1.5 h-full {{ $stu->supervisor_id ? 'bg-emerald-400' : 'bg-amber-400' }}"></div>

                            <div class="p-6 md:p-8 pl-10 md:pl-12">
                                {{-- Student Info Header --}}
                                <div class="flex flex-col md:flex-row md:items-start justify-between gap-4 mb-6">
                                    <div>
                                        <h3 class="text-lg font-bold text-slate-900 leading-tight">{{ $stu->name }}</h3>
                                        <p class="text-sm text-slate-500 mt-0.5">{{ $stu->email }}</p>
                                    </div>
                                    <div>
                                        @if($stu->supervisor_id)
                                            <span class="inline-flex items-center gap-1.5 bg-emerald-50 border border-emerald-200 text-emerald-700 px-3 py-1.5 rounded-lg text-[10px] font-black uppercase tracking-widest shadow-sm">
                                                <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full"></span> Assigned
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 bg-amber-50 border border-amber-200 text-amber-700 px-3 py-1.5 rounded-lg text-[10px] font-black uppercase tracking-widest shadow-sm animate-pulse">
                                                <span class="w-1.5 h-1.5 bg-amber-500 rounded-full"></span> Unassigned
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                {{-- Action Area --}}
                                <div class="bg-slate-50 rounded-2xl p-5 border border-slate-100">
                                    
                                    @if(!$stu->supervisor_id)
                                        {{-- STATE 1: UNASSIGNED --}}
                                        <form method="POST" action="{{ route('admin.assign.store', $stu) }}" class="flex flex-col md:flex-row gap-4 items-end">
                                            @csrf
                                            <input type="hidden" name="mode" value="assign">

                                            <div class="flex-1 w-full">
                                                <label class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-2 block">Select Supervisor</label>
                                                <select name="supervisor_id" required class="w-full rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500 bg-white shadow-sm font-medium">
                                                    <option value="">-- Choose from available faculty --</option>
                                                    @foreach($lecturers as $lec)
                                                        <option value="{{ $lec->id }}" {{ !$lec->is_available || $lec->remaining <= 0 ? 'disabled' : '' }}>
                                                            {{ $lec->name }} ({{ $lec->remaining }} slots left) {{ !$lec->is_available || $lec->remaining <= 0 ? ' - FULL' : '' }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div class="flex items-center gap-4 w-full md:w-auto">
                                                <label class="flex items-center gap-2 cursor-pointer group/check">
                                                    <div class="relative flex items-center">
                                                        <input type="checkbox" name="force" class="peer sr-only">
                                                        <div class="w-9 h-5 bg-slate-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-indigo-500 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-indigo-500"></div>
                                                    </div>
                                                    <span class="text-[10px] font-bold text-slate-500 uppercase tracking-widest group-hover/check:text-indigo-600 transition-colors">Force</span>
                                                </label>

                                                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs uppercase tracking-widest px-6 py-3 rounded-xl transition-all shadow-sm flex-1 md:flex-none whitespace-nowrap">
                                                    Assign Now
                                                </button>
                                            </div>
                                        </form>

                                    @else
                                        {{-- STATE 2: ALREADY ASSIGNED --}}
                                        <div class="mb-4 pb-4 border-b border-slate-200/60">
                                            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Currently Supervised By</p>
                                            <p class="text-sm font-bold text-slate-900 flex items-center gap-2">
                                                <svg class="w-4 h-4 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                                {{ $stu->supervisor?->name }} 
                                                <span class="text-slate-400 font-normal ml-1 system-mono">({{ $stu->supervisor?->email }})</span>
                                            </p>
                                        </div>

                                        <form method="POST" action="{{ route('admin.assign.store', $stu) }}" class="flex flex-col md:flex-row gap-4 items-end">
                                            @csrf
                                            <input type="hidden" name="mode" value="change">

                                            <div class="flex-1 w-full">
                                                <label class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-2 block text-rose-500">Transfer Supervisor</label>
                                                <select name="supervisor_id" required class="w-full rounded-xl border-slate-200 text-sm focus:border-rose-500 focus:ring-rose-500 bg-white shadow-sm font-medium">
                                                    <option value="">-- Select new supervisor --</option>
                                                    @foreach($lecturers as $lec)
                                                        <option value="{{ $lec->id }}" {{ $stu->supervisor_id == $lec->id ? 'disabled' : '' }}>
                                                            {{ $lec->name }} ({{ $lec->remaining }} slots left)
                                                            {{ $stu->supervisor_id == $lec->id ? ' [Current]' : '' }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div class="flex items-center gap-4 w-full md:w-auto">
                                                <label class="flex items-center gap-2 cursor-pointer group/check" title="Acknowledge proposal reassignment">
                                                    <input type="checkbox" name="confirm_change" required class="w-4 h-4 rounded border-slate-300 text-rose-500 focus:ring-rose-500">
                                                    <span class="text-[10px] font-bold text-slate-500 uppercase tracking-widest group-hover/check:text-rose-600 transition-colors">Confirm</span>
                                                </label>

                                                <label class="flex items-center gap-2 cursor-pointer group/check">
                                                    <input type="checkbox" name="force" class="w-4 h-4 rounded border-slate-300 text-rose-500 focus:ring-rose-500">
                                                    <span class="text-[10px] font-bold text-slate-500 uppercase tracking-widest group-hover/check:text-rose-600 transition-colors">Force</span>
                                                </label>

                                                <button type="submit" class="bg-slate-800 hover:bg-rose-600 text-white font-bold text-xs uppercase tracking-widest px-6 py-3 rounded-xl transition-colors shadow-sm flex-1 md:flex-none whitespace-nowrap">
                                                    Transfer
                                                </button>
                                            </div>
                                        </form>
                                    @endif

                                </div>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>

        </div>
    </div>
</x-app-shell>