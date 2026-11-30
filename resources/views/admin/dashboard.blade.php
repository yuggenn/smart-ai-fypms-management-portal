<x-app-shell title="Admin Dashboard">
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400..900;1,400..900&family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap');
        
        body, main, .min-h-screen, .bg-gray-100 {
            background-color: #ffffff !important;
            font-family: 'Plus Jakarta Sans', sans-serif !important;
        }

        header.bg-white.shadow { display: none !important; }

        h1, h2, h3, h4, .premium-title {
            font-family: 'Playfair Display', serif !important;
            letter-spacing: -0.01em;
        }

        .force-jakarta { font-family: 'Plus Jakarta Sans', sans-serif !important; }
        .system-mono { font-family: ui-monospace, SFMono-Regular, monospace !important; }

        .custom-scrollbar::-webkit-scrollbar { width: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: #f8fafc; border-radius: 8px; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 8px; }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
    </style>

    @php
        // 1. Fetch Core Data First
        $allStudents = \App\Models\User::where('role', 'student')->get();
        $totalLecturers = \App\Models\User::where('role', 'lecturer')->count();
        $totalAdmins = \App\Models\User::where('role', 'admin')->count();
        $totalUsersCount = $allStudents->count() + $totalLecturers + $totalAdmins;

        // 2. Calculate Live Task Progress, Meeting Metrics & At-Risk Counts
        $totalAssignments = \App\Models\Assignment::count();
        $atRiskCount = 0;
        
        $chartStudentNames = [];
        $chartCompletedMeetings = [];
        $chartPendingMeetings = [];

        foreach($allStudents as $student) {
            // Task Progress Calculation
            $completedCount = \App\Models\AssignmentSubmission::where('student_id', $student->id)
                                ->whereNotNull('file_path')
                                ->count();
            
            $progress = $totalAssignments > 0 ? round(($completedCount / $totalAssignments) * 100) : 0;
            $student->calculated_progress = $progress; // Save for the list below

            // If progress is strictly less than 40%, flag as At-Risk!
            if ($progress < 40) {
                $atRiskCount++;
            }

            // FIXED: Dynamically calculate verified completed meetings for each student directly from consultations table
            $completedMeetingsCount = 0;
            if (\Illuminate\Support\Facades\Schema::hasTable('consultations')) {
                $completedMeetingsCount = \Illuminate\Support\Facades\DB::table('consultations')
                    ->where(function($q) use ($student) {
                        $q->where('student_id', $student->id);
                        if (\Illuminate\Support\Facades\Schema::hasColumn('consultations', 'user_id')) {
                            $q->orWhere('user_id', $student->id);
                        }
                    })
                    ->where(function($q) {
                        $q->where('status', 'Completed')
                          ->orWhere('status', 'completed')
                          ->orWhere('status', 'COMPLETED');
                    })
                    ->count();
            }

            $student->completed_meetings = min(6, $completedMeetingsCount);
            $total = 6; 
            
            // Populate chart datasets safely for the first 6 students
            if (count($chartStudentNames) < 6) {
                $chartStudentNames[] = $student->name;
                $chartCompletedMeetings[] = (int) $student->completed_meetings;
                $chartPendingMeetings[] = max(0, $total - (int) $student->completed_meetings);
            }
        }
    @endphp

    <div class="max-w-[1400px] mx-auto py-8 px-4 sm:px-6 lg:px-8">

        {{-- UPGRADED HORIZONTAL KPI CARDS WITH BUTTONS --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-8">
            @foreach([
                ['title' => 'Total Users', 'count' => $totalUsersCount, 'color' => 'indigo', 'bg' => 'bg-indigo-50', 'text' => 'text-indigo-600', 'btnHover' => 'group-hover:bg-indigo-600 group-hover:text-white group-hover:border-indigo-600', 'link' => '/admin/users', 'linkText' => 'Manage Users'],
                ['title' => 'Unassigned', 'count' => \App\Models\User::where('role', 'student')->whereNull('supervisor_id')->count(), 'color' => 'amber', 'bg' => 'bg-amber-50', 'text' => 'text-amber-600', 'btnHover' => 'group-hover:bg-amber-500 group-hover:text-white group-hover:border-amber-500', 'link' => '/admin/assign-supervisor', 'linkText' => 'Assign Supervisor'],
                
                ['title' => 'FYP Templates', 'count' => \App\Models\Template::count(), 'color' => 'sky', 'bg' => 'bg-sky-50', 'text' => 'text-sky-600', 'btnHover' => 'group-hover:bg-sky-500 group-hover:text-white group-hover:border-sky-500', 'link' => '/templates', 'linkText' => 'Manage Files'],
                
                ['title' => 'At-Risk (< 40%)', 'count' => $atRiskCount, 'color' => 'rose', 'bg' => 'bg-rose-50', 'text' => 'text-rose-600', 'btnHover' => 'group-hover:bg-rose-600 group-hover:text-white group-hover:border-rose-600', 'link' => '/admin/users?role=at-risk', 'linkText' => 'View List']
            ] as $kpi)
            <a href="{{ $kpi['link'] }}" class="p-5 rounded-2xl border border-slate-200 bg-white hover:border-slate-300 transition-all shadow-sm flex flex-col justify-between h-32 group relative overflow-hidden">
                <div class="flex justify-between items-start mb-2">
                    <span class="text-[11px] font-black uppercase tracking-widest {{ $kpi['text'] }}">{{ $kpi['title'] }}</span>
                    <div class="p-1.5 {{ $kpi['bg'] }} {{ $kpi['text'] }} rounded-lg group-hover:scale-110 transition-transform">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"></path></svg>
                    </div>
                </div>
                <div class="flex justify-between items-end">
                    <span class="text-4xl font-extrabold text-slate-900 leading-none force-jakarta">{{ $kpi['count'] }}</span>
                    
                    <span class="text-[10px] font-bold uppercase tracking-widest px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 text-slate-500 {{ $kpi['btnHover'] }} transition-all flex items-center gap-1 shadow-sm">
                        {{ $kpi['linkText'] }} <span class="text-sm leading-none">&rarr;</span>
                    </span>
                </div>
            </a>
            @endforeach
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
            
            <div class="xl:col-span-2 flex flex-col gap-8">
                
                <div class="bg-white rounded-[2rem] p-8 border border-slate-200 flex flex-col shadow-sm">
                    <h3 class="premium-title text-2xl font-normal text-slate-900 mb-1">Student Meeting Milestones</h3>
                    <p class="text-[11px] font-bold text-slate-400 uppercase tracking-widest mb-8">Completed vs Pending consultations per student</p>
                    <div class="w-full h-[300px]"><canvas id="meetingMilestonesChart"></canvas></div>
                </div>

                <div class="bg-white rounded-[2rem] p-8 border border-slate-200 flex flex-col shadow-sm">
                    <div class="flex justify-between items-end mb-8">
                        <div>
                            <h3 class="premium-title text-2xl font-normal text-slate-900 mb-1">Live Student Progress</h3>
                            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-widest">Track individual FYP completion rates</p>
                        </div>
                        <a href="/admin/users" class="text-[10px] text-slate-500 font-bold uppercase tracking-widest border border-slate-200 px-4 py-2 rounded-lg hover:bg-slate-50 hover:text-slate-800 transition-colors shadow-sm">Manage All</a>
                    </div>

                    <div class="space-y-6 overflow-y-auto pr-4 custom-scrollbar" style="max-height: 400px;">
                        @forelse($allStudents as $student)
                            @php
                                $progress = $student->calculated_progress; 
                                $barColor = $progress >= 70 ? 'bg-emerald-500' : ($progress >= 50 ? 'bg-sky-400' : ($progress >= 40 ? 'bg-amber-400' : 'bg-rose-500'));
                            @endphp
                            <div class="flex items-center gap-6">
                                <div class="w-10 h-10 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-center font-bold text-slate-600 text-xs shrink-0 shadow-sm">
                                    {{ strtoupper(substr($student->name, 0, 2)) }}
                                </div>
                                <div class="flex-grow">
                                    <div class="flex justify-between items-end mb-2">
                                        <span class="text-sm font-semibold text-slate-800">{{ $student->name }}</span>
                                        <span class="system-mono text-xs font-bold {{ $progress < 40 ? 'text-rose-600' : 'text-slate-600' }}">{{ $progress }}%</span>
                                    </div>
                                    <div class="h-1.5 w-full bg-slate-100 rounded-full overflow-hidden">
                                        <div class="h-full {{ $barColor }} rounded-full transition-all duration-1000 ease-out" style="width: {{ $progress }}%;"></div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="py-10 text-center text-sm text-slate-400">No student profiles found within the registry database system.</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="flex flex-col gap-8">
                
                <div class="bg-white rounded-[2rem] p-8 border border-slate-200 flex flex-col items-center shadow-sm">
                    <div class="w-full text-left mb-6">
                        <h3 class="premium-title text-2xl font-normal text-slate-900 mb-1">User Demographics</h3>
                        <p class="text-[11px] font-bold text-slate-400 uppercase tracking-widest">Platform Distribution</p>
                    </div>
                    <div class="relative w-full max-w-[200px] aspect-square mb-8">
                        <canvas id="roleChart"></canvas>
                        <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                            <span class="text-4xl font-extrabold text-slate-900 force-jakarta">{{ $totalUsersCount }}</span>
                        </div>
                    </div>
                    
                    <div class="w-full flex flex-col gap-3">
                        <div class="flex justify-between items-center py-3 border-t border-slate-100">
                            <span class="text-xs font-bold text-slate-500 uppercase tracking-widest">Students</span>
                            <span class="text-xl font-extrabold text-slate-800 force-jakarta">{{ $allStudents->count() }}</span>
                        </div>
                        <div class="flex justify-between items-center py-3 border-t border-slate-100">
                            <span class="text-xs font-bold text-slate-500 uppercase tracking-widest">Lecturers</span>
                            <span class="text-xl font-extrabold text-slate-800 force-jakarta">{{ $totalLecturers }}</span>
                        </div>
                        <div class="flex justify-between items-center py-3 border-t border-slate-100">
                            <span class="text-xs font-bold text-slate-500 uppercase tracking-widest">Admins</span>
                            <span class="text-xl font-extrabold text-slate-800 force-jakarta">{{ $totalAdmins }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
            Chart.defaults.color = '#64748b';

            if(document.getElementById('meetingMilestonesChart')) {
                new Chart(document.getElementById('meetingMilestonesChart').getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: {!! json_encode($chartStudentNames) !!},
                        datasets: [
                            { label: 'Completed', data: {!! json_encode($chartCompletedMeetings) !!}, backgroundColor: '#10b981', borderRadius: 4, barPercentage: 0.5 },
                            { label: 'Pending', data: {!! json_encode($chartPendingMeetings) !!}, backgroundColor: '#f1f5f9', borderRadius: 4, barPercentage: 0.5 }
                        ]
                    },
                    options: {
                        indexAxis: 'y', responsive: true, maintainAspectRatio: false,
                        plugins: { legend: { position: 'top', labels: { usePointStyle: true, boxWidth: 6, font: { weight: 'bold', size: 11 } } } },
                        scales: { x: { stacked: true, border: { display: false }, grid: { color: '#f8fafc' }, ticks: { stepSize: 1, font: {weight: 'bold'} } }, y: { stacked: true, border: { display: false }, grid: { display: false }, ticks: { font: {weight: 'bold'} } } }
                    }
                });
            }

            if(document.getElementById('roleChart')) {
                new Chart(document.getElementById('roleChart').getContext('2d'), {
                    type: 'doughnut',
                    data: {
                        labels: ['Students', 'Lecturers', 'Admins'],
                        datasets: [{ data: [{{ $allStudents->count() }}, {{ $totalLecturers }}, {{ $totalAdmins }}], backgroundColor: ['#4f46e5', '#10b981', '#f59e0b'], borderWidth: 0 }]
                    },
                    options: { responsive: true, maintainAspectRatio: false, cutout: '80%', plugins: { legend: { display: false } } }
                });
            }
        });
    </script>
</x-app-shell>