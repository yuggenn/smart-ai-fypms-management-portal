<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{
    DashboardController, AdminDashboardController, StudentArchiveController,
    StudentMeetingSummaryController, ProfileController, ProposalController,
    SelectSupervisorController, LecturerArchiveController, LecturerSettingsController,
    LecturerProposalController, LecturerAvailabilityController, LecturerAttendanceController,
    LecturerDashboardController, 
    StudentBookingController, NotificationController, AiCheckerController,
    AdminArchiveController, AdminSupervisorController, AdminReportController,
    AdminUserController, AssignmentController, StudentAssignmentController,
    AiChatController, ChatController, TemplateController
};

// 1. Landing Page
Route::get('/', fn() => view('landing'))->name('landing');

// 2. Authentication Routes
require __DIR__ . '/auth.php';

// 3. Protected Routes
Route::middleware(['auth', 'verified'])->group(function () {
    
    // Main Dashboard - Controller handles redirects to onboarding/waiting
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Onboarding & Waiting (Explicitly defined inside auth group)
    Route::get('/onboarding', [ProfileController::class, 'onboarding'])->name('onboarding');
    Route::post('/onboarding', [ProfileController::class, 'saveOnboarding'])->name('onboarding.save');
    Route::get('/waiting-approval', fn() => view('profile.waiting'))->name('waiting.approval');

    // AI Chat & Messaging
    Route::get('/api/chat/history', [AiChatController::class, 'getHistory'])->name('chat.history');
    Route::post('/api/chat/send', [AiChatController::class, 'sendMessage'])->name('chat.send');
    
    // NEW: UOW Spark Ollama Chat Routes
    Route::get('/spark/chat/history', [AiChatController::class, 'getHistory'])->name('spark.history');
    Route::post('/spark/chat/send', [AiChatController::class, 'sendMessage'])->name('spark.send');

    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::get('/chat/unread-count', [ChatController::class, 'getUnreadCount'])->name('chat.unread');
    Route::get('/chat/messages/{user_id}', [ChatController::class, 'fetchMessages'])->name('human.chat.fetch');
    Route::post('/chat/send-message', [ChatController::class, 'sendMessage'])->name('human.chat.send');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/profile/sync-mycamu', [ProfileController::class, 'syncMyCamu'])->name('profile.syncMyCamu');

    // FYP Templates
    Route::get('/templates', [TemplateController::class, 'index'])->name('templates.index');
    Route::get('/templates/{template}/download', [TemplateController::class, 'download'])->name('templates.download');
    Route::post('/templates', [TemplateController::class, 'store'])->name('templates.store');
    Route::delete('/templates/{template}', [TemplateController::class, 'destroy'])->name('templates.destroy');

    // Student Archive & Assignments
    Route::prefix('student')->name('student.')->group(function () {
        Route::get('/archive', [StudentArchiveController::class, 'index'])->name('archive.index');
        Route::get('/archive/{item}', [StudentArchiveController::class, 'show'])->name('archive.show');
        Route::get('/archive/{item}/view', [StudentArchiveController::class, 'viewPdf'])->name('archive.view');
        Route::get('/archive/{item}/download', [StudentArchiveController::class, 'download'])->name('archive.download');
        Route::get('/meeting-summaries', [StudentMeetingSummaryController::class, 'index'])->name('meeting.index');
        Route::get('/meeting-summaries/{consultation}', [StudentMeetingSummaryController::class, 'show'])->name('meeting.show');
        Route::get('/meeting-summaries/{consultation}/create', [StudentMeetingSummaryController::class, 'create'])->name('meeting.create');
        Route::post('/meeting-summaries/{consultation}', [StudentMeetingSummaryController::class, 'store'])->name('meeting.store');
        Route::post('/meeting-summaries/{consultation}/resend', [StudentMeetingSummaryController::class, 'resend'])->name('meeting.resend');
        Route::get('/assignments', [StudentAssignmentController::class, 'index'])->name('assignments.index');
        Route::post('/assignments/{assignment}', [StudentAssignmentController::class, 'store'])->name('assignments.store');
        Route::delete('/assignments/{assignment}/unsubmit', [StudentAssignmentController::class, 'unsubmit'])->name('assignments.unsubmit');
    });

    // Student Modules
    Route::get('/select-supervisor', [SelectSupervisorController::class, 'index'])->name('supervisor.select');
    Route::post('/select-supervisor/{lecturer}', [SelectSupervisorController::class, 'store'])->name('supervisor.select.store');
    Route::get('/booking', [StudentBookingController::class, 'index'])->name('student.booking.index');
    Route::post('/booking/{slot}', [StudentBookingController::class, 'book'])->name('student.booking.book');
    Route::patch('/booking/cancel/{consultation}', [StudentBookingController::class, 'cancel'])->name('student.booking.cancel');
    Route::get('/ai-checker', [AiCheckerController::class, 'index'])->name('student.ai.index');
    Route::post('/ai-checker/analyze', [AiCheckerController::class, 'analyzeText'])->name('student.ai.analyze');
    Route::post('/ai-checker/analyze-file', [AiCheckerController::class, 'analyzeFile'])->name('student.ai.analyzeFile');

    // Proposals
    Route::get('/proposal', [ProposalController::class, 'index'])->name('proposal.index');
    Route::get('/proposal/create', [ProposalController::class, 'create'])->name('proposal.create');
    Route::post('/proposal', [ProposalController::class, 'store'])->name('proposal.store');
    Route::get('/proposal/{proposal}', [ProposalController::class, 'show'])->name('proposal.show');
    Route::get('/proposal/{proposal}/edit', [ProposalController::class, 'edit'])->name('proposal.edit');
    Route::put('/proposal/{proposal}', [ProposalController::class, 'update'])->name('proposal.update');
    Route::delete('/proposal/{proposal}', [ProposalController::class, 'destroy'])->name('proposal.destroy');
    Route::get('/proposal/{proposal}/file', [ProposalController::class, 'file'])->name('proposal.file');

    // Lecturer Modules
    Route::get('/lecturer/dashboard', [LecturerDashboardController::class, 'index'])->name('lecturer.dashboard');
    
    Route::get('/lecturer/settings', [LecturerSettingsController::class, 'edit'])->name('lecturer.settings.edit');
    Route::patch('/lecturer/settings', [LecturerSettingsController::class, 'update'])->name('lecturer.settings.update');
    Route::get('/lecturer/proposals', [LecturerProposalController::class, 'index'])->name('lecturer.proposals.index');
    Route::post('/lecturer/proposals/{proposal}/review', [LecturerProposalController::class, 'review'])->name('lecturer.proposals.review');
    
    Route::prefix('lecturer')->name('lecturer.')->group(function () {
        Route::get('/archive', [LecturerArchiveController::class, 'index'])->name('archive.index');
        Route::get('/archive/create', [LecturerArchiveController::class, 'create'])->name('archive.create');
        Route::post('/archive', [LecturerArchiveController::class, 'store'])->name('archive.store');
        Route::get('/archive/{item}/edit', [LecturerArchiveController::class, 'edit'])->name('archive.edit');
        Route::put('/archive/{item}', [LecturerArchiveController::class, 'update'])->name('archive.update');
        Route::delete('/archive/{item}', [LecturerArchiveController::class, 'destroy'])->name('archive.destroy');
        Route::get('/archive/{item}/document', [LecturerArchiveController::class, 'viewDocument'])->name('archive.document');
        Route::get('/archive/{item}/attachment', [LecturerArchiveController::class, 'downloadAttachment'])->name('archive.attachment');
    });

    Route::get('/lecturer/availability', [LecturerAvailabilityController::class, 'index'])->name('lecturer.availability.index');
    Route::post('/lecturer/availability', [LecturerAvailabilityController::class, 'store'])->name('lecturer.availability.store');
    Route::patch('/lecturer/availability/{slot}/toggle', [LecturerAvailabilityController::class, 'toggle'])->name('lecturer.availability.toggle');
    Route::delete('/lecturer/availability/{slot}', [LecturerAvailabilityController::class, 'destroy'])->name('lecturer.availability.destroy');
    Route::get('/lecturer/attendance', [LecturerAttendanceController::class, 'index'])->name('lecturer.attendance.index');
    Route::patch('/lecturer/attendance/{consultation}', [LecturerAttendanceController::class, 'mark'])->name('lecturer.attendance.mark');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.readAll');

    // Admin Routes
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::post('/users/{user}/approve', [AdminUserController::class, 'approve'])->name('users.approve');
        Route::post('/users/{user}/promote', [AdminUserController::class, 'promote'])->name('users.promote');
        
        // ARCHIVE ROUTES FIXED HERE
        Route::get('/archive', [AdminArchiveController::class, 'index'])->name('archive.index');
        Route::get('/archive/create', [AdminArchiveController::class, 'create'])->name('archive.create');
        Route::post('/archive', [AdminArchiveController::class, 'store'])->name('archive.store'); // <-- FIXED LINE
        Route::get('/archive/{item}', [AdminArchiveController::class, 'show'])->name('archive.show');
        Route::get('/archive/{item}/edit', [AdminArchiveController::class, 'edit'])->name('archive.edit');
        Route::put('/archive/{item}', [AdminArchiveController::class, 'update'])->name('archive.update');
        Route::delete('/archive/{item}', [AdminArchiveController::class, 'destroy'])->name('archive.destroy');
        Route::get('/archive/{item}/download', [AdminArchiveController::class, 'download'])->name('archive.download');
        
        Route::get('/assign-supervisor', [AdminSupervisorController::class, 'index'])->name('assign.index');
        Route::post('/assign-supervisor/{student}', [AdminSupervisorController::class, 'assign'])->name('assign.store');
        Route::post('/unassign-supervisor/{student}', [AdminSupervisorController::class, 'unassign'])->name('assign.unassign');
        Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export/excel', [AdminReportController::class, 'exportExcel'])->name('reports.export.excel');
        Route::get('/reports/export/pdf', [AdminReportController::class, 'exportPdf'])->name('reports.export.pdf');
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [AdminUserController::class, 'create'])->name('users.create');
        Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [AdminUserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');
        
        // Assignment Routes
        Route::get('/assignments', [AssignmentController::class, 'index'])->name('assignments.index');
        Route::get('/assignments/create', [AssignmentController::class, 'create'])->name('assignments.create');
        Route::post('/assignments', [AssignmentController::class, 'store'])->name('assignments.store');
        Route::get('/assignments/{assignment}', [AssignmentController::class, 'show'])->name('assignments.show');
        Route::delete('/assignments/{assignment}', [AssignmentController::class, 'destroy'])->name('assignments.destroy');
        
        // Secure PDF View & Download routes for Admin
        Route::get('/submissions/{submission}/view', [AssignmentController::class, 'viewPdf'])->name('submissions.view');
        Route::get('/submissions/{submission}/download', [AssignmentController::class, 'downloadPdf'])->name('submissions.download');
    });
});