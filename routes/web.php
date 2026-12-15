<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordChangeController;
use App\Http\Controllers\Admin\ServiceRequestController as AdminServiceRequestController;
use App\Http\Controllers\Admin\ScheduleController as AdminScheduleController;
use App\Http\Controllers\Admin\AcademicOperationsController as AdminAcademicOperationsController;
use App\Http\Controllers\Admin\ExamController as AdminExamController;
use App\Http\Controllers\Admin\SupervisionReviewController as AdminSupervisionReviewController;
use App\Http\Controllers\Admin\AnnouncementController as AdminAnnouncementController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Lecturer\SupervisionController as LecturerSupervisionController;
use App\Http\Controllers\Lecturer\QueueSessionController as LecturerQueueSessionController;
use App\Http\Controllers\SuperAdmin\AcademicPeriodController;
use App\Http\Controllers\SuperAdmin\MasterDataController;
use App\Http\Controllers\SuperAdmin\UserManagementController;
use App\Http\Controllers\Student\ServiceRequestController as StudentServiceRequestController;
use App\Http\Controllers\Student\SupervisionController as StudentSupervisionController;
use App\Http\Controllers\Student\ExamController as StudentExamController;
use App\Http\Controllers\Student\AnnouncementController as StudentAnnouncementController;
use App\Http\Controllers\Student\QueueRequestController as StudentQueueRequestController;
use App\Http\Controllers\PublicSiteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicSiteController::class, 'home'])->name('home');
Route::get('/informasi/{slug}', [PublicSiteController::class, 'page'])->name('public.pages.show');

Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');

Route::middleware('auth')->group(function (): void {
    Route::get('/password/change', [PasswordChangeController::class, 'edit'])
        ->name('password.change');
    Route::put('/password/change', [PasswordChangeController::class, 'update'])
        ->name('password.change.update');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});

Route::middleware(['auth', 'password.changed'])->group(function (): void {
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])
        ->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])
        ->whereNumber('notification')
        ->name('notifications.read');

    Route::middleware('role:super_admin')->prefix('admin')->name('admin.')->group(function (): void {
        Route::resource('users', UserManagementController::class)->except(['destroy']);
        Route::patch('users/{user}/status', [UserManagementController::class, 'updateStatus'])
            ->name('users.status');
        Route::patch('users/{user}/password', [UserManagementController::class, 'resetPassword'])
            ->name('users.password');
        Route::get('academic-periods', [AcademicPeriodController::class, 'index'])->name('academic-periods.index');
        Route::get('academic-periods/create', [AcademicPeriodController::class, 'create'])->name('academic-periods.create');
        Route::post('academic-periods', [AcademicPeriodController::class, 'store'])->name('academic-periods.store');
        Route::get('academic-periods/{academicPeriod}/edit', [AcademicPeriodController::class, 'edit'])->name('academic-periods.edit');
        Route::put('academic-periods/{academicPeriod}', [AcademicPeriodController::class, 'update'])->name('academic-periods.update');
        Route::patch('academic-periods/{academicPeriod}/activate', [AcademicPeriodController::class, 'activate'])->name('academic-periods.activate');
        Route::get('master-data', [MasterDataController::class, 'catalogs'])->name('master-data.catalogs');
        Route::get('master-data/{catalog}', [MasterDataController::class, 'index'])->name('master-data.index');
        Route::get('master-data/{catalog}/create', [MasterDataController::class, 'create'])->name('master-data.create');
        Route::post('master-data/{catalog}', [MasterDataController::class, 'store'])->name('master-data.store');
        Route::get('master-data/{catalog}/{record}/edit', [MasterDataController::class, 'edit'])->name('master-data.edit');
        Route::put('master-data/{catalog}/{record}', [MasterDataController::class, 'update'])->name('master-data.update');
        Route::delete('master-data/{catalog}/{record}', [MasterDataController::class, 'destroy'])->name('master-data.destroy');
    });
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function (): void {
        Route::get('announcements', [AdminAnnouncementController::class, 'index'])->name('announcements.index');
        Route::post('announcements', [AdminAnnouncementController::class, 'store'])->name('announcements.store');
        Route::post('announcements/{announcement}/targets', [AdminAnnouncementController::class, 'addTarget'])->name('announcements.targets.store');
        Route::patch('announcements/{announcement}/status', [AdminAnnouncementController::class, 'updateStatus'])->name('announcements.status');
        Route::get('supervision-reviews', [AdminSupervisionReviewController::class, 'index'])
            ->name('supervision-reviews.index');
        Route::put('supervision-reviews/{validation}', [AdminSupervisionReviewController::class, 'update'])
            ->name('supervision-reviews.update');
        Route::get('exams', [AdminExamController::class, 'index'])->name('exams.index');
        Route::post('exams/registrations', [AdminExamController::class, 'storeRegistration'])->name('exams.registrations.store');
        Route::patch('exams/registrations/{registration}/documents', [AdminExamController::class, 'updateDocuments'])
            ->name('exams.documents.update');
        Route::post('exams/registrations/{registration}/schedules', [AdminExamController::class, 'storeSchedule'])
            ->name('exams.schedules.store');
        Route::patch('exams/schedules/{schedule}/cancel', [AdminExamController::class, 'cancelSchedule'])
            ->name('exams.schedules.cancel');
        Route::get('academic-operations', [AdminAcademicOperationsController::class, 'index'])
            ->name('academic-operations.index');
        Route::post('academic-operations/course-offerings', [AdminAcademicOperationsController::class, 'storeOffering'])
            ->name('academic-operations.course-offerings.store');
        Route::post('academic-operations/course-instructors', [AdminAcademicOperationsController::class, 'storeInstructor'])
            ->name('academic-operations.course-instructors.store');
        Route::post('academic-operations/class-committees', [AdminAcademicOperationsController::class, 'storeCommittee'])
            ->name('academic-operations.class-committees.store');
        Route::post('academic-operations/practical-offerings', [AdminAcademicOperationsController::class, 'storePracticalOffering'])
            ->name('academic-operations.practical-offerings.store');
        Route::post('academic-operations/practical-groups', [AdminAcademicOperationsController::class, 'storeGroupAssignment'])
            ->name('academic-operations.practical-groups.store');
        Route::post('academic-operations/practical-assistants', [AdminAcademicOperationsController::class, 'storeAssistant'])
            ->name('academic-operations.practical-assistants.store');
        Route::get('schedules', [AdminScheduleController::class, 'index'])->name('schedules.index');
        Route::get('schedules/create/{type}', [AdminScheduleController::class, 'create'])
            ->whereIn('type', ['class', 'practical'])
            ->name('schedules.create');
        Route::post('schedules/{type}', [AdminScheduleController::class, 'store'])
            ->whereIn('type', ['class', 'practical'])
            ->name('schedules.store');
        Route::patch('schedules/{type}/{occurrence}/cancel', [AdminScheduleController::class, 'cancel'])
            ->whereIn('type', ['class', 'practical'])
            ->name('schedules.cancel');
        Route::put('schedules/{type}/{occurrence}/reservation', [AdminScheduleController::class, 'saveReservation'])
            ->whereIn('type', ['class', 'practical'])
            ->name('schedules.reservation');
        Route::get('service-requests', [AdminServiceRequestController::class, 'index'])->name('service-requests.index');
        Route::get('service-requests/{serviceRequest}', [AdminServiceRequestController::class, 'show'])->name('service-requests.show');
        Route::patch('service-requests/{serviceRequest}', [AdminServiceRequestController::class, 'update'])->name('service-requests.update');
    });
    Route::middleware('role:lecturer')->prefix('lecturer')->name('lecturer.')->group(function (): void {
        Route::get('queues', [LecturerQueueSessionController::class, 'index'])->name('queues.index');
        Route::post('queues', [LecturerQueueSessionController::class, 'store'])->name('queues.store');
        Route::patch('queues/{queueSession}/close', [LecturerQueueSessionController::class, 'close'])->name('queues.close');
        Route::get('supervision', [LecturerSupervisionController::class, 'index'])->name('supervision.index');
        Route::post('supervision/{supervisionRecord}/validations', [LecturerSupervisionController::class, 'storeValidation'])
            ->name('supervision.validations.store');
    });
    Route::middleware('role:student')->prefix('student')->name('student.')->group(function (): void {
        Route::get('queues', [StudentQueueRequestController::class, 'index'])->name('queues.index');
        Route::post('queues', [StudentQueueRequestController::class, 'store'])->name('queues.store');
        Route::get('announcements', [StudentAnnouncementController::class, 'index'])->name('announcements.index');
        Route::post('announcements/{announcement}/read', [StudentAnnouncementController::class, 'markRead'])->name('announcements.read');
        Route::get('exams', [StudentExamController::class, 'index'])->name('exams.index');
        Route::post('exams/registrations', [StudentExamController::class, 'store'])->name('exams.registrations.store');
        Route::get('service-requests', [StudentServiceRequestController::class, 'index'])->name('service-requests.index');
        Route::get('service-requests/create', [StudentServiceRequestController::class, 'create'])->name('service-requests.create');
        Route::post('service-requests', [StudentServiceRequestController::class, 'store'])->name('service-requests.store');
        Route::get('service-requests/{serviceRequest}', [StudentServiceRequestController::class, 'show'])->name('service-requests.show');
        Route::get('supervision', [StudentSupervisionController::class, 'index'])->name('supervision.index');
        Route::post('supervision/validations/{validation}/response', [StudentSupervisionController::class, 'respond'])
            ->name('supervision.respond');
    });

    Route::get('/dashboard/super-admin', [DashboardController::class, 'superAdmin'])
        ->middleware('role:super_admin')
        ->name('dashboard.super_admin');

    Route::get('/dashboard/admin', [DashboardController::class, 'admin'])
        ->middleware('role:admin')
        ->name('dashboard.admin');

    Route::get('/dashboard/lecturer', [DashboardController::class, 'lecturer'])
        ->middleware('role:lecturer')
        ->name('dashboard.lecturer');

    Route::get('/dashboard/student', [DashboardController::class, 'student'])
        ->middleware('role:student')
        ->name('dashboard.student');
});
