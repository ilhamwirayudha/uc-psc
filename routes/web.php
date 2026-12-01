<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\CounselorController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\GoogleCalendarController;
use App\Http\Controllers\OperationalCalendarController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PsychotestBookingController;
use App\Http\Controllers\PublicClientFormController;
use App\Http\Controllers\ClientFormManagementController;
use App\Http\Controllers\FormNotificationController;
use App\Http\Controllers\StaffManagementController;

// Public Client Form Registration Routes (Isolated to FORM_DOMAIN when configured; Protected by Honeypot, Headers & Rate Limit)
Route::name('public.client-form.')
    ->middleware([
        \App\Http\Middleware\EnforceDomainBoundary::class . ':form',
        \App\Http\Middleware\ProtectPublicForm::class,
    ])
    ->group(function () {
        Route::get('/daftar', function () {
            return redirect()->route('public.client-form.anak');
        })->name('index');

        Route::get('/formulir-riwayat-hidup-konseling-anak', [PublicClientFormController::class, 'showAnak'])->name('anak');
        Route::get('/formulir-riwayat-hidup-konseling-dewasa', [PublicClientFormController::class, 'showDewasa'])->name('dewasa');
        Route::get('/formulir-riwayat-hidup-konseling-pra-nikah', [PublicClientFormController::class, 'showPraNikah'])->name('pra-nikah');
        Route::get('/formulir-riwayat-hidup-konseling-pernikahan', [PublicClientFormController::class, 'showPernikahan'])->name('pernikahan');
        Route::get('/biography-form-english', [PublicClientFormController::class, 'showBiographyEn'])->name('biography-en');
        Route::get('/formulir-riwayat-hidup-non-industri', [PublicClientFormController::class, 'showNonIndustri'])->name('non-industri');
        Route::get('/formulir-riwayat-hidup-industri', [PublicClientFormController::class, 'showIndustri'])->name('industri');
        Route::post('/pendaftaran-berhasil/selesai', [PublicClientFormController::class, 'clearCompleted'])->name('clear-completed');
        Route::get('/pendaftaran-berhasil/{ticket?}', [PublicClientFormController::class, 'success'])->name('success');

        Route::middleware('throttle:public-forms')->group(function () {
            Route::post('/formulir-riwayat-hidup-konseling-anak', [PublicClientFormController::class, 'storeAnak'])->name('anak.store');
            Route::post('/formulir-riwayat-hidup-konseling-dewasa', [PublicClientFormController::class, 'storeDewasa'])->name('dewasa.store');
            Route::post('/formulir-riwayat-hidup-konseling-pra-nikah', [PublicClientFormController::class, 'storePraNikah'])->name('pra-nikah.store');
            Route::post('/formulir-riwayat-hidup-konseling-pernikahan', [PublicClientFormController::class, 'storePernikahan'])->name('pernikahan.store');
            Route::post('/biography-form-english', [PublicClientFormController::class, 'storeBiographyEn'])->name('biography-en.store');
            Route::post('/formulir-riwayat-hidup-non-industri', [PublicClientFormController::class, 'storeNonIndustri'])->name('non-industri.store');
            Route::post('/formulir-riwayat-hidup-industri', [PublicClientFormController::class, 'storeIndustri'])->name('industri.store');
        });
    });

// Internal Operational Portal Routes (Isolated to APP_DOMAIN when configured; hidden 404 on FORM_DOMAIN)
Route::middleware(\App\Http\Middleware\EnforceDomainBoundary::class . ':app')->group(function () {
    // Guest → login
    Route::get('/', function () {
        return auth()->check() ? redirect('/dashboard') : redirect('/login');
    });

    // Auth Routes
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    });

    // Authenticated Routes
    Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Profile (Profil Saya) & Google Calendar OAuth Per-User
    Route::get('/profil-saya', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil-saya', [ProfileController::class, 'updateProfile'])->name('profile.update');
    Route::post('/profil-saya/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar.update');
    Route::delete('/profil-saya/avatar', [ProfileController::class, 'deleteAvatar'])->name('profile.avatar.delete');
    Route::delete('/profil-saya/hero-banner', [ProfileController::class, 'deleteHeroBanner'])->name('profile.hero-banner.delete');
    Route::put('/profil-saya/email', [ProfileController::class, 'updateEmail'])->name('profile.email.update');
    Route::put('/profil-saya/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
    Route::put('/profil-saya/notifikasi', [ProfileController::class, 'updateNotificationPreferences'])->name('profile.notifications.update');

    Route::get('/profil-saya/google-calendar/connect', [GoogleCalendarController::class, 'redirect'])->name('gcal.connect');
    Route::get('/profil-saya/google-calendar/callback', [GoogleCalendarController::class, 'callback'])->name('gcal.callback');
    Route::post('/profil-saya/google-calendar/disconnect', [GoogleCalendarController::class, 'disconnect'])->name('gcal.disconnect');

    // Daftar Klien
    Route::post('daftar-klien/{client}/catatan', [ClientController::class, 'storeNote'])->name('clients.notes.store');
    Route::put('daftar-klien/{client}/catatan/{noteId}', [ClientController::class, 'updateNote'])->name('clients.notes.update');
    Route::delete('daftar-klien/{client}/catatan/{noteId}', [ClientController::class, 'destroyNote'])->name('clients.notes.destroy');
    Route::resource('daftar-klien', ClientController::class)
        ->names('clients')
        ->parameters(['daftar-klien' => 'client']);

    // Daftar Perusahaan (Master Data Perusahaan B2B / Industri)
    Route::resource('daftar-perusahaan', CompanyController::class)
        ->only(['index', 'store', 'show', 'update', 'destroy'])
        ->names('companies')
        ->parameters(['daftar-perusahaan' => 'company']);

    // Psikolog (daftar direktori & halaman detail dapat diakses staf/psikolog; mutasi hanya Admin)
    Route::get('psikolog', [CounselorController::class, 'index'])->name('counselors.index');
    Route::get('psikolog/{counselor}', [CounselorController::class, 'show'])->whereNumber('counselor')->name('counselors.show');

    // Formulir Klien
    Route::get('api/latest-form-signature', [ClientFormManagementController::class, 'latestSignature'])->name('client-forms.latest-signature');
    Route::get('formulir-klien', [ClientFormManagementController::class, 'index'])->name('client-forms.index');
    Route::get('formulir-klien/hasil', [ClientFormManagementController::class, 'results'])->name('client-forms.results');
    Route::get('formulir-klien/hasil/export-csv', [ClientFormManagementController::class, 'exportResultsCsv'])->name('client-forms.results.export-csv');
    Route::get('formulir-klien/{clientForm}', [ClientFormManagementController::class, 'show'])->name('client-forms.show');
    Route::put('formulir-klien/{clientForm}', [ClientFormManagementController::class, 'update'])->name('client-forms.update');
    Route::get('formulir-klien/{clientForm}/pdf', [ClientFormManagementController::class, 'downloadPdf'])->name('client-forms.pdf');
    Route::post('formulir-klien/{clientForm}/jadwalkan', [BookingController::class, 'scheduleFromForm'])->name('bookings.schedule-form');

    // Log Formulir Masuk & Notifikasi Real-Time (Admin & Staff)
    Route::get('log-formulir-masuk', [FormNotificationController::class, 'index'])->name('incoming-forms.index');
    Route::patch('log-formulir-masuk/{clientForm}/status', [FormNotificationController::class, 'updateStatus'])->name('incoming-forms.update-status');
    Route::post('log-formulir-masuk/{clientForm}/kirim-ulang-email', [FormNotificationController::class, 'resendEmail'])->name('incoming-forms.resend-email');
    Route::get('api/notifikasi-formulir', [FormNotificationController::class, 'poll'])->name('notifications.poll');
    Route::post('api/notifikasi-formulir/baca-semua', [FormNotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('api/notifikasi-formulir/{notification}/baca', [FormNotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('api/notifikasi-aktivitas/{activityLog}/baca', [FormNotificationController::class, 'markActivityRead'])->name('notifications.activity-read');

    // Layanan Konseling & Layanan Psikotes
    Route::get('api/booking-modal-data', [BookingController::class, 'modalData'])->name('bookings.modal-data');
    Route::get('api/booking-detail/{booking}', [BookingController::class, 'detailJson'])->name('bookings.detail-json');
    Route::get('layanan-konseling', [BookingController::class, 'counseling'])->name('bookings.counseling');
    Route::get('layanan-psikotes', [BookingController::class, 'psychotest'])->name('bookings.psychotest');

    // Workflow Psikotes Multi-Kandidat & Checklist
    Route::get('layanan-psikotes/buat', [PsychotestBookingController::class, 'create'])->name('psychotest-bookings.create');
    Route::post('layanan-psikotes/buat', [PsychotestBookingController::class, 'store'])->name('psychotest-bookings.store');
    Route::get('layanan-psikotes/rekap-bulanan', [PsychotestBookingController::class, 'monthlyRecap'])->name('psychotest-bookings.monthly-recap');
    Route::get('layanan-psikotes/rekap-bulanan/export', [PsychotestBookingController::class, 'exportMonthlyRecap'])->name('psychotest-bookings.monthly-recap.export');
    Route::get('layanan-psikotes/{booking}', [PsychotestBookingController::class, 'show'])->name('psychotest-bookings.show');
    Route::put('layanan-psikotes/{booking}/meta', [PsychotestBookingController::class, 'updateMeta'])->name('psychotest-bookings.update-meta');
    Route::post('layanan-psikotes/{booking}/kirim-batch', [PsychotestBookingController::class, 'deliverBatch'])->name('psychotest-bookings.deliver-batch');
    Route::post('layanan-psikotes/{booking}/kandidat/{candidate}/kehadiran', [PsychotestBookingController::class, 'updateAttendance'])->name('psychotest-bookings.candidate.attendance');
    Route::post('layanan-psikotes/{booking}/kandidat/{candidate}/tautkan-formulir', [PsychotestBookingController::class, 'linkCandidateForm'])->name('psychotest-bookings.candidate.link-form');
    Route::post('layanan-psikotes/{booking}/kandidat/{candidate}/langkah', [PsychotestBookingController::class, 'toggleCandidateStep'])->name('psychotest-bookings.candidate.step');
    Route::post('layanan-psikotes/{booking}/kandidat/{candidate}/softcopy-kirim', [PsychotestBookingController::class, 'toggleSoftcopySent'])->name('psychotest-bookings.candidate.softcopy-sent');
    Route::post('layanan-psikotes/{booking}/kandidat/{candidate}/kilat-kirim', [PsychotestBookingController::class, 'toggleKilatSent'])->name('psychotest-bookings.candidate.kilat-sent');
    Route::post('layanan-psikotes/{booking}/petugas/{assignee}/selesai', [PsychotestBookingController::class, 'toggleAssigneeBatch'])->name('psychotest-bookings.assignee.toggle');

    Route::post('layanan/{booking}/tindak-lanjut', [BookingController::class, 'createFollowUp'])->name('bookings.follow-up');
    Route::post('layanan/{booking}/realisasi', [BookingController::class, 'storeRealisasi'])->name('bookings.realisasi');
    Route::post('layanan/{booking}/aksi-cepat', [BookingController::class, 'quickAction'])->name('bookings.quick-action');
    Route::post('layanan/{booking}/sync-gcal', [GoogleCalendarController::class, 'syncBooking'])->name('bookings.sync-gcal');
    Route::resource('layanan', BookingController::class)
        ->names('bookings')
        ->parameters(['layanan' => 'booking']);

    // Kalender
    Route::get('kalender', [OperationalCalendarController::class, 'index'])->name('calendar.index');

    // Admin-only routes
    Route::middleware(\App\Http\Middleware\EnsureAdmin::class)->group(function () {
        // Kelola Hari Libur & Cuti Bersama UC (otomatis memundurkan SLA hari kerja Psikotes)
        Route::post('kalender/hari-libur', [OperationalCalendarController::class, 'storeHoliday'])->name('calendar.holidays.store');
        Route::delete('kalender/hari-libur/{holiday}', [OperationalCalendarController::class, 'destroyHoliday'])->name('calendar.holidays.destroy');

        Route::resource('psikolog', CounselorController::class)
            ->only(['create', 'store', 'edit', 'update', 'destroy'])
            ->names('counselors')
            ->parameters(['psikolog' => 'counselor']);

        Route::resource('kelola-staff', StaffManagementController::class)
            ->except(['edit', 'update'])
            ->names('staff-management')
            ->parameters(['kelola-staff' => 'staff']);

        // Kelola Penugasan (Workload & Task Tracker)
        Route::get('kelola-penugasan', [AssignmentController::class, 'index'])->name('assignments.index');
        Route::post('kelola-penugasan/reassign', [AssignmentController::class, 'reassignTask'])->name('assignments.reassign-task');

        // Log Aktivitas Global Sistem (Audit Trail & Export)
        Route::get('log-aktivitas', [ActivityLogController::class, 'index'])->name('activity-logs.index');
        Route::get('log-aktivitas/export-csv', [ActivityLogController::class, 'exportCsv'])->name('activity-logs.export-csv');
        Route::get('log-aktivitas/export-pdf', [ActivityLogController::class, 'exportPdf'])->name('activity-logs.export-pdf');
    });
    });
});
