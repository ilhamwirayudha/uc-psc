<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingAssignee;
use App\Models\BookingCandidate;
use App\Models\User;
use Carbon\Carbon;

class PsychotestWorkflowService
{
    public const ORDERED_STEPS = [
        'psikotes',
        'skoring',
        'surat_keluar',
        'draft_hpp',
        'editing',
        'approval',
        'cetak',
        'kirim',
    ];

    public function __construct(private readonly PsychotestSlaService $slaService)
    {
    }

    /**
     * Daftar tahapan checklist yang berlaku untuk kandidat sesuai profil workflow-nya:
     * - skorer_only (Konseling Psikotes SSCT-EPPS): ['skoring']
     * - skorer_editor (MNA / Non-Industri Short Online): ['skoring', ('surat_keluar'), 'editing', 'approval', ('cetak'), 'kirim']
     * - full (Industri & Non-Industri Long / Offline): alur lengkap
     *
     * @return array<int, string>
     */
    public function applicableStepsForCandidate(Booking $booking, BookingCandidate $candidate): array
    {
        if (!$candidate->relationLoaded('booking')) {
            $candidate->setRelation('booking', $booking);
        }

        $profile = $candidate->workflowProfile();
        if ($profile === 'skorer_only') {
            return ['skoring'];
        }

        $steps = [];
        if ($profile === 'full') {
            $steps[] = 'psikotes';
        }
        $steps[] = 'skoring';
        if ($booking->requires_outgoing_letter) {
            $steps[] = 'surat_keluar';
        }
        if ($profile === 'full') {
            $steps[] = 'draft_hpp';
        }
        $steps[] = 'editing';
        $steps[] = 'approval';
        if (in_array($booking->delivery_mode, ['hardcopy', 'both'], true)) {
            $steps[] = 'cetak';
        }
        $steps[] = 'kirim';

        return $steps;
    }

    /**
     * Cek apakah user berhak menandai penyelesaian peran batch (Tester / Skorer Manual / Skorer Software).
     * Konfirmasi Kak Ayu 7 Des 2026: Psikolog tidak membuka web (opsional read-only).
     */
    public function canUserToggleAssignee(User $user, BookingAssignee $assignee): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isStaff() && $assignee->user_id && (int) $assignee->user_id === (int) $user->id) {
            return true;
        }

        return false;
    }

    /**
     * Cek apakah user berhak mengubah status kehadiran (Hadir / Absen) kandidat psikotes.
     * Konfirmasi Kak Ayu 7 Des 2026: Admin & Staff yang bertugas; Psikolog read-only.
     */
    public function canUserManageCandidateAttendance(User $user, Booking $booking, BookingCandidate $candidate): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($booking->status === 'batal' || $user->isPsikolog()) {
            return false;
        }

        if (!$user->isStaff()) {
            return false;
        }

        $assignees = $booking->relationLoaded('assignees') ? $booking->assignees : $booking->assignees()->get();

        if ($candidate->workflowProfile() !== 'full') {
            return $assignees->where('user_id', $user->id)->isNotEmpty();
        }

        return $assignees->whereIn('role_type', ['tester', 'skorer_manual', 'skorer_software'])->where('user_id', $user->id)->isNotEmpty();
    }

    /**
     * Cek apakah user berhak mencentang step kandidat tertentu sesuai role & penugasan.
     * Konfirmasi Kak Ayu 7 Des 2026:
     * - Staff/Asisten berhak mencentang progres tugasnya sendiri + membantu centang Draft HPP saat draf diterima dari Psikolog.
     * - Psikolog bersifat read-only (tidak membuka web untuk mencentang).
     */
    public function canUserToggleCandidateStep(User $user, Booking $booking, BookingCandidate $candidate, string $step): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isPsikolog()) {
            return false;
        }

        // Kolom administratif & approval hanya boleh dicentang Admin
        if (in_array($step, ['surat_keluar', 'cetak', 'approval', 'kirim'], true)) {
            return false;
        }

        if (!$user->isStaff()) {
            return false;
        }

        $assignees = $booking->relationLoaded('assignees') ? $booking->assignees : $booking->assignees()->get();

        if ($step === 'psikotes') {
            if ($candidate->workflowProfile() !== 'full') {
                return $assignees->where('user_id', $user->id)->isNotEmpty();
            }

            return $assignees->where('role_type', 'tester')->where('user_id', $user->id)->isNotEmpty();
        }

        if ($step === 'skoring') {
            return $assignees->whereIn('role_type', ['skorer_manual', 'skorer_software'])->where('user_id', $user->id)->isNotEmpty();
        }

        if ($step === 'draft_hpp') {
            // Psikolog tidak membuka web; Admin dan Staff dapat mencentang Draft HPP setelah draf diterima dari Psikolog
            return true;
        }

        if ($step === 'editing') {
            return (int) $candidate->assigned_editor_id === (int) $user->id;
        }

        return false;
    }

    /**
     * Validasi aturan Sequential Gate dan Payment Gate sebelum mencentang step kandidat.
     *
     * @return array{0: bool, 1: ?string}
     */
    public function validateStepTransition(Booking $booking, BookingCandidate $candidate, string $step, array $extraData = []): array
    {
        if ($booking->status === 'batal') {
            return [false, 'Booking berstatus dibatalkan sehingga langkah workflow tidak dapat diubah.'];
        }

        if ($candidate->isAbsent() && $step !== 'psikotes') {
            return [false, 'Peserta berstatus tidak hadir (absen) sehingga tidak memerlukan tahapan laporan lanjutan.'];
        }

        $applicableSteps = $this->applicableStepsForCandidate($booking, $candidate);
        if (!in_array($step, $applicableSteps, true)) {
            return [false, 'Tahapan ' . strtoupper(str_replace('_', ' ', $step)) . ' tidak berlaku untuk paket layanan kandidat ini.'];
        }

        $profile = $candidate->workflowProfile();
        $assignees = $booking->relationLoaded('assignees') ? $booking->assignees : $booking->assignees()->get();

        switch ($step) {
            case 'psikotes':
                return [true, null];

            case 'skoring':
                if ($profile === 'full' && !$candidate->step_psikotes_at) {
                    return [false, 'Tahap Psikotes wajib diselesaikan terlebih dahulu sebelum Skoring.'];
                }

                $requiredScorers = $assignees->whereIn('role_type', ['skorer_manual', 'skorer_software']);
                if ($requiredScorers->isNotEmpty() && $requiredScorers->contains(fn ($a) => is_null($a->batch_completed_at))) {
                    return [false, 'Seluruh Skorer Manual dan Skorer Software yang ditugaskan wajib mengonfirmasi selesai terlebih dahulu.'];
                }

                return [true, null];

            case 'surat_keluar':
                if (!$booking->requires_outgoing_letter) {
                    return [false, 'Booking ini tidak memerlukan Surat Keluar.'];
                }
                if (!$candidate->step_skoring_at) {
                    return [false, 'Tahap Skoring wajib diselesaikan terlebih dahulu sebelum Surat Keluar.'];
                }
                return [true, null];

            case 'draft_hpp':
                if (!$candidate->step_skoring_at) {
                    return [false, 'Tahap Skoring wajib diselesaikan terlebih dahulu sebelum Draft HPP.'];
                }
                if ($booking->requires_outgoing_letter && !$candidate->step_surat_keluar_at) {
                    return [false, 'Tahap Surat Keluar wajib diselesaikan terlebih dahulu sebelum Draft HPP.'];
                }
                return [true, null];

            case 'editing':
                if ($profile === 'skorer_editor') {
                    if (!$candidate->step_skoring_at) {
                        return [false, 'Tahap Skoring wajib diselesaikan terlebih dahulu sebelum Editing.'];
                    }
                    if ($booking->requires_outgoing_letter && !$candidate->step_surat_keluar_at) {
                        return [false, 'Tahap Surat Keluar wajib diselesaikan terlebih dahulu sebelum Editing.'];
                    }
                    return [true, null];
                }
                if (!$candidate->step_draft_hpp_at) {
                    return [false, 'Tahap Draft HPP wajib diselesaikan terlebih dahulu sebelum Editing.'];
                }
                return [true, null];

            case 'approval':
                if (!$candidate->step_editing_at) {
                    return [false, 'Tahap Editing wajib diselesaikan terlebih dahulu sebelum Approval.'];
                }
                return [true, null];

            case 'cetak':
                if ($booking->delivery_mode === 'softcopy') {
                    return [false, 'Pengiriman Softcopy tidak membutuhkan tahap Cetak.'];
                }
                if (!$candidate->step_approval_at) {
                    return [false, 'Tahap Approval Admin (Kepala Editor) wajib diselesaikan terlebih dahulu sebelum Cetak.'];
                }
                return [true, null];

            case 'kirim':
                if (!$candidate->step_approval_at) {
                    return [false, 'Tahap Approval Admin wajib diselesaikan terlebih dahulu sebelum Kirim.'];
                }
                if (in_array($booking->delivery_mode, ['hardcopy', 'both'], true) && !$candidate->step_cetak_at) {
                    return [false, 'Tahap Cetak wajib diselesaikan terlebih dahulu sebelum Kirim pada pengiriman Hardcopy.'];
                }
                if (in_array($booking->delivery_mode, ['hardcopy', 'both'], true)) {
                    $resiDate = $extraData['resi_date'] ?? $candidate->resi_date;
                    if (empty($resiDate)) {
                        return [false, 'Pengiriman Hardcopy mewajibkan pengisian Tanggal Kirim / Ambil sebelum menandai Kirim.'];
                    }
                }
                return [true, null];
        }

        return [false, 'Tahapan workflow tidak dikenal.'];
    }

    /**
     * Toggle konfirmasi kolektif untuk Skorer / Tester pada batch booking.
     *
     * @return array{0: bool, 1: string}
     */
    public function toggleBatchAssigneeCompletion(Booking $booking, BookingAssignee $assignee, User $actor): array
    {
        if ($booking->status === 'batal') {
            return [false, 'Batch psikotes berstatus Batal dan tidak dapat diproses lagi.'];
        }

        $isCompleted = !is_null($assignee->batch_completed_at);
        if ($isCompleted) {
            if (in_array($assignee->role_type, ['skorer_manual', 'skorer_software'], true)) {
                $hasDownstreamSteps = $booking->candidates()
                    ->where('attendance_status', '!=', 'absen')
                    ->where(function ($q) {
                        $q->whereNotNull('step_surat_keluar_at')
                            ->orWhereNotNull('step_draft_hpp_at')
                            ->orWhereNotNull('step_editing_at')
                            ->orWhereNotNull('step_cetak_at')
                            ->orWhereNotNull('step_approval_at')
                            ->orWhereNotNull('step_kirim_at');
                    })
                    ->exists();

                if ($hasDownstreamSteps) {
                    return [false, 'Konfirmasi selesai Skorer tidak dapat dibatalkan karena sudah ada kandidat yang masuk tahap lanjutan (Surat Keluar / Draft HPP / Editing / Cetak / Approval / Kirim).'];
                }
            }

            $assignee->update([
                'batch_completed_at' => null,
                'completed_by_user_id' => null,
            ]);

            if (in_array($assignee->role_type, ['skorer_manual', 'skorer_software'], true)) {
                $booking->candidates()
                    ->whereNull('step_surat_keluar_at')
                    ->whereNull('step_draft_hpp_at')
                    ->whereNull('step_editing_at')
                    ->whereNull('step_cetak_at')
                    ->whereNull('step_approval_at')
                    ->whereNull('step_kirim_at')
                    ->update([
                        'step_skoring_at' => null,
                        'step_skoring_by' => null,
                    ]);
                $booking->syncOverallCompletionStatus();
            }

            return [true, "Status pengerjaan {$assignee->role_label} ({$assignee->assignee_name}) dibatalkan."];
        }

        $assignee->update([
            'batch_completed_at' => now(),
            'completed_by_user_id' => $actor->id,
        ]);

        // Jika Skorer Manual & Skorer Software seluruhnya sudah selesai, otomatis tandai Skoring untuk kandidat yang memenuhi syarat
        if (in_array($assignee->role_type, ['skorer_manual', 'skorer_software'], true)) {
            $this->syncScorerCompletionState($booking, $actor);
        }

        return [true, "Status pengerjaan {$assignee->role_label} ({$assignee->assignee_name}) diperbarui."];
    }

    /**
     * Sinkronkan status step_skoring_at seluruh kandidat sesuai status terkini seluruh Skorer Manual/Software pada batch.
     */
    public function syncScorerCompletionState(Booking $booking, ?User $actor = null): void
    {
        $scorers = $booking->assignees()
            ->whereIn('role_type', ['skorer_manual', 'skorer_software'])
            ->get();

        if ($scorers->isEmpty()) {
            return;
        }

        $allDone = $scorers->every(fn ($s) => !is_null($s->batch_completed_at));

        if ($allDone) {
            $now = now();
            $candidates = $booking->candidates()->with('serviceItem')->where('attendance_status', '!=', 'absen')->whereNull('step_skoring_at')->get();
            foreach ($candidates as $cand) {
                $cand->setRelation('booking', $booking);
                $profile = $cand->workflowProfile();
                if ($profile === 'full' && is_null($cand->step_psikotes_at)) {
                    continue;
                }
                $updates = [
                    'step_skoring_at' => $now,
                    'step_skoring_by' => $actor?->id,
                ];
                if ($profile !== 'full' && $cand->attendance_status === 'pending') {
                    $updates['attendance_status'] = 'hadir';
                }
                $cand->update($updates);
            }
            $booking->syncOverallCompletionStatus();
            return;
        }

        $booking->candidates()
            ->whereNotNull('step_skoring_at')
            ->whereNull('step_surat_keluar_at')
            ->whereNull('step_draft_hpp_at')
            ->whereNull('step_editing_at')
            ->whereNull('step_cetak_at')
            ->whereNull('step_approval_at')
            ->whereNull('step_kirim_at')
            ->update([
                'step_skoring_at' => null,
                'step_skoring_by' => null,
            ]);
        $booking->syncOverallCompletionStatus();
    }

    /**
     * Tandai step kandidat selesai atau batalkan centang (jika diizinkan).
     */
    public function toggleCandidateStep(
        Booking $booking,
        BookingCandidate $candidate,
        string $step,
        User $actor,
        array $extraData = []
    ): array {
        if (!$this->canUserToggleCandidateStep($actor, $booking, $candidate, $step)) {
            return [false, 'Anda tidak memiliki hak akses untuk mencentang tahapan ini.'];
        }

        $atField = 'step_' . $step . '_at';
        $byField = 'step_' . $step . '_by';

        // Uncheck hanya diizinkan oleh Admin atau petugas terkait jika belum dilanjutkan tahap berikutnya
        if (!is_null($candidate->{$atField})) {
            $applicableSteps = $this->applicableStepsForCandidate($booking, $candidate);
            $stepIndex = array_search($step, $applicableSteps, true);
            if ($stepIndex !== false) {
                for ($i = $stepIndex + 1; $i < count($applicableSteps); $i++) {
                    $nextStep = $applicableSteps[$i];
                    $nextAtField = 'step_' . $nextStep . '_at';
                    if (!is_null($candidate->{$nextAtField})) {
                        $currLabel = strtoupper(str_replace('_', ' ', $step));
                        $nextLabel = strtoupper(str_replace('_', ' ', $nextStep));
                        return [false, "Tahap {$currLabel} tidak dapat dibatalkan karena tahap berikutnya ({$nextLabel}) sudah selesai. Batalkan tahap {$nextLabel} terlebih dahulu."];
                    }
                }
            }

            if ($step === 'approval' && $booking->delivery_mode === 'both' && !is_null($candidate->softcopy_sent_at)) {
                return [false, 'Tahap APPROVAL tidak dapat dibatalkan karena Softcopy sudah ditandai terkirim. Batalkan centang Softcopy terlebih dahulu.'];
            }

            if ($step === 'approval' && !is_null($candidate->kilat_sent_at)) {
                return [false, 'Tahap APPROVAL tidak dapat dibatalkan karena laporan Kilat sudah ditandai terkirim. Batalkan status Kilat terkirim terlebih dahulu.'];
            }

            $candidate->update([
                $atField => null,
                $byField => null,
            ]);
            $booking->syncOverallCompletionStatus();
            return [true, 'Status tahapan ' . strtoupper(str_replace('_', ' ', $step)) . ' dibatalkan.'];
        }

        [$allowed, $reason] = $this->validateStepTransition($booking, $candidate, $step, $extraData);
        if (!$allowed) {
            return [false, $reason];
        }

        $updates = [
            $atField => now(),
            $byField => $actor->id,
        ];

        if (($step === 'psikotes' || ($step === 'skoring' && $candidate->workflowProfile() !== 'full')) && $candidate->attendance_status === 'pending') {
            $updates['attendance_status'] = 'hadir';
        }

        if ($step === 'kirim' && in_array($booking->delivery_mode, ['hardcopy', 'both'], true)) {
            $updates['resi_date'] = $extraData['resi_date'] ?? $candidate->resi_date;
            $rawResi = array_key_exists('resi_number', $extraData) ? $extraData['resi_number'] : $candidate->resi_number;
            $trimmedResi = trim((string) ($rawResi ?? ''));
            $updates['resi_number'] = $trimmedResi !== '' ? $trimmedResi : null;
        }

        $candidate->update($updates);
        $booking->syncOverallCompletionStatus();

        return [true, 'Tahapan ' . strtoupper(str_replace('_', ' ', $step)) . ' berhasil dikonfirmasi selesai.'];
    }

    /**
     * Jalur cepat Opsi A: Tandai kandidat KILAT sudah dikirim tanpa melewati checklist panjang.
     */
    public function markKilatSent(Booking $booking, BookingCandidate $candidate, User $actor): array
    {
        if ($booking->status === 'batal') {
            return [false, 'Booking berstatus dibatalkan.'];
        }

        if (!$candidate->is_kilat) {
            return [false, 'Hanya kandidat berstatus Kilat yang dapat menggunakan tombol kirim cepat.'];
        }

        if ($candidate->isAbsent()) {
            return [false, 'Kandidat berstatus tidak hadir (absen).'];
        }

        if (!$actor->isAdmin()) {
            return [false, 'Hanya Admin yang dapat menandai laporan Kilat sudah terkirim.'];
        }

        if ($candidate->kilat_sent_at) {
            $candidate->update(['kilat_sent_at' => null, 'kilat_sent_by' => null]);
            $booking->syncOverallCompletionStatus();
            return [true, 'Status pengiriman Kilat dibatalkan.'];
        }

        // Konfirmasi Kak Ayu Gelombang 7 #7: Laporan Kilat tetap wajib Approval Kepala Editor dulu sebelum dikirim
        if (!$candidate->step_approval_at) {
            return [false, 'Tahap Approval Admin (Kepala Editor) wajib diselesaikan terlebih dahulu sebelum menandai laporan Kilat terkirim.'];
        }

        $candidate->update([
            'attendance_status' => $candidate->attendance_status === 'pending' ? 'hadir' : $candidate->attendance_status,
            'kilat_sent_at' => Carbon::now(),
            'kilat_sent_by' => $actor->id,
        ]);

        $booking->syncOverallCompletionStatus();

        return [true, "Laporan Kilat untuk {$candidate->candidate_name} berhasil ditandai terkirim."];
    }

    /**
     * Penandaan centang terpisah pengiriman Softcopy pada metode Softcopy & Hardcopy (tanggal kirim final tetap mengikuti Hardcopy + Invoice).
     *
     * @return array{0: bool, 1: string}
     */
    public function toggleSoftcopySent(Booking $booking, BookingCandidate $candidate, User $actor): array
    {
        if (!$actor->isAdmin()) {
            return [false, 'Hanya Admin yang dapat menandai pengiriman Softcopy.'];
        }

        if ($booking->status === 'batal') {
            return [false, 'Booking berstatus dibatalkan.'];
        }

        if ($booking->delivery_mode !== 'both') {
            return [false, 'Centang Softcopy terpisah hanya berlaku pada mode pengiriman Softcopy & Hardcopy.'];
        }

        if ($candidate->isAbsent()) {
            return [false, 'Kandidat berstatus tidak hadir (absen).'];
        }

        if ($candidate->softcopy_sent_at) {
            $candidate->update(['softcopy_sent_at' => null, 'softcopy_sent_by' => null]);
            return [true, "Status pengiriman Softcopy {$candidate->candidate_name} dibatalkan."];
        }

        if (!$candidate->step_approval_at) {
            return [false, 'Tahap Approval Admin (Kepala Editor) wajib diselesaikan terlebih dahulu sebelum mengirim Softcopy ke perusahaan.'];
        }

        $candidate->update([
            'softcopy_sent_at' => Carbon::now(),
            'softcopy_sent_by' => $actor->id,
        ]);

        return [true, "Softcopy laporan {$candidate->candidate_name} ditandai terkirim (tanggal kirim final tetap mengikuti pengiriman Hardcopy & Invoice)."];
    }

    /**
     * Kirim laporan Hardcopy (+ Invoice) sekaligus untuk seluruh kandidat siap kirim dalam 1 batch (No. Resi opsional bila diambil langsung di UC PSC).
     *
     * @return array{0: bool, 1: string}
     */
    public function deliverBatchWithResi(Booking $booking, User $actor, string $resiDate, ?string $resiNumber = null): array
    {
        if (!$actor->isAdmin()) {
            return [false, 'Hanya Admin yang dapat menandai pengiriman batch.'];
        }

        if ($booking->status === 'batal') {
            return [false, 'Booking berstatus dibatalkan sehingga pengiriman tidak dapat dilakukan.'];
        }

        if (!in_array($booking->delivery_mode, ['hardcopy', 'both'], true)) {
            return [false, 'Kirim Batch + Resi hanya berlaku untuk metode pengiriman Hardcopy atau Softcopy & Hardcopy.'];
        }

        $trimmedResi = trim((string) ($resiNumber ?? ''));
        if ($resiDate === '') {
            return [false, 'Tanggal Kirim / Ambil wajib diisi.'];
        }

        $readyCandidates = $booking->candidates()
            ->where('attendance_status', '!=', 'absen')
            ->whereNull('step_kirim_at')
            ->whereNotNull('step_approval_at')
            ->whereNotNull('step_cetak_at')
            ->get();

        if ($readyCandidates->isEmpty()) {
            return [false, 'Belum ada kandidat yang siap dikirim dalam batch ini (pastikan tahap Approval dan Cetak telah selesai).'];
        }

        $now = Carbon::now();
        foreach ($readyCandidates as $cand) {
            $cand->update([
                'step_kirim_at' => $now,
                'step_kirim_by' => $actor->id,
                'resi_date' => $resiDate,
                'resi_number' => $trimmedResi !== '' ? $trimmedResi : null,
            ]);
        }

        $booking->syncOverallCompletionStatus();

        $count = $readyCandidates->count();
        $resiSuffix = $trimmedResi !== '' ? " (Resi: {$trimmedResi})" : ' (tanpa No. Resi / diambil langsung)';
        return [true, "Berhasil menandai {$count} kandidat terkirim sekaligus{$resiSuffix}."];
    }

    /**
     * Perbarui status kehadiran kandidat (peserta absen gugur dari SLA dan tidak dihitung dalam tagihan).
     */
    public function updateAttendance(Booking $booking, BookingCandidate $candidate, string $status): void
    {
        $oldActiveCount = $booking->candidates()->where('attendance_status', '!=', 'absen')->count();
        $candidate->update(['attendance_status' => $status]);
        $this->recalculateBillablePrice($booking, $oldActiveCount);
        $this->slaService->recalculateForBooking($booking);
        $booking->syncOverallCompletionStatus();
    }

    /**
     * Hitung ulang harga dasar booking psikotes berdasarkan peserta yang tidak absen (hadir/pending).
     */
    public function recalculateBillablePrice(Booking $booking, ?int $previousActiveCount = null): void
    {
        if ($booking->kategori !== 'psikotes') {
            return;
        }

        $candidates = $booking->candidates()->with('serviceItem')->get();
        if ($candidates->isEmpty()) {
            return;
        }

        $activeCandidates = $candidates->filter(fn (BookingCandidate $c) => !$c->isAbsent());
        $hasMappedItems = $candidates->contains(fn (BookingCandidate $c) => !is_null($c->serviceItem));

        if ($hasMappedItems) {
            $billablePrice = $activeCandidates->sum(fn (BookingCandidate $c) => (float) ($c->serviceItem?->unit_price ?? 0));
            $booking->update(['price' => $billablePrice]);
            return;
        }

        // Fallback untuk booking lama / tanpa relasi booking_service_item_id per kandidat
        $serviceItems = $booking->serviceItems()->get();
        if ($serviceItems->isNotEmpty()) {
            $avgUnit = (float) $serviceItems->sum('subtotal_price') / max(1, $candidates->count());
            $booking->update(['price' => round($avgUnit * $activeCandidates->count(), 2)]);
            return;
        }

        if ($booking->service_tier && $booking->service_package_key) {
            $pkgPrice = config("service_catalog.psikotes.{$booking->service_tier}.packages.{$booking->service_package_key}.price");
            if (is_numeric($pkgPrice)) {
                $booking->update(['price' => (float) $pkgPrice * $activeCandidates->count()]);
                return;
            }
        }

        if ($previousActiveCount !== null && $previousActiveCount > 0 && (float) ($booking->price ?? 0) > 0) {
            $unitPrice = (float) $booking->price / $previousActiveCount;
            $booking->update(['price' => round($unitPrice * $activeCandidates->count(), 2)]);
        }
    }
}
