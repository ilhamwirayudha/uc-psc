<?php

namespace App\Http\Controllers;

use App\Models\ClientForm;
use App\Models\FormNotification;
use App\Models\User;
use App\Models\UserActivityLog;
use App\Services\ActivityLogger;
use App\Services\ActivityNotificationService;
use App\Services\IncomingFormNotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class FormNotificationController extends Controller
{
    public function __construct(
        private readonly IncomingFormNotificationService $notificationService
    ) {
    }

    private function authorizeAdminOrStaff(): User
    {
        $user = auth()->user();
        if (!$user || (!$user->isAdmin() && !$user->isStaff())) {
            abort(403, 'Akses Log Formulir Masuk dan Notifikasi hanya tersedia untuk Admin dan Staff.');
        }

        return $user;
    }

    /**
     * Halaman terpusat Log Formulir Masuk lintas seluruh 7 jenis formulir publik.
     */
    public function index(Request $request)
    {
        $user = $this->authorizeAdminOrStaff();

        $allowedSorts = ['created_at', 'ticket_number', 'client_name', 'form_type', 'followup_status'];
        $sort = in_array($request->query('sort'), $allowedSorts, true) ? $request->query('sort') : null;
        $dir = in_array($request->query('dir'), ['asc', 'desc'], true) ? $request->query('dir') : null;

        $query = ClientForm::with(['client', 'booking', 'followedUpBy', 'formNotifications.user']);

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where(function ($q) use ($search) {
                $q->where('client_name', 'like', "%{$search}%")
                    ->orWhere('client_phone', 'like', "%{$search}%")
                    ->orWhere('ticket_number', 'like', "%{$search}%")
                    ->orWhere('company_name', 'like', "%{$search}%")
                    ->orWhereHas('client', fn ($cq) => $cq->where('company_name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('form_type')) {
            $query->where('form_type', (string) $request->query('form_type'));
        }

        if ($request->filled('followup_status') && array_key_exists((string) $request->query('followup_status'), ClientForm::FOLLOWUP_STATUSES)) {
            $query->where('followup_status', (string) $request->query('followup_status'));
        }

        if ($sort && $dir) {
            $query->orderBy($sort, $dir)->orderByDesc('id');
        } else {
            $query->orderByDesc('created_at')->orderByDesc('id');
        }

        $forms = $query->paginate(20)->withQueryString();

        $statsRaw = ClientForm::selectRaw('followup_status, count(*) as total')
            ->groupBy('followup_status')
            ->pluck('total', 'followup_status')
            ->toArray();

        $stats = [
            'total' => array_sum($statsRaw),
            'baru' => (int) ($statsRaw[ClientForm::FOLLOWUP_BARU] ?? 0),
            'sudah_dibaca' => (int) ($statsRaw[ClientForm::FOLLOWUP_SUDAH_DIBACA] ?? 0),
            'konfirmasi_jadwal' => (int) ($statsRaw[ClientForm::FOLLOWUP_KONFIRMASI_JADWAL] ?? 0),
            'sudah_dibooking' => (int) ($statsRaw[ClientForm::FOLLOWUP_SUDAH_DIBOOKING] ?? 0),
        ];

        $formTypeOptions = [
            'anak' => 'Konseling Anak',
            'dewasa' => 'Konseling Dewasa',
            'pra_nikah' => 'Konseling Pra-Nikah',
            'pernikahan' => 'Konseling Pernikahan',
            'biography_en' => 'Biography Form (English)',
            'non_industri' => 'Layanan Non-Industri',
            'industri' => 'Layanan Industri',
        ];

        $followupStatuses = ClientForm::FOLLOWUP_STATUSES;
        $unreadNotificationCount = $user->unreadFormNotificationsCount();

        $modalPayloads = [];
        foreach ($forms as $form) {
            $notifs = $form->formNotifications;
            $myNotif = $notifs->firstWhere('user_id', $user->id);

            $sentCount = $notifs->where('email_status', FormNotification::EMAIL_SENT)->count();
            $failedCount = $notifs->where('email_status', FormNotification::EMAIL_FAILED)->count();
            $pendingCount = $notifs->where('email_status', FormNotification::EMAIL_PENDING)->count();
            $skippedCount = $notifs->where('email_status', FormNotification::EMAIL_SKIPPED)->count();
            $totalNotifs = $notifs->count();

            if ($totalNotifs === 0) {
                $emailSummary = 'Belum Dikirim';
            } elseif ($failedCount > 0) {
                $emailSummary = "Gagal ({$failedCount}/{$totalNotifs})";
            } elseif ($sentCount > 0) {
                $emailSummary = "Terkirim ({$sentCount}/{$totalNotifs})";
            } elseif ($skippedCount === $totalNotifs) {
                $emailSummary = 'Dinonaktifkan';
            } else {
                $emailSummary = 'Menunggu';
            }

            $bookingUrl = null;
            $bookingLabel = null;
            if ($form->booking) {
                if ($form->booking->kategori === 'psikotes') {
                    $bookingUrl = route('psychotest-bookings.show', $form->booking_id);
                    $bookingLabel = 'Buka Detail Psikotes';
                } elseif ($form->booking->kategori === 'pending') {
                    $bookingUrl = route('bookings.show', $form->booking_id);
                    $bookingLabel = 'Klasifikasi Biography EN';
                } else {
                    $bookingUrl = route('bookings.show', $form->booking_id);
                    $bookingLabel = 'Buka Detail Konseling';
                }
            } elseif ($user->isAdmin()) {
                if (in_array($form->form_type, ['industri', 'non_industri'], true)) {
                    $bookingUrl = route('psychotest-bookings.create');
                    $bookingLabel = 'Proses ke Booking Psikotes';
                } elseif ($form->form_type === 'biography_en') {
                    $bookingUrl = $form->client_id
                        ? route('clients.show', $form->client_id)
                        : route('psychotest-bookings.create');
                    $bookingLabel = 'Klasifikasi & Buat Booking';
                } else {
                    $bookingUrl = $form->client_id
                        ? route('clients.show', ['client' => $form->client_id, 'tab' => 'konseling'])
                        : route('bookings.counseling');
                    $bookingLabel = 'Buat Booking Konseling';
                }
            }

            $modalPayloads[$form->id] = [
                'id' => $form->id,
                'ticket_number' => $form->ticket_number,
                'form_type' => $form->form_type,
                'form_type_label' => $form->form_type_label,
                'client_name' => $form->client_name ?: ($form->client?->name ?? '-'),
                'client_phone' => $form->client_phone ?: ($form->client?->phone ?? '-'),
                'client_email' => trim((string) ($form->answers['email'] ?? $form->client?->email ?? '-')) ?: '-',
                'company_name' => $form->company_name ?: ($form->client?->company_name ?: '-'),
                'service_preference' => ucfirst((string) ($form->service_preference ?: 'Offline')),
                'submitted_at_full' => $form->created_at ? $form->created_at->locale('id')->isoFormat('D MMMM Y, HH:mm') : '-',
                'followup_status' => $form->followup_status ?: ClientForm::FOLLOWUP_BARU,
                'followup_status_label' => $form->followup_status_label,
                'followed_up_by_name' => $form->followedUpBy?->name ?? '-',
                'followed_up_at_full' => $form->followed_up_at ? $form->followed_up_at->locale('id')->isoFormat('D MMMM Y, HH:mm') : '-',
                'admin_notes' => (string) ($form->admin_notes ?? ''),
                'email_summary' => $emailSummary,
                'has_failed_email' => $failedCount > 0 || $pendingCount > 0 || $totalNotifs === 0,
                'email_logs' => $notifs->map(fn ($n) => [
                    'recipient_name' => $n->user?->name ?? '-',
                    'recipient_email' => $n->user?->email ?? '-',
                    'status' => $n->email_status,
                    'status_label' => $n->email_status_label,
                    'emailed_at' => $n->emailed_at ? $n->emailed_at->locale('id')->isoFormat('D MMMM Y, HH:mm') : '-',
                    'error' => $n->email_error,
                ])->values()->all(),
                'client_whatsapp_url' => $form->client_whatsapp_url,
                'team_coordination_whatsapp_url' => $form->team_coordination_whatsapp_url,
                'booking_url' => $bookingUrl,
                'booking_label' => $bookingLabel,
                'client_url' => $form->client_id ? route('clients.show', $form->client_id) : null,
                'pdf_url' => route('client-forms.pdf', $form->id),
                'update_status_url' => route('incoming-forms.update-status', $form->id),
                'resend_email_url' => route('incoming-forms.resend-email', $form->id),
                'my_notification_id' => $myNotif?->id,
                'is_unread_for_me' => $myNotif ? is_null($myNotif->read_at) : false,
                'mark_read_url' => $myNotif ? route('notifications.read', $myNotif->id, false) : null,
            ];
        }

        return view('client-forms.incoming-form-log', compact(
            'forms',
            'stats',
            'formTypeOptions',
            'followupStatuses',
            'sort',
            'dir',
            'unreadNotificationCount',
            'modalPayloads'
        ));
    }

    /**
     * Perbarui status tindak lanjut & catatan internal untuk 1 formulir masuk.
     */
    public function updateStatus(Request $request, ClientForm $clientForm)
    {
        $user = $this->authorizeAdminOrStaff();

        $validated = $request->validate([
            'followup_status' => 'required|string|in:' . implode(',', array_keys(ClientForm::FOLLOWUP_STATUSES)),
            'admin_notes' => 'nullable|string|max:2000',
        ]);

        $extra = $request->has('admin_notes')
            ? ['admin_notes' => trim((string) ($validated['admin_notes'] ?? '')) ?: null]
            : [];

        $clientForm->markFollowupStatus($validated['followup_status'], $user->id, $extra);

        $this->notificationService->markReadForUser($user, $clientForm->id);

        ActivityLogger::recordForCurrentUser(
            'klien',
            'incoming_form.followup_updated',
            'Memperbarui Status Tindak Lanjut Formulir',
            "Status formulir {$clientForm->ticket_number} ({$clientForm->client_name}) diubah menjadi {$clientForm->fresh()->followup_status_label}.",
            $clientForm->fresh()->followup_status_label
        );

        return redirect()->back()->with('success', "Status tindak lanjut {$clientForm->ticket_number} diperbarui menjadi {$clientForm->fresh()->followup_status_label}.");
    }

    /**
     * Kirim ulang email notifikasi untuk penerima yang gagal atau belum terkirim.
     */
    public function resendEmail(Request $request, ClientForm $clientForm)
    {
        $this->authorizeAdminOrStaff();

        $summary = $this->notificationService->resendEmailsForForm($clientForm, true);

        if ($summary['failed'] > 0 && $summary['sent'] === 0) {
            return redirect()->back()->with('error', "Pengiriman ulang email gagal untuk {$summary['failed']} penerima. Periksa konfigurasi SMTP server.");
        }

        if ($summary['sent'] > 0) {
            return redirect()->back()->with('success', "Email notifikasi berhasil dikirim ulang ke {$summary['sent']} anggota tim.");
        }

        return redirect()->back()->with('success', 'Seluruh anggota tim yang mengaktifkan email sudah menerima notifikasi formulir ini.');
    }

    /**
     * Hitung total notifikasi belum dibaca (gabungan Formulir Masuk + Log Aktivitas penting terbaru).
     * Aksi yang dilakukan oleh user sendiri tidak dihitung sebagai unread.
     */
    public static function countUnreadForUser(User $user): int
    {
        $unreadForms = $user->unreadFormNotificationsCount();

        $recentActivityIds = UserActivityLog::query()
            ->whereIn('action', ActivityNotificationService::urgentActions())
            ->where(function ($q) use ($user) {
                $q->whereNull('user_id')
                    ->orWhere('user_id', '!=', $user->id);
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(15)
            ->pluck('id')
            ->all();

        if (empty($recentActivityIds) || !Schema::hasTable('user_activity_log_reads')) {
            return $unreadForms;
        }

        $readIds = DB::table('user_activity_log_reads')
            ->where('user_id', $user->id)
            ->whereIn('user_activity_log_id', $recentActivityIds)
            ->pluck('user_activity_log_id')
            ->all();

        $unreadActivities = count(array_diff($recentActivityIds, $readIds));

        return $unreadForms + $unreadActivities;
    }

    /**
     * Endpoint JSON ringan untuk polling Lonceng Notifikasi di Topbar
     * (Tersinkronisasi: Formulir Masuk + Seluruh Log Aktivitas User/Admin/Staff).
     */
    public function poll(Request $request)
    {
        $user = $this->authorizeAdminOrStaff();
        if ($request->hasSession()) {
            $request->session()->reflash();
        }

        $tz = config('app.timezone', 'Asia/Jakarta');

        // 1. Notifikasi Formulir Masuk
        $formNotifications = FormNotification::with(['clientForm.booking', 'clientForm.client'])
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $formItems = $formNotifications->map(function (FormNotification $notif) use ($tz, $user) {
            $form = $notif->clientForm;
            if ($user->isAdmin() && $form) {
                $targetUrl = route('activity-logs.index', ['highlight' => 'form-' . $form->id], false);
            } elseif ($form) {
                $targetUrl = route('incoming-forms.index', [
                    'search' => $form->ticket_number,
                    'open' => $form->id,
                ], false);
            } else {
                $targetUrl = $user->isAdmin()
                    ? route('activity-logs.index', [], false)
                    : route('incoming-forms.index', [], false);
            }
            $createdAt = $notif->created_at ? $notif->created_at->copy()->timezone($tz) : null;

            return [
                'id' => 'form-' . $notif->id,
                'kind' => 'form',
                'headline' => $form?->client_name ?: ($form?->client?->name ?? '-'),
                'badge_label' => $form?->followup_status_label ?? 'Baru',
                'description' => 'Formulir baru masuk: ' . ($form?->form_type_label ?? '-'),
                'is_read' => $notif->isRead(),
                'created_at_formatted' => $createdAt ? $createdAt->locale('id')->isoFormat('D MMMM Y, HH:mm') : '-',
                'created_at_human' => $createdAt ? $createdAt->locale('id')->diffForHumans() : '-',
                'target_url' => $targetUrl,
                'mark_read_url' => route('notifications.read', $notif->id, false),
                'ts' => $createdAt ? $createdAt->timestamp : 0,
            ];
        });

        // 2. Log Aktivitas Penting / Urgent (Jadwal, Keuangan, Penugasan/Psikotes, Keamanan/Hapus Data)
        $recentActivities = UserActivityLog::with(['user' => fn ($q) => $q->withTrashed()->select('id', 'name', 'role')])
            ->whereIn('action', ActivityNotificationService::urgentActions())
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        $readActivityIds = Schema::hasTable('user_activity_log_reads') && $recentActivities->isNotEmpty()
            ? DB::table('user_activity_log_reads')
                ->where('user_id', $user->id)
                ->whereIn('user_activity_log_id', $recentActivities->pluck('id')->all())
                ->pluck('user_activity_log_id')
                ->all()
            : [];
        $readActivityMap = array_flip($readActivityIds);

        $categoryLabels = [
            'keuangan' => 'Keuangan / Tarif',
            'akun' => 'Akun',
            'klien' => 'Klien',
            'penugasan' => 'Penugasan',
            'layanan' => 'Layanan',
            'formulir' => 'Formulir',
            'perusahaan' => 'Perusahaan',
            'privasi' => 'Privasi & Akses',
            'keamanan' => 'Keamanan & Login',
        ];

        $activityItems = $recentActivities->map(function (UserActivityLog $entry) use ($readActivityMap, $categoryLabels, $tz, $user) {
            $actorName = trim((string) ($entry->actor_name ?: ($entry->user?->name ?? '')));
            $desc = trim((string) ($entry->description ?: ($entry->meta ?: 'Aktivitas tercatat di sistem')));
            $createdAt = $entry->created_at ? Carbon::parse($entry->created_at)->timezone($tz) : null;
            $catKey = strtolower((string) $entry->category);
            $isSelfAction = $entry->user_id !== null && (int) $entry->user_id === (int) $user->id;

            return [
                'id' => 'act-' . $entry->id,
                'kind' => 'activity',
                'headline' => $entry->title ?: 'Aktivitas Sistem',
                'badge_label' => $categoryLabels[$catKey] ?? Str::title($catKey ?: 'Sistem'),
                'description' => $actorName !== '' ? ($actorName . ' · ' . $desc) : $desc,
                'is_read' => $isSelfAction || isset($readActivityMap[$entry->id]),
                'created_at_formatted' => $createdAt ? $createdAt->locale('id')->isoFormat('D MMMM Y, HH:mm') : '-',
                'created_at_human' => $createdAt ? $createdAt->locale('id')->diffForHumans() : '-',
                'target_url' => $user->isAdmin()
                    ? route('activity-logs.index', ['highlight' => 'act-' . $entry->id], false)
                    : route('profile.edit', ['tab' => 'log-aktivitas'], false),
                'mark_read_url' => route('notifications.activity-read', $entry->id, false),
                'ts' => $createdAt ? $createdAt->timestamp : 0,
            ];
        });

        $items = $formItems
            ->concat($activityItems)
            ->sortByDesc('ts')
            ->take(15)
            ->values()
            ->all();

        $unreadCount = self::countUnreadForUser($user);
        $latestFormNotificationId = (int) (FormNotification::where('user_id', $user->id)->max('id') ?? 0);
        $unreadFormCount = $user->unreadFormNotificationsCount();

        return response()->json([
            'unread_count' => $unreadCount,
            'unread_form_count' => $unreadFormCount,
            'latest_form_notification_id' => $latestFormNotificationId,
            'items' => $items,
        ]);
    }

    /**
     * Tandai 1 notifikasi aktivitas sebagai dibaca oleh akun yang sedang login.
     */
    public function markActivityRead(Request $request, UserActivityLog $activityLog)
    {
        $user = $this->authorizeAdminOrStaff();
        if ($request->hasSession()) {
            $request->session()->reflash();
        }

        if (Schema::hasTable('user_activity_log_reads')) {
            DB::table('user_activity_log_reads')->upsert(
                [[
                    'user_id' => $user->id,
                    'user_activity_log_id' => $activityLog->id,
                    'read_at' => now(),
                ]],
                ['user_id', 'user_activity_log_id'],
                ['read_at']
            );
        }

        return response()->json([
            'success' => true,
            'unread_count' => self::countUnreadForUser($user),
        ]);
    }

    /**
     * Tandai 1 notifikasi formulir sebagai dibaca (sekaligus naikkan status formulir dari 'baru' ke 'sudah_dibaca').
     */
    public function markRead(Request $request, FormNotification $notification)
    {
        $user = $this->authorizeAdminOrStaff();
        if ($request->hasSession()) {
            $request->session()->reflash();
        }

        if ((int) $notification->user_id !== (int) $user->id) {
            abort(403, 'Anda tidak dapat mengubah notifikasi milik pengguna lain.');
        }

        $notification->markAsRead();

        $form = $notification->clientForm;
        if ($form && ($form->followup_status === ClientForm::FOLLOWUP_BARU || empty($form->followup_status))) {
            $form->markFollowupStatus(ClientForm::FOLLOWUP_SUDAH_DIBACA, $user->id);
            $form->refresh();
        }

        $form?->loadMissing('followedUpBy');

        return response()->json([
            'success' => true,
            'unread_count' => self::countUnreadForUser($user),
            'followup_status' => $form?->followup_status,
            'followup_status_label' => $form?->followup_status_label,
            'followed_up_by_name' => $form?->followedUpBy?->name ?? '-',
            'followed_up_at_full' => $form?->followed_up_at ? $form->followed_up_at->locale('id')->isoFormat('D MMMM Y, HH:mm') : '-',
        ]);
    }

    /**
     * Tandai seluruh notifikasi (formulir & aktivitas) milik akun yang sedang login sebagai dibaca.
     */
    public function markAllRead(Request $request)
    {
        $user = $this->authorizeAdminOrStaff();
        if ($request->hasSession()) {
            $request->session()->reflash();
        }

        $this->notificationService->markReadForUser($user);

        if (Schema::hasTable('user_activity_log_reads')) {
            $recentIds = UserActivityLog::query()
                ->whereIn('action', ActivityNotificationService::urgentActions())
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(50)
                ->pluck('id')
                ->all();

            if (!empty($recentIds)) {
                $now = now();
                $rows = array_map(fn ($id) => [
                    'user_id' => $user->id,
                    'user_activity_log_id' => $id,
                    'read_at' => $now,
                ], $recentIds);

                DB::table('user_activity_log_reads')->upsert(
                    $rows,
                    ['user_id', 'user_activity_log_id'],
                    ['read_at']
                );
            }
        }

        return response()->json([
            'success' => true,
            'unread_count' => 0,
        ]);
    }
}
