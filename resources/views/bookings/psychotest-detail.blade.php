@extends('layouts.dashboard')

@php
    $psychotestEntityName = $booking->company?->name
        ?? $booking->client?->name
        ?? $booking->candidates->first()?->candidate_name
        ?? ('Booking #' . $booking->id);
@endphp

@section('title', $psychotestEntityName . ' — Detail Psikotes #' . $booking->id . ' — UC PSC')
@section('page-title', 'Detail Layanan Psikotes #' . $booking->id)
@section('page-subtitle', $psychotestEntityName . ' — Pelacakan progres pengerjaan dan pengelolaan jadwal')

@section('breadcrumbs')
    <x-ui.breadcrumbs :items="[
        ['label' => 'Layanan Psikotes', 'url' => route('bookings.psychotest')],
        ['label' => '#PSI-' . str_pad($booking->id, 4, '0', STR_PAD_LEFT) . ' · ' . $psychotestEntityName],
    ]" />
@endsection

@section('lock_viewport', '1')

@section('content')
@inject('workflowService', 'App\Services\PsychotestWorkflowService')
@php
    $user = auth()->user();
    $isAdmin = $user->isAdmin();
    $clientDisplay = $booking->company?->name ?? $booking->client?->name ?? '-';
    $picDisplay = $booking->pic_name ?? $booking->client?->pic_name ?? '-';
    $entityInitials = collect(preg_split('/\s+/', trim((string) $psychotestEntityName)))
        ->filter()
        ->take(2)
        ->map(fn ($w) => strtoupper(substr($w, 0, 1)))
        ->implode('') ?: 'PS';
    $bookingCode = '#PSI-' . str_pad($booking->id, 4, '0', STR_PAD_LEFT);
    $bookingStatusLabel = match($booking->status) {
        'selesai' => 'Selesai',
        'batal' => 'Dibatalkan',
        default => 'Berjalan',
    };
    $gcalStatusLabel = match($booking->gcal_sync_status) {
        'synced' => 'GCal Tersinkron' . ($booking->last_gcal_synced_at ? ' (' . $booking->last_gcal_synced_at->locale('id')->isoFormat('D MMMM Y, HH:mm') . ')' : ''),
        'pending_auth', 'failed' => 'GCal Belum Sinkron',
        default => 'GCal Belum Dijadwalkan',
    };
    $methodLabel = $booking->session_type === 'online' ? 'Online' : 'Offline';
    $cleanLocation = trim((string) ($booking->location ?? ''));
    $showDistinctLocation = $cleanLocation !== '' && strcasecmp($cleanLocation, $methodLabel) !== 0;
    $methodLocationDisplay = $showDistinctLocation ? ($methodLabel . ' · ' . $cleanLocation) : $methodLabel;
    $showPicRow = (bool) $booking->company_id || ($picDisplay !== '-' && trim((string) $picDisplay) !== '');
    $kilatCandidates = $booking->candidates->where('is_kilat', true)->where('attendance_status', '!=', 'absen');
    $batchAssignees = $booking->assignees->whereIn('role_type', ['tester', 'skorer_manual', 'skorer_software']);
    $allBatchAssigneesDone = $batchAssignees->isNotEmpty() && $batchAssignees->every(fn ($a) => !is_null($a->batch_completed_at));
    $selectedTesterIds = $booking->assignees->where('role_type', 'tester')->pluck('user_id')->filter()->values()->all();
    $selectedSkorerManualIds = $booking->assignees->where('role_type', 'skorer_manual')->pluck('user_id')->filter()->values()->all();
    $selectedSkorerSoftwareIds = $booking->assignees->where('role_type', 'skorer_software')->pluck('user_id')->filter()->values()->all();

    $booking->loadMissing('candidates.serviceItem', 'serviceItems');
    $roleMatrix = $booking->activeRoleMatrix();
    $hasCustomAssignedRoles = (!$roleMatrix['tester'] && !empty($selectedTesterIds))
        || (!$roleMatrix['skorer_software'] && !empty($selectedSkorerSoftwareIds))
        || (!$roleMatrix['psikolog'] && $booking->candidates->contains(fn ($c) => !empty($c->assigned_psikolog_id)))
        || (!$roleMatrix['editor'] && $booking->candidates->contains(fn ($c) => !empty($c->assigned_editor_id)));

    $allApplicableStepKeys = $booking->candidates
        ->flatMap(fn ($c) => $workflowService->applicableStepsForCandidate($booking, $c))
        ->unique()
        ->values()
        ->all();
    if (empty($allApplicableStepKeys)) {
        $allApplicableStepKeys = ['skoring'];
    }
    $stepColumnLabels = [
        'psikotes' => 'Psikotes',
        'skoring' => 'Skoring',
        'surat_keluar' => 'Surat Keluar',
        'draft_hpp' => 'Draft HPP',
        'editing' => 'Editing',
        'approval' => 'Approval',
        'cetak' => 'Cetak',
        'kirim' => $booking->delivery_mode === 'both' ? 'Kirim (Hardcopy & Invoice)' : 'Kirim',
    ];
    $orderedVisibleSteps = array_values(array_filter(
        \App\Services\PsychotestWorkflowService::ORDERED_STEPS,
        fn ($k) => in_array($k, $allApplicableStepKeys, true)
    ));
    $showPsychColumn = $roleMatrix['psikolog'] || $booking->candidates->contains(fn ($c) => !empty($c->assigned_psikolog_id));
    $showEditorColumn = $roleMatrix['editor'] || $booking->candidates->contains(fn ($c) => !empty($c->assigned_editor_id));
    $showClientSlaColumn = $booking->candidates->contains(fn ($c) => $c->workflowProfile() !== 'skorer_only');
    $isAllSkorerOnly = !$showClientSlaColumn;
    $showSoftcopyColumn = $booking->delivery_mode === 'both' && in_array('kirim', $orderedVisibleSteps, true);
    $totalChecklistColspan = 2
        + ($showPsychColumn ? 1 : 0)
        + ($showEditorColumn ? 1 : 0)
        + ($showClientSlaColumn ? 1 : 0)
        + count($orderedVisibleSteps)
        + ($showSoftcopyColumn ? 1 : 0);

    $isSingleCandidate = $booking->candidates->count() === 1;
    $singleCand = $isSingleCandidate ? $booking->candidates->first() : null;
    $totalCandidatesCount = $booking->candidates->count();
    $absentCandidatesCount = $booking->candidates->where('attendance_status', 'absen')->count();
    $billableCandidatesCount = max(0, $totalCandidatesCount - $absentCandidatesCount);
    $readyBatchDeliveryCount = $booking->candidates->filter(
        fn ($c) => !$c->isAbsent() && is_null($c->step_kirim_at) && !is_null($c->step_approval_at) && !is_null($c->step_cetak_at)
    )->count();
@endphp

<div x-data="{
    editClients: false,
    editSchedule: false,
    editAssignees: false,
    editFinance: false,
    initialShowAllRolesCustom: {{ $hasCustomAssignedRoles ? 'true' : 'false' }},
    showAllRolesCustom: {{ $hasCustomAssignedRoles ? 'true' : 'false' }},
    initialScheduleStatus: '{{ $booking->status ?: 'baru' }}',
    scheduleStatus: '{{ $booking->status ?: 'baru' }}',
    initialSnapshots: {},
    resiModalOpen: false,
    resiActionUrl: '',
    resiCandidateName: '',
    resiDate: '{{ now()->toDateString() }}',
    resiNumber: '',
    linkFormModalOpen: false,
    linkFormActionUrl: '',
    linkFormCandidateName: '',
    linkFormSelectedId: '',
    unsavedModalOpen: false,
    pendingCancelSection: null,
    pendingTargetUrl: null,
    openResiModal(url, name, existingDate, existingNum) {
        this.resiActionUrl = url;
        this.resiCandidateName = name;
        this.resiDate = existingDate || '{{ now()->toDateString() }}';
        this.resiNumber = existingNum || '';
        this.resiModalOpen = true;
    },
    openLinkFormModal(url, name) {
        this.linkFormActionUrl = url;
        this.linkFormCandidateName = name;
        this.linkFormSelectedId = '';
        this.linkFormModalOpen = true;
    },
    requestCloseLinkFormModal() {
        if (String(this.linkFormSelectedId || '').trim() !== '') {
            this.pendingCancelSection = 'linkForm';
            this.unsavedModalOpen = true;
            return;
        }
        this.linkFormModalOpen = false;
    },
    serializeFormState(formEl) {
        if (!formEl) return '';
        const fd = new FormData(formEl);
        const pairs = [];
        for (const [k, v] of fd.entries()) {
            if (k === '_token' || k === '_method' || k === 'allow_custom_roles') continue;
            pairs.push(k + '=' + String(v));
        }
        pairs.sort();
        return pairs.join('&');
    },
    getSectionForm(sec) {
        if (sec === 'clients') return this.$refs.formClients;
        if (sec === 'schedule') return this.$refs.formSchedule;
        if (sec === 'finance') return this.$refs.formFinance;
        if (sec === 'assignees') return this.$refs.formAssignees;
        return null;
    },
    startEditSection(sec) {
        if (sec === 'clients') this.editClients = true;
        if (sec === 'schedule') this.editSchedule = true;
        if (sec === 'finance') this.editFinance = true;
        if (sec === 'assignees') this.editAssignees = true;
        this.$nextTick(() => {
            this.initialSnapshots[sec] = this.serializeFormState(this.getSectionForm(sec));
        });
    },
    isSectionDirty(sec) {
        const isOpen = (sec === 'clients' && this.editClients)
            || (sec === 'schedule' && this.editSchedule)
            || (sec === 'finance' && this.editFinance)
            || (sec === 'assignees' && this.editAssignees);
        if (!isOpen) return false;
        const formEl = this.getSectionForm(sec);
        if (!formEl) return false;
        return this.serializeFormState(formEl) !== (this.initialSnapshots[sec] ?? '');
    },
    hasAnyDirtySection() {
        return ['clients', 'schedule', 'finance', 'assignees'].some((sec) => this.isSectionDirty(sec));
    },
    closeSectionDirect(sec) {
        const formEl = this.getSectionForm(sec);
        if (formEl) formEl.reset();
        if (sec === 'clients') this.editClients = false;
        if (sec === 'schedule') {
            this.scheduleStatus = this.initialScheduleStatus;
            this.editSchedule = false;
        }
        if (sec === 'finance') this.editFinance = false;
        if (sec === 'assignees') {
            this.showAllRolesCustom = this.initialShowAllRolesCustom;
            this.editAssignees = false;
        }
    },
    confirmCancelSection(sec) {
        if (!this.isSectionDirty(sec)) {
            this.closeSectionDirect(sec);
            return;
        }
        this.pendingCancelSection = sec;
        this.pendingTargetUrl = null;
        this.unsavedModalOpen = true;
    },
    discardSectionEdit() {
        if (this.pendingCancelSection === 'back' && this.pendingTargetUrl) {
            window.location.href = this.pendingTargetUrl;
            return;
        }
        if (this.pendingCancelSection === 'linkForm') {
            this.linkFormModalOpen = false;
            this.linkFormSelectedId = '';
        } else if (this.pendingCancelSection) {
            this.closeSectionDirect(this.pendingCancelSection);
        }
        this.pendingCancelSection = null;
        this.pendingTargetUrl = null;
        this.unsavedModalOpen = false;
    }
}" class="space-y-4 lg:space-y-0 lg:flex-1 lg:flex lg:flex-col lg:min-h-0 lg:gap-4">

    {{-- Top Bar Ringkas --}}
    <div class="flex flex-wrap items-center justify-between gap-3 lg:shrink-0">
        <a href="{{ route('bookings.psychotest') }}"
           @click="if (hasAnyDirtySection()) { $event.preventDefault(); pendingCancelSection = 'back'; pendingTargetUrl = $el.href; unsavedModalOpen = true; }"
           class="px-3.5 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep border border-[#D9C2F0] text-xs font-semibold shadow-xs transition inline-flex items-center gap-1.5 whitespace-nowrap">
            <span>← Kembali ke Layanan Psikotes</span>
        </a>

        <div class="flex flex-wrap items-center gap-3 shrink-0">
            <span class="text-xs font-medium text-slate-500 whitespace-nowrap">
                {{ $gcalStatusLabel }}
            </span>

            @if($booking->tanggal_dijadwalkan && !$user->isPsikolog())
                <form method="POST" action="{{ route('bookings.sync-gcal', $booking) }}">
                    @csrf
                    <button type="submit" class="px-3.5 py-2 rounded-lg bg-white border border-[#D9C2F0] text-black hover:text-purple-deep text-xs font-semibold shadow-xs cursor-pointer whitespace-nowrap">
                        Sync ke GCal
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- Layout Utama 2-Kolom Seimbang: Kiri Pelacakan Progres (Terkunci) · Kanan Card Pengelolaan (Scrollable) --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:flex-1 lg:min-h-0 lg:items-stretch">

        {{-- ================================================================= --}}
        {{-- KOLOM KIRI DESKTOP (7/12 - 8/12): ALUR PROGRES PENGERJAAN & KILAT --}}
        {{-- ================================================================= --}}
        <div class="lg:col-span-7 xl:col-span-8 space-y-4 lg:space-y-0 lg:flex lg:flex-col lg:gap-4 lg:h-full lg:min-h-0 order-1 lg:order-1">

            {{-- Kilat (Jika Ada Kandidat Kilat) --}}
            @if($kilatCandidates->isNotEmpty())
                <div class="glass-card rounded-2xl overflow-hidden lg:shrink-0">
                    <div class="px-5 py-3.5 bg-purple-deep/95 text-white flex items-center justify-between gap-2">
                        <h3 class="text-sm sm:text-base font-bold text-white">Kilat (Jalur Kirim Cepat)</h3>
                        <span class="text-xs text-purple-100 font-medium">{{ $kilatCandidates->count() }} Kandidat Kilat</span>
                    </div>
                    <div class="p-4 grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        @foreach($kilatCandidates as $kc)
                            <div class="bg-slate-50 border border-slate-100 rounded-xl p-3.5 flex flex-col justify-between gap-3">
                                <div class="space-y-1">
                                    <p class="text-sm font-medium text-black">{{ $kc->candidate_name }}</p>
                                    <p class="text-xs font-medium text-slate-500">
                                        Psikolog: <span class="text-black">{{ $kc->assignedPsikolog?->name ?? '-' }}</span> ·
                                        Deadline: <span class="text-black">{{ $kc->client_deadline_date ? $kc->client_deadline_date->locale('id')->isoFormat('D MMMM Y') : '-' }}</span>
                                    </p>
                                    <p class="text-xs font-medium text-slate-500">
                                        Kirim Kilat:
                                        <span class="text-black">
                                            {{ $kc->kilat_sent_at ? 'Terkirim ' . $kc->kilat_sent_at->locale('id')->isoFormat('D MMMM Y, HH:mm') : 'Belum dikirim' }}
                                        </span>
                                    </p>
                                </div>
                                @if($isAdmin)
                                    <form method="POST" action="{{ route('psychotest-bookings.candidate.kilat-sent', [$booking, $kc]) }}">
                                        @csrf
                                        <button type="submit"
                                                @if(!$kc->kilat_sent_at && !$kc->step_approval_at) disabled title="Tahap Approval Kepala Editor wajib selesai terlebih dahulu sebelum menandai Kilat terkirim" @endif
                                                class="w-full px-3.5 py-2 rounded-lg {{ $kc->kilat_sent_at ? 'bg-white border border-[#D9C2F0] text-purple-deep hover:bg-purple-50' : 'bg-purple-deep hover:bg-purple-deep/90 text-white' }} disabled:opacity-50 disabled:cursor-not-allowed text-xs font-semibold shadow-xs cursor-pointer">
                                            {{ $kc->kilat_sent_at ? 'Batalkan Kirim Kilat' : ($kc->step_approval_at ? 'Tandai Kilat Terkirim' : 'Menunggu Approval Kepala Editor') }}
                                        </button>
                                    </form>
                                @else
                                    <div class="text-xs font-medium text-slate-500">
                                        {{ $kc->kilat_sent_at ? 'Sudah ditandai terkirim oleh Admin.' : 'Menunggu konfirmasi kirim oleh Admin.' }}
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Card Utama Kiri: Pelacakan Progres Per-Kandidat --}}
            <div class="glass-card rounded-2xl overflow-hidden lg:flex-1 lg:min-h-0 lg:flex lg:flex-col">
                <div class="px-5 py-3.5 bg-purple-deep/95 text-white border-b border-purple-900/30 flex flex-wrap items-center justify-between gap-2.5 lg:shrink-0">
                    <h3 class="text-sm sm:text-base font-semibold text-white">Pelacakan Progres Per-Kandidat</h3>
                    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                        @if($totalCandidatesCount > 1 || $absentCandidatesCount > 0)
                            <span class="text-xs text-white/85 font-medium whitespace-nowrap">
                                {{ $billableCandidatesCount }}/{{ $totalCandidatesCount }} hadir{{ $absentCandidatesCount > 0 ? ' (' . $absentCandidatesCount . ' absen)' : '' }}
                            </span>
                        @endif
                        @if($isAdmin && in_array($booking->delivery_mode, ['hardcopy', 'both'], true) && $booking->status !== 'batal' && $totalCandidatesCount > 1)
                            <button type="button"
                                @click="openResiModal('{{ route('psychotest-bookings.deliver-batch', $booking) }}', 'Seluruh Kandidat Siap Kirim ({{ $readyBatchDeliveryCount }} org — 1 Resi Batch)', '', '')"
                                class="px-3.5 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep border border-white/25 text-xs font-semibold shadow-xs cursor-pointer whitespace-nowrap shrink-0">
                                Kirim Batch + Resi ({{ $readyBatchDeliveryCount }} siap)
                            </button>
                        @endif
                    </div>
                </div>

                <div class="lg:flex-1 lg:min-h-0 lg:overflow-y-auto custom-scrollbar-subtle">
                    @if(!$isSingleCandidate || !$singleCand)
                        {{-- ===================================================== --}}
                        {{-- MODE MULTI-PESERTA: STRIP KOLEKTIF + TABEL MATRIKS    --}}
                        {{-- ===================================================== --}}
                        @if($batchAssignees->isNotEmpty())
                            <div class="p-4 bg-slate-50 border-b border-slate-200 flex flex-col xl:flex-row xl:items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-purple-deep">
                                        {{ $allBatchAssigneesDone ? 'Tugas Tim Kolektif Selesai ✓' : 'Konfirmasi Tugas Kolektif Tim (Tester & Skorer)' }}
                                    </p>
                                    <p class="text-[11px] font-medium text-slate-500">Seluruh Tester &amp; Skorer wajib konfirmasi selesai sebelum tahap Skoring terbuka penuh.</p>
                                </div>
                                <div class="flex flex-wrap gap-2.5 shrink-0">
                                    @foreach($batchAssignees as $assignee)
                                        @php $canToggle = $workflowService->canUserToggleAssignee($user, $assignee); @endphp
                                        <div class="bg-white border border-slate-200 rounded-lg px-3 py-2 flex items-center gap-3">
                                            <div class="min-w-0">
                                                <span class="text-[10px] font-medium text-slate-500 block">{{ $assignee->role_label }}</span>
                                                <p class="text-xs font-medium text-black truncate">{{ $assignee->assignee_name }}</p>
                                            </div>
                                            @if($canToggle)
                                                <form method="POST" action="{{ route('psychotest-bookings.assignee.toggle', [$booking, $assignee]) }}">
                                                    @csrf
                                                    <button type="submit" class="px-2.5 py-1 rounded-lg {{ $assignee->batch_completed_at ? 'bg-white border border-[#D9C2F0] text-purple-deep' : 'bg-purple-deep text-white' }} text-[11px] font-semibold cursor-pointer whitespace-nowrap">
                                                        {{ $assignee->batch_completed_at ? 'Selesai ✓' : 'Tandai Selesai' }}
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-[11px] font-medium text-black">{{ $assignee->batch_completed_at ? 'Selesai ✓' : 'Proses' }}</span>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <div class="overflow-x-auto custom-scrollbar">
                            <table class="w-full text-[13px] font-medium">
                                <thead>
                                    <tr class="bg-slate-100 text-slate-700 font-semibold select-none border-b border-slate-200">
                                        <th class="px-4 py-3 text-left font-semibold whitespace-nowrap">Kandidat</th>
                                        <th class="px-4 py-3 text-left font-semibold whitespace-nowrap">Kehadiran</th>
                                        @if($showPsychColumn)
                                            <th class="px-4 py-3 text-left font-semibold whitespace-nowrap">Psikolog &amp; SLA</th>
                                        @endif
                                        @if($showEditorColumn)
                                            <th class="px-4 py-3 text-left font-semibold whitespace-nowrap">Editor</th>
                                        @endif
                                        @if($showClientSlaColumn)
                                            <th class="px-4 py-3 text-left font-semibold whitespace-nowrap">SLA Klien</th>
                                        @endif
                                        @foreach($orderedVisibleSteps as $hdrStep)
                                            @if($hdrStep === 'cetak' && $showSoftcopyColumn)
                                                <th class="px-3 py-3 text-center font-semibold whitespace-nowrap">Softcopy</th>
                                            @endif
                                            <th class="px-3 py-3 text-center font-semibold whitespace-nowrap">{{ $stepColumnLabels[$hdrStep] ?? ucfirst($hdrStep) }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#F3EAFB] bg-white">
                                    @forelse($booking->candidates as $cand)
                                        @php
                                            $canAttendance = $workflowService->canUserManageCandidateAttendance($user, $booking, $cand);
                                            $candApplicableSteps = $workflowService->applicableStepsForCandidate($booking, $cand);
                                            $stepTimestamps = [
                                                'psikotes' => $cand->step_psikotes_at,
                                                'skoring' => $cand->step_skoring_at,
                                                'surat_keluar' => $cand->step_surat_keluar_at,
                                                'draft_hpp' => $cand->step_draft_hpp_at,
                                                'editing' => $cand->step_editing_at,
                                                'approval' => $cand->step_approval_at,
                                                'cetak' => $cand->step_cetak_at,
                                                'kirim' => $cand->step_kirim_at,
                                            ];
                                        @endphp
                                        <tr class="hover:bg-slate-50 transition-colors">
                                            <td class="px-4 py-3 text-black text-[13px] font-medium whitespace-nowrap">
                                                {{ $cand->candidate_name }}{{ $cand->is_kilat ? ' [Kilat]' : '' }}
                                                @if($cand->target_position)
                                                    <span class="block text-[11px] text-slate-500 font-medium">{{ $cand->target_position }}</span>
                                                @endif
                                                @if($cand->client_form_id)
                                                    <span class="flex items-center gap-1.5 text-[11px] font-medium mt-0.5">
                                                        @if($cand->client_id)
                                                            <a href="{{ route('clients.show', $cand->client_id) }}" class="text-purple-deep hover:underline">Profil</a>
                                                            @if(!$user->isPsikolog())
                                                                <span class="text-slate-300">·</span>
                                                                <a href="{{ route('client-forms.pdf', $cand->client_form_id) }}" target="_blank" rel="noopener noreferrer" class="text-purple-deep hover:underline">PDF FRH</a>
                                                            @endif
                                                        @elseif(!$user->isPsikolog())
                                                            <a href="{{ route('client-forms.pdf', $cand->client_form_id) }}" target="_blank" rel="noopener noreferrer" class="text-purple-deep hover:underline">PDF FRH</a>
                                                        @else
                                                            <span class="text-slate-400">Formulir tertaut</span>
                                                        @endif
                                                    </span>
                                                @elseif($cand->client_id && $cand->isSpecialPackage())
                                                    <a href="{{ route('clients.show', $cand->client_id) }}" class="block text-[11px] text-purple-deep hover:underline font-medium mt-0.5">
                                                        Profil Klien
                                                    </a>
                                                @elseif($isAdmin && $booking->status !== 'batal')
                                                    <button type="button"
                                                        @click="openLinkFormModal('{{ route('psychotest-bookings.candidate.link-form', [$booking, $cand]) }}', '{{ addslashes($cand->candidate_name) }}')"
                                                        class="block text-[11px] text-purple-deep hover:underline font-medium mt-0.5 cursor-pointer">
                                                        + Tautkan Formulir Susulan
                                                    </button>
                                                @else
                                                    <span class="block text-[11px] text-slate-400 font-medium mt-0.5">Menunggu formulir</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 text-black text-[13px] font-medium whitespace-nowrap">
                                                @if($canAttendance)
                                                    <form method="POST" action="{{ route('psychotest-bookings.candidate.attendance', [$booking, $cand]) }}">
                                                        @csrf
                                                        <select name="attendance_status" onchange="this.form.submit()" class="px-2.5 py-1.5 rounded-lg border border-[#D9C2F0] bg-white text-xs font-medium text-black">
                                                            <option value="pending" {{ $cand->attendance_status === 'pending' ? 'selected' : '' }}>Pending</option>
                                                            <option value="hadir" {{ $cand->attendance_status === 'hadir' ? 'selected' : '' }}>Hadir</option>
                                                            <option value="absen" {{ $cand->attendance_status === 'absen' ? 'selected' : '' }}>Absen</option>
                                                        </select>
                                                    </form>
                                                @else
                                                    {{ ucfirst($cand->attendance_status) }}
                                                @endif
                                            </td>
                                            @if($showPsychColumn)
                                            <td class="px-4 py-3 text-black text-[13px] font-medium whitespace-nowrap">
                                                {{ $cand->assignedPsikolog?->name ?? '-' }}
                                                <span class="block text-[11px] {{ $cand->isPsychologistReportOverdue() ? 'text-red-600' : 'text-slate-500' }} font-medium">
                                                    @if($cand->isAbsent())
                                                        Gugur (Absen)
                                                    @elseif($cand->is_kilat && $cand->kilat_sent_at)
                                                        Terkirim (Kilat)
                                                    @elseif($cand->psychologist_deadline_date)
                                                        {{ $cand->psychologist_deadline_date->format('d/m/Y') . ($cand->isPsychologistReportOverdue() ? ' (Terlambat)' : '') }}
                                                    @else
                                                        -
                                                    @endif
                                                </span>
                                            </td>
                                            @endif
                                            @if($showEditorColumn)
                                            <td class="px-4 py-3 text-black text-[13px] font-medium whitespace-nowrap">{{ $cand->assignedEditor?->name ?? '-' }}</td>
                                            @endif
                                            @if($showClientSlaColumn)
                                            <td class="px-4 py-3 text-black text-[13px] font-medium whitespace-nowrap">
                                                {{ $cand->isAbsent() ? '-' : ($cand->client_deadline_date ? $cand->client_deadline_date->format('d/m/Y') : '-') }}
                                            </td>
                                            @endif

                                            @foreach($orderedVisibleSteps as $stepKey)
                                                @php
                                                    $isStepApplicable = in_array($stepKey, $candApplicableSteps, true);
                                                    $stepAt = $stepTimestamps[$stepKey] ?? null;
                                                @endphp
                                                @if($stepKey === 'cetak' && $showSoftcopyColumn)
                                                    <td class="px-3 py-3 text-center whitespace-nowrap">
                                                        @if($cand->isAbsent() || !in_array('kirim', $candApplicableSteps, true))
                                                            <span class="text-slate-400 text-xs font-medium">-</span>
                                                        @elseif($isAdmin)
                                                            @php
                                                                $softcopyDone = !is_null($cand->softcopy_sent_at);
                                                                $softcopyAllowed = $softcopyDone || ($booking->status !== 'batal' && !is_null($cand->step_approval_at));
                                                                $softcopyTitle = $softcopyAllowed
                                                                    ? 'Tandai jika Softcopy sudah dikirim via email setelah Approval (tanggal kirim final tetap mengikuti Hardcopy + Invoice)'
                                                                    : 'Tahap Approval Admin (Kepala Editor) wajib diselesaikan terlebih dahulu sebelum mengirim Softcopy ke perusahaan.';
                                                            @endphp
                                                            @if($softcopyAllowed)
                                                                <form method="POST" action="{{ route('psychotest-bookings.candidate.softcopy-sent', [$booking, $cand]) }}">
                                                                    @csrf
                                                                    <button type="submit" class="px-3 py-1 rounded-lg {{ $softcopyDone ? 'bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold' : 'bg-purple-deep/10 hover:bg-purple-deep border border-purple-deep/35 text-purple-deep hover:text-white font-semibold' }} text-xs transition cursor-pointer" title="{{ $softcopyTitle }}">
                                                                        {{ $softcopyDone ? '✓' : 'Tandai' }}
                                                                    </button>
                                                                </form>
                                                            @else
                                                                <button type="button" disabled title="{{ $softcopyTitle }}" class="px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200 text-slate-400 opacity-75 text-[11px] font-medium cursor-not-allowed inline-flex items-center gap-1">
                                                                    <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                                                    <span>Terkunci</span>
                                                                </button>
                                                            @endif
                                                        @else
                                                            <span class="text-[13px] font-medium text-black">{{ $cand->softcopy_sent_at ? '✓' : '-' }}</span>
                                                        @endif
                                                    </td>
                                                @endif
                                                <td class="px-3 py-3 text-center whitespace-nowrap">
                                                    @if($cand->isAbsent() && $stepKey !== 'psikotes')
                                                        <span class="text-slate-400 text-xs font-medium">-</span>
                                                    @elseif(!$isStepApplicable)
                                                        <span class="text-slate-400 text-xs font-medium">-</span>
                                                    @else
                                                        @php
                                                            $canStep = $workflowService->canUserToggleCandidateStep($user, $booking, $cand, $stepKey);
                                                            $isDone = !is_null($stepAt);
                                                            if ($canStep && !$isDone) {
                                                                [$stepAllowed, $stepBlockReason] = $workflowService->validateStepTransition(
                                                                    $booking,
                                                                    $cand,
                                                                    $stepKey,
                                                                    ['resi_date' => now()->toDateString()]
                                                                );
                                                            } else {
                                                                $stepAllowed = true;
                                                                $stepBlockReason = null;
                                                            }
                                                        @endphp
                                                        @if($stepKey === 'kirim' && in_array($booking->delivery_mode, ['hardcopy', 'both'], true) && !$isDone && $canStep)
                                                            @if($stepAllowed)
                                                                <button type="button"
                                                                    @click="openResiModal('{{ route('psychotest-bookings.candidate.step', [$booking, $cand]) }}', '{{ addslashes($cand->candidate_name) }}', '{{ $cand->resi_date ? $cand->resi_date->format('Y-m-d') : '' }}', '{{ addslashes($cand->resi_number ?? '') }}')"
                                                                    class="px-3 py-1 rounded-lg bg-purple-deep/10 hover:bg-purple-deep border border-purple-deep/35 text-purple-deep hover:text-white text-xs font-semibold transition cursor-pointer">
                                                                    Kirim + Resi
                                                                </button>
                                                            @else
                                                                <button type="button" disabled title="{{ $stepBlockReason }}"
                                                                    class="px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200 text-slate-400 opacity-75 text-[11px] font-medium cursor-not-allowed inline-flex items-center gap-1">
                                                                    <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                                                    <span>Kirim + Resi</span>
                                                                </button>
                                                            @endif
                                                        @elseif($canStep)
                                                            @if($isDone || $stepAllowed)
                                                                <form method="POST" action="{{ route('psychotest-bookings.candidate.step', [$booking, $cand]) }}">
                                                                    @csrf
                                                                    <input type="hidden" name="step" value="{{ $stepKey }}">
                                                                    <button type="submit" title="{{ $isDone ? 'Klik untuk membatalkan status selesai' : 'Klik untuk menandai tahap ' . ($stepColumnLabels[$stepKey] ?? ucfirst($stepKey)) . ' selesai' }}"
                                                                        class="px-3 py-1 rounded-lg {{ $isDone ? 'bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold' : 'bg-purple-deep/10 hover:bg-purple-deep border border-purple-deep/35 text-purple-deep hover:text-white font-semibold' }} text-xs transition cursor-pointer">
                                                                        {{ $isDone ? '✓' : 'Tandai' }}
                                                                    </button>
                                                                </form>
                                                            @else
                                                                <button type="button" disabled title="{{ $stepBlockReason }}"
                                                                    class="px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200 text-slate-400 opacity-75 text-[11px] font-medium cursor-not-allowed inline-flex items-center gap-1">
                                                                    <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                                                    <span>Terkunci</span>
                                                                </button>
                                                            @endif
                                                        @else
                                                            <span class="text-[13px] font-medium text-black">{{ $isDone ? '✓' : '-' }}</span>
                                                        @endif
                                                        @if($stepKey === 'kirim' && $isDone)
                                                            @php
                                                                $deliveryDateText = $cand->resi_date
                                                                    ? $cand->resi_date->format('d/m/Y')
                                                                    : ($cand->step_kirim_at ? $cand->step_kirim_at->format('d/m/Y') : '');
                                                                $deliveryMetaText = trim($deliveryDateText . ($cand->resi_number ? ' · ' . $cand->resi_number : ''), ' ·');
                                                            @endphp
                                                            @if($deliveryMetaText !== '')
                                                                <span class="block text-[10px] text-slate-500 font-medium mt-0.5">{{ $deliveryMetaText }}</span>
                                                            @endif
                                                        @endif
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="{{ $totalChecklistColspan }}" class="px-6 py-8 text-center text-slate-400 text-xs font-medium">Belum ada kandidat tercatat pada booking ini.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    @else
                        {{-- ===================================================== --}}
                        {{-- MODE 1 PESERTA: CHECKLIST STEPPER BERNOMOR (① -> ⑧)  --}}
                        {{-- ===================================================== --}}
                        @php
                            $canAttendance = $workflowService->canUserManageCandidateAttendance($user, $booking, $singleCand);
                            $candApplicableSteps = $workflowService->applicableStepsForCandidate($booking, $singleCand);
                            $stepTimestamps = [
                                'psikotes' => $singleCand->step_psikotes_at,
                                'skoring' => $singleCand->step_skoring_at,
                                'surat_keluar' => $singleCand->step_surat_keluar_at,
                                'draft_hpp' => $singleCand->step_draft_hpp_at,
                                'editing' => $singleCand->step_editing_at,
                                'approval' => $singleCand->step_approval_at,
                                'cetak' => $singleCand->step_cetak_at,
                                'kirim' => $singleCand->step_kirim_at,
                            ];

                            $stepperItems = [];
                            foreach ($orderedVisibleSteps as $sk) {
                                if ($sk === 'cetak' && $showSoftcopyColumn) {
                                    $stepperItems[] = 'softcopy';
                                }
                                $stepperItems[] = $sk;
                            }
                            $stepOrderNumber = 1;
                        @endphp

                        {{-- Daftar Langkah Pengerjaan Berurutan (Diawali Kehadiran Peserta) --}}
                        <div class="p-4 sm:p-5 space-y-2.5">
                            @php
                                $attStepNum = $stepOrderNumber++;
                                $attStatus = $singleCand->attendance_status ?: 'pending';
                                $attIsHadir = ($attStatus === 'hadir');
                                $attIsAbsen = ($attStatus === 'absen');
                            @endphp
                            <div class="rounded-xl border px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 transition {{ !$attIsHadir && !$attIsAbsen ? 'bg-purple-50/50 border-purple-deep/30' : ($attIsHadir ? 'bg-white border-slate-200' : 'bg-slate-50 border-slate-200') }}">
                                <div class="flex items-start sm:items-center gap-3 min-w-0">
                                    <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold shrink-0 {{ $attIsAbsen ? 'bg-slate-200 text-slate-600' : 'bg-purple-deep text-white' }}">
                                        {{ $attIsHadir ? '✓' : ($attIsAbsen ? '×' : $attStepNum) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-sm font-medium text-black">Kehadiran Peserta</p>
                                        <p class="text-xs font-medium text-slate-500">
                                            @if($attIsHadir)
                                                Peserta tercatat Hadir — seluruh tahap pengerjaan dan penagihan aktif.
                                            @elseif($attIsAbsen)
                                                Peserta berstatus Absen — tahap lanjutan dilewati dan tidak ditagihkan.
                                            @else
                                                Konfirmasi kehadiran peserta (Hadir / Absen) pada pelaksanaan psikotes.
                                            @endif
                                        </p>
                                    </div>
                                </div>

                                <div class="pl-10 sm:pl-0 shrink-0">
                                    @if($canAttendance)
                                        <form method="POST" action="{{ route('psychotest-bookings.candidate.attendance', [$booking, $singleCand]) }}">
                                            @csrf
                                            <select name="attendance_status" onchange="this.form.submit()" class="px-3.5 py-1.5 h-[36px] rounded-lg border border-[#D9C2F0] bg-white text-xs font-semibold text-black cursor-pointer">
                                                <option value="pending" {{ $attStatus === 'pending' ? 'selected' : '' }}>Pending</option>
                                                <option value="hadir" {{ $attStatus === 'hadir' ? 'selected' : '' }}>Hadir</option>
                                                <option value="absen" {{ $attStatus === 'absen' ? 'selected' : '' }}>Absen</option>
                                            </select>
                                        </form>
                                    @else
                                        <span class="text-xs font-medium text-black">{{ ucfirst($attStatus) }}</span>
                                    @endif
                                </div>
                            </div>

                            {{-- Langkah Kolektif (Jika ada Tester / Skorer Kolektif) --}}
                            @if($batchAssignees->isNotEmpty())
                                @php
                                    $stepNum = $stepOrderNumber++;
                                @endphp
                                <div class="rounded-xl border {{ $allBatchAssigneesDone ? 'bg-white border-slate-200' : 'bg-purple-50/50 border-purple-deep/30' }} p-3.5 sm:px-4 sm:py-3.5 space-y-3">
                                    <div class="flex items-start gap-3">
                                        <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold shrink-0 bg-purple-deep text-white">
                                            {{ $allBatchAssigneesDone ? '✓' : $stepNum }}
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p class="text-sm font-medium text-black">Konfirmasi Tugas Tim Kolektif (Tester &amp; Skorer)</p>
                                            <p class="text-xs font-medium text-slate-500 mt-0.5">
                                                {{ $allBatchAssigneesDone
                                                    ? 'Seluruh Tester & Skorer telah selesai — tahap Skoring di bawah sudah terbuka.'
                                                    : 'Klik "Tandai Selesai" pada masing-masing peran di bawah agar tahap Skoring terbuka.' }}
                                            </p>
                                        </div>
                                    </div>

                                    <div class="pl-10 flex flex-wrap gap-2.5">
                                        @foreach($batchAssignees as $assignee)
                                            @php $canToggle = $workflowService->canUserToggleAssignee($user, $assignee); @endphp
                                            <div class="flex-1 min-w-[230px] bg-slate-50 border border-slate-200 rounded-lg px-3.5 py-2.5 flex items-center justify-between gap-3">
                                                <div class="min-w-0">
                                                    <span class="text-[11px] font-medium text-slate-500 block">{{ $assignee->role_label }}</span>
                                                    <p class="text-sm font-medium text-black truncate">{{ $assignee->assignee_name }}</p>
                                                    <p class="text-[11px] font-medium text-slate-500">
                                                        {{ $assignee->batch_completed_at ? 'Selesai ' . $assignee->batch_completed_at->locale('id')->isoFormat('D MMMM Y, HH:mm') : 'Menunggu konfirmasi' }}
                                                    </p>
                                                </div>
                                                @if($canToggle)
                                                    <form method="POST" action="{{ route('psychotest-bookings.assignee.toggle', [$booking, $assignee]) }}">
                                                        @csrf
                                                        <button type="submit" class="px-3 py-1.5 rounded-lg {{ $assignee->batch_completed_at ? 'bg-white border border-[#D9C2F0] text-purple-deep hover:bg-purple-50' : 'bg-purple-deep hover:bg-purple-deep/90 text-white' }} text-xs font-semibold shadow-xs cursor-pointer whitespace-nowrap">
                                                            {{ $assignee->batch_completed_at ? 'Selesai ✓' : 'Tandai Selesai' }}
                                                        </button>
                                                    </form>
                                                @else
                                                    <span class="text-xs font-medium text-black">{{ $assignee->batch_completed_at ? 'Selesai ✓' : 'Proses' }}</span>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            {{-- Langkah Berikutnya: Tahapan Berurutan Per-Kandidat --}}
                            @foreach($stepperItems as $itemKey)
                                @php
                                    $stepNum = $stepOrderNumber++;
                                    $isSoftcopyStep = ($itemKey === 'softcopy');
                                    $stepLabel = $isSoftcopyStep ? 'Softcopy' : ($stepColumnLabels[$itemKey] ?? ucfirst($itemKey));
                                    $isAbsentBlocked = $singleCand->isAbsent() && ($isSoftcopyStep || $itemKey !== 'psikotes');

                                    if ($isSoftcopyStep) {
                                        $isStepApplicable = in_array('kirim', $candApplicableSteps, true);
                                        $isDone = !is_null($singleCand->softcopy_sent_at);
                                        $stepAt = $singleCand->softcopy_sent_at;
                                        $canStep = $isAdmin && !$isAbsentBlocked && $isStepApplicable;
                                        $stepAllowed = $isDone || ($booking->status !== 'batal' && !is_null($singleCand->step_approval_at));
                                        $stepBlockReason = $stepAllowed
                                            ? 'Tandai jika Softcopy sudah dikirim via email setelah Approval (tanggal kirim final tetap mengikuti Hardcopy + Invoice)'
                                            : 'Tahap Approval Admin (Kepala Editor) wajib diselesaikan terlebih dahulu sebelum mengirim Softcopy ke perusahaan.';
                                    } else {
                                        $isStepApplicable = in_array($itemKey, $candApplicableSteps, true);
                                        $stepAt = $stepTimestamps[$itemKey] ?? null;
                                        $isDone = !is_null($stepAt);
                                        $canStep = !$isAbsentBlocked && $isStepApplicable && $workflowService->canUserToggleCandidateStep($user, $booking, $singleCand, $itemKey);
                                        if ($canStep && !$isDone) {
                                            [$stepAllowed, $stepBlockReason] = $workflowService->validateStepTransition(
                                                $booking,
                                                $singleCand,
                                                $itemKey,
                                                ['resi_date' => now()->toDateString()]
                                            );
                                        } else {
                                            $stepAllowed = true;
                                            $stepBlockReason = null;
                                        }
                                    }

                                    $isNextActive = !$isDone && !$isAbsentBlocked && $isStepApplicable && $canStep && $stepAllowed;
                                    $stepPicHint = match($itemKey) {
                                        'psikotes' => 'Pelaksanaan psikotes' . ($batchAssignees->where('role_type', 'tester')->isNotEmpty() ? ' · Tester: ' . $batchAssignees->where('role_type', 'tester')->pluck('assignee_name')->join(', ') : ''),
                                        'skoring' => 'Skorer Manual: ' . $booking->formatAssigneeSummary('skorer_manual'),
                                        'surat_keluar' => 'Administrasi surat pengantar UC PSC (Admin / Staff)',
                                        'draft_hpp' => 'Penyusunan draf laporan HPP' . ($singleCand->assignedPsikolog ? ' · Psikolog: ' . $singleCand->assignedPsikolog->name : ''),
                                        'editing' => 'Editor: ' . ($singleCand->assignedEditor?->name ?? '-'),
                                        'approval' => 'Verifikasi & persetujuan Kepala Editor (Admin)',
                                        'softcopy' => 'Pengiriman file digital (PDF) via email ke klien/perusahaan',
                                        'cetak' => 'Pencetakan laporan fisik (Hardcopy) & penyiapan invoice',
                                        'kirim' => in_array($booking->delivery_mode, ['hardcopy', 'both'], true)
                                            ? 'Pengiriman fisik Hardcopy (+ Resi) / pengambilan di kantor UC PSC'
                                            : 'Pengiriman hasil final laporan psikotes ke klien/perusahaan',
                                        default => '',
                                    };
                                @endphp
                                @if($isStepApplicable)
                                    <div class="rounded-xl border px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 transition {{ $isNextActive ? 'bg-purple-50/50 border-purple-deep/30' : ($isDone ? 'bg-white border-slate-200' : 'bg-slate-50/70 border-slate-200/80') }}">
                                        <div class="flex items-start sm:items-center gap-3 min-w-0">
                                            <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold shrink-0 {{ $isDone || $isNextActive ? 'bg-purple-deep text-white' : 'bg-slate-200 text-slate-500' }}">
                                                {{ $isDone ? '✓' : $stepNum }}
                                            </div>
                                            <div class="min-w-0">
                                                <p class="text-sm font-medium text-black">{{ $stepLabel }}</p>
                                                @if($isAbsentBlocked)
                                                    <p class="text-xs font-medium text-slate-400">Dilewati (peserta berstatus Absen)</p>
                                                @elseif($isDone && $stepAt)
                                                    <p class="text-xs font-medium text-slate-500">
                                                        Selesai pada {{ \Carbon\Carbon::parse($stepAt)->locale('id')->isoFormat('D MMMM Y, HH:mm') }}
                                                        @if($itemKey === 'kirim' && ($singleCand->resi_date || $singleCand->resi_number))
                                                            · {{ trim(($singleCand->resi_date ? $singleCand->resi_date->format('d/m/Y') : '') . ($singleCand->resi_number ? ' · ' . $singleCand->resi_number : ''), ' ·') }}
                                                        @endif
                                                    </p>
                                                @elseif(!$stepAllowed && $stepBlockReason)
                                                    <p class="text-xs font-medium text-slate-500">{{ $stepBlockReason }}</p>
                                                @else
                                                    <p class="text-xs font-medium text-slate-500">{{ $stepPicHint }}</p>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="pl-10 sm:pl-0 shrink-0">
                                            @if($isAbsentBlocked)
                                                <span class="text-xs font-medium text-slate-400">-</span>
                                            @elseif($isSoftcopyStep)
                                                @if($canStep)
                                                    @if($stepAllowed)
                                                        <form method="POST" action="{{ route('psychotest-bookings.candidate.softcopy-sent', [$booking, $singleCand]) }}">
                                                            @csrf
                                                            <button type="submit" title="{{ $stepBlockReason }}"
                                                                class="px-3.5 py-1.5 rounded-lg {{ $isDone ? 'bg-white border border-[#D9C2F0] text-purple-deep hover:bg-purple-50' : 'bg-purple-deep hover:bg-purple-deep/90 text-white' }} text-xs font-semibold shadow-xs cursor-pointer whitespace-nowrap">
                                                                {{ $isDone ? 'Selesai ✓' : 'Tandai Selesai' }}
                                                            </button>
                                                        </form>
                                                    @else
                                                        <button type="button" disabled title="{{ $stepBlockReason }}"
                                                            class="px-3 py-1.5 rounded-lg bg-slate-100 border border-slate-200 text-slate-400 opacity-80 text-xs font-medium cursor-not-allowed inline-flex items-center gap-1.5 whitespace-nowrap">
                                                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                                            <span>Terkunci</span>
                                                        </button>
                                                    @endif
                                                @else
                                                    <span class="text-xs font-medium text-black">{{ $isDone ? 'Selesai ✓' : 'Belum selesai' }}</span>
                                                @endif
                                            @elseif($itemKey === 'kirim' && in_array($booking->delivery_mode, ['hardcopy', 'both'], true) && !$isDone && $canStep)
                                                @if($stepAllowed)
                                                    <button type="button"
                                                        @click="openResiModal('{{ route('psychotest-bookings.candidate.step', [$booking, $singleCand]) }}', '{{ addslashes($singleCand->candidate_name) }}', '{{ $singleCand->resi_date ? $singleCand->resi_date->format('Y-m-d') : '' }}', '{{ addslashes($singleCand->resi_number ?? '') }}')"
                                                        class="px-3.5 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold shadow-xs cursor-pointer whitespace-nowrap">
                                                        Kirim + Resi
                                                    </button>
                                                @else
                                                    <button type="button" disabled title="{{ $stepBlockReason }}"
                                                        class="px-3 py-1.5 rounded-lg bg-slate-100 border border-slate-200 text-slate-400 opacity-80 text-xs font-medium cursor-not-allowed inline-flex items-center gap-1.5 whitespace-nowrap">
                                                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                                        <span>Kirim + Resi</span>
                                                    </button>
                                                @endif
                                            @elseif($canStep)
                                                @if($isDone || $stepAllowed)
                                                    <form method="POST" action="{{ route('psychotest-bookings.candidate.step', [$booking, $singleCand]) }}">
                                                        @csrf
                                                        <input type="hidden" name="step" value="{{ $itemKey }}">
                                                        <button type="submit" title="{{ $isDone ? 'Klik untuk membatalkan status selesai' : 'Klik untuk menandai tahap ' . $stepLabel . ' selesai' }}"
                                                            class="px-3.5 py-1.5 rounded-lg {{ $isDone ? 'bg-white border border-[#D9C2F0] text-purple-deep hover:bg-purple-50' : 'bg-purple-deep hover:bg-purple-deep/90 text-white' }} text-xs font-semibold shadow-xs cursor-pointer whitespace-nowrap">
                                                            {{ $isDone ? 'Selesai ✓' : 'Tandai Selesai' }}
                                                        </button>
                                                    </form>
                                                @else
                                                    <button type="button" disabled title="{{ $stepBlockReason }}"
                                                        class="px-3 py-1.5 rounded-lg bg-slate-100 border border-slate-200 text-slate-400 opacity-80 text-xs font-medium cursor-not-allowed inline-flex items-center gap-1.5 whitespace-nowrap">
                                                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                                        <span>Terkunci</span>
                                                    </button>
                                                @endif
                                            @else
                                                <span class="text-xs font-medium text-black">{{ $isDone ? 'Selesai ✓' : 'Belum selesai' }}</span>
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- ================================================================= --}}
        {{-- KOLOM KANAN DESKTOP (5/12 - 4/12): SLA, KLIEN, JADWAL, PAKET & TIM --}}
        {{-- ================================================================= --}}
        <div class="lg:col-span-5 xl:col-span-4 space-y-4 order-2 lg:order-2 lg:h-full lg:min-h-0 lg:overflow-y-auto custom-scrollbar-subtle lg:pr-1.5 lg:pb-2">

            {{-- Card 0: Batas Kirim & SLA (Disembunyikan untuk Konseling Psikotes tanpa SLA baku) --}}
            @if($showClientSlaColumn)
                @php
                    $slaTrackedCandidates = $booking->candidates->filter(fn ($c) => $c->workflowProfile() !== 'skorer_only' && !$c->isAbsent());
                    $openSlaCandidates = $slaTrackedCandidates->filter(fn ($c) => !$c->isCompletedForDelivery());
                    $targetClientCand = $openSlaCandidates->filter(fn ($c) => !is_null($c->client_deadline_date))->sortBy('client_deadline_date')->first()
                        ?? $slaTrackedCandidates->filter(fn ($c) => !is_null($c->client_deadline_date))->sortBy('client_deadline_date')->first();
                    $clientDeadlineDate = $targetClientCand?->client_deadline_date;
                    $allSlaDelivered = $slaTrackedCandidates->isNotEmpty() && $openSlaCandidates->isEmpty();
                    $hasAnyClientOverdue = $openSlaCandidates->contains(fn ($c) => $c->client_deadline_date && $c->client_deadline_date->lt(today()));
                    $hasAnyPsychOverdue = $showPsychColumn && $openSlaCandidates->contains(fn ($c) => $c->isPsychologistReportOverdue());
                    $isOverdueSlaCard = $hasAnyClientOverdue || $hasAnyPsychOverdue;
                    $daysLeft = $clientDeadlineDate ? today()->diffInDays($clientDeadlineDate->copy()->startOfDay(), false) : null;
                    $isUrgentSoon = !$allSlaDelivered && !$isOverdueSlaCard && (($daysLeft !== null && $daysLeft <= 1) || $openSlaCandidates->contains(fn ($c) => (bool) $c->is_kilat));

                    if ($allSlaDelivered) {
                        $slaHeaderClass = 'bg-emerald-600 text-white';
                        $slaStatusBadge = 'Sudah Terkirim';
                    } elseif ($isOverdueSlaCard) {
                        $slaHeaderClass = 'bg-red-600 text-white';
                        $slaStatusBadge = ($daysLeft !== null && $daysLeft < 0) ? 'Terlambat ' . abs($daysLeft) . ' Hari' : 'Terlambat SLA';
                    } elseif ($isUrgentSoon) {
                        $slaHeaderClass = 'bg-orange text-white';
                        $slaStatusBadge = $daysLeft === 0 ? 'Batas Hari Ini' : ($daysLeft === 1 ? 'Besok (H-1)' : 'Kilat');
                    } else {
                        $slaHeaderClass = 'bg-purple-deep/95 text-white';
                        $slaStatusBadge = $daysLeft !== null ? 'Sisa ' . $daysLeft . ' Hari' : 'Terjadwal';
                    }

                    $slaKilatCount = $slaTrackedCandidates->where('is_kilat', true)->count();
                    $slaRegulerCount = $slaTrackedCandidates->where('is_kilat', false)->count();
                    $isMixedBatch = $slaKilatCount > 0 && $slaRegulerCount > 0;
                    $buildSlaRow = function (string $label, string $hint, $groupCandidates) {
                        $openGroup = $groupCandidates->filter(fn ($c) => !$c->isCompletedForDelivery());
                        $allDone = $groupCandidates->isNotEmpty() && $openGroup->isEmpty();
                        $target = $openGroup->filter(fn ($c) => !is_null($c->client_deadline_date))->sortBy('client_deadline_date')->first()
                            ?? $groupCandidates->filter(fn ($c) => !is_null($c->client_deadline_date))->sortBy('client_deadline_date')->first();
                        $dl = $target?->client_deadline_date;
                        $diff = $dl ? today()->diffInDays($dl->copy()->startOfDay(), false) : null;
                        $isOverdue = $openGroup->contains(fn ($c) => $c->client_deadline_date && $c->client_deadline_date->lt(today()));
                        return compact('label', 'hint', 'dl', 'diff', 'allDone', 'isOverdue');
                    };
                    $clientSlaRows = $isMixedBatch
                        ? [
                            $buildSlaRow(
                                "Batas Kirim Kilat ({$slaKilatCount} Peserta)",
                                'Jalur Kilat — maksimal 1 hari kerja sejak tanggal pelaksanaan.',
                                $slaTrackedCandidates->where('is_kilat', true)
                            ),
                            $buildSlaRow(
                                "Batas Kirim Reguler ({$slaRegulerCount} Peserta)",
                                'Jalur Reguler — maksimal 5 hari kerja sejak tanggal pelaksanaan.',
                                $slaTrackedCandidates->where('is_kilat', false)
                            ),
                        ]
                        : [
                            $buildSlaRow(
                                'Batas Kirim Hasil ke Klien (SLA Klien)',
                                ($targetClientCand?->is_kilat)
                                    ? 'Jalur Kilat — laporan wajib dikirim maksimal 1 hari kerja sejak tanggal pelaksanaan.'
                                    : 'Jalur Reguler — laporan wajib dikirim maksimal 5 hari kerja sejak tanggal pelaksanaan.',
                                $slaTrackedCandidates
                            ),
                        ];
                    $targetPsychCand = $showPsychColumn
                        ? ($openSlaCandidates->filter(fn ($c) => !is_null($c->psychologist_deadline_date) && is_null($c->step_draft_hpp_at))->sortBy('psychologist_deadline_date')->first()
                            ?? $slaTrackedCandidates->filter(fn ($c) => !is_null($c->psychologist_deadline_date))->sortBy('psychologist_deadline_date')->first())
                        : null;
                @endphp
                <div class="glass-card rounded-2xl overflow-hidden">
                    <div class="px-5 py-3.5 {{ $slaHeaderClass }} flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="shrink-0"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                            <h3 class="text-sm sm:text-base font-semibold truncate">Batas Kirim &amp; SLA</h3>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-lg bg-white/20 text-white text-xs font-semibold whitespace-nowrap shrink-0">
                            {{ $slaStatusBadge }}
                        </span>
                    </div>
                    <div class="p-4 sm:p-5 space-y-3">
                        @foreach($clientSlaRows as $slaRow)
                            <div>
                                <span class="text-xs font-medium text-slate-500 mb-1 block">{{ $slaRow['label'] }}</span>
                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center justify-between gap-2">
                                    <span class="text-sm font-medium text-black">
                                        {{ $slaTrackedCandidates->isEmpty() && $absentCandidatesCount > 0 ? 'Gugur (Seluruh Peserta Absen)' : ($slaRow['dl'] ? $slaRow['dl']->locale('id')->isoFormat('D MMMM Y') : '-') }}
                                    </span>
                                    @if($slaRow['allDone'])
                                        <span class="text-xs font-medium text-emerald-700 whitespace-nowrap">Sudah Terkirim</span>
                                    @elseif($slaRow['dl'])
                                        <span class="text-xs font-medium {{ $slaRow['isOverdue'] ? 'text-red-600' : 'text-slate-500' }} whitespace-nowrap">
                                            {{ $slaRow['diff'] < 0 ? 'Lewat ' . abs($slaRow['diff']) . ' hari' : ($slaRow['diff'] === 0 ? 'Hari ini' : $slaRow['diff'] . ' hari lagi') }}
                                        </span>
                                    @endif
                                </div>
                                <p class="text-[11px] font-medium text-slate-500 mt-1">{{ $slaRow['hint'] }}</p>
                            </div>
                        @endforeach

                        @if($showPsychColumn)
                            <div>
                                <span class="text-xs font-medium text-slate-500 mb-1 block">Deadline Draft HPP (SLA Psikolog)</span>
                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center justify-between gap-2">
                                    <span class="text-sm font-medium text-black">
                                        {{ $slaTrackedCandidates->isEmpty() && $absentCandidatesCount > 0 ? 'Gugur (Absen)' : ($targetPsychCand?->psychologist_deadline_date ? $targetPsychCand->psychologist_deadline_date->locale('id')->isoFormat('D MMMM Y') : '-') }}
                                    </span>
                                    @if($targetPsychCand?->step_draft_hpp_at)
                                        <span class="text-xs font-medium text-emerald-700 whitespace-nowrap">Draft HPP Selesai</span>
                                    @elseif($hasAnyPsychOverdue)
                                        <span class="text-xs font-medium text-red-600 whitespace-nowrap">Terlambat</span>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            {{-- Card 1: Informasi Klien & Peserta (Card Tersendiri) --}}
            <div class="glass-card rounded-2xl overflow-hidden">
                <div class="px-5 py-3.5 bg-purple-deep/95 flex items-center justify-between text-white">
                    <h3 class="text-sm sm:text-base font-semibold">Klien &amp; Peserta</h3>
                    <div class="flex items-center gap-2">
                        @if($totalCandidatesCount > 1)
                            <span class="text-xs font-medium text-white/85">{{ $totalCandidatesCount }} Orang</span>
                        @endif
                        @if($isAdmin)
                            <button type="button" x-show="!editClients" @click="startEditSection('clients')" class="px-3 py-1 rounded-lg bg-white/15 hover:bg-white/25 text-white text-xs font-semibold cursor-pointer">Ubah</button>
                        @endif
                    </div>
                </div>
                <div class="p-4 sm:p-5">
                    <div x-show="!editClients" class="grid grid-cols-1 gap-3.5">
                        @if($booking->company)
                            <div>
                                <span class="text-xs font-medium text-slate-500 mb-1 block">Perusahaan</span>
                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">{{ $booking->company->name }}</div>
                            </div>
                        @endif

                        @if($showPicRow)
                            <div>
                                <span class="text-xs font-medium text-slate-500 mb-1 block">Nama PIC</span>
                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">{{ $picDisplay }}</div>
                            </div>
                        @endif

                        <div>
                            <div class="hidden sm:grid sm:grid-cols-[minmax(0,1fr)_88px] gap-2.5 mb-1">
                                <span class="text-xs font-medium text-slate-500 block">
                                    {{ $totalCandidatesCount > 1 ? 'Daftar Peserta (' . $totalCandidatesCount . ' Orang)' : 'Nama Klien / Peserta' }}
                                </span>
                                <span class="text-xs font-medium text-slate-500 block">Prioritas</span>
                            </div>
                            <div class="space-y-2 {{ $totalCandidatesCount > 6 ? 'max-h-72 overflow-y-auto custom-scrollbar pr-1' : '' }}">
                                @forelse($booking->candidates as $candItem)
                                    <div class="grid grid-cols-1 sm:grid-cols-[minmax(0,1fr)_88px] gap-2.5 items-center">
                                        <div class="min-w-0">
                                            <span class="sm:hidden text-xs font-medium text-slate-500 mb-1 block">
                                                {{ $totalCandidatesCount > 1 ? 'Peserta #' . $loop->iteration : 'Nama Klien / Peserta' }}
                                            </span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                {{ $totalCandidatesCount > 1 ? $loop->iteration . '. ' . $candItem->candidate_name : $candItem->candidate_name }}
                                            </div>
                                        </div>
                                        <div class="min-w-0">
                                            <span class="sm:hidden text-xs font-medium text-slate-500 mb-1 block">Prioritas</span>
                                            <div class="w-full px-3 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center justify-center text-sm font-medium text-black whitespace-nowrap">
                                                {{ $candItem->is_kilat ? 'Kilat' : 'Reguler' }}
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <div class="grid grid-cols-1 sm:grid-cols-[minmax(0,1fr)_88px] gap-2.5 items-center">
                                        <div class="min-w-0 px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">{{ $clientDisplay }}</div>
                                        <div class="w-full px-3 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center justify-center text-sm font-medium text-black whitespace-nowrap">Reguler</div>
                                    </div>
                                @endforelse
                            </div>
                        </div>

                        @if($isSingleCandidate && $singleCand)
                            @if($singleCand->target_position)
                                <div>
                                    <span class="text-xs font-medium text-slate-500 mb-1 block">Posisi / Jabatan</span>
                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                        {{ $singleCand->target_position }}
                                    </div>
                                </div>
                            @endif

                            @if($singleCand->client_form_id || ($singleCand->client_id && $singleCand->isSpecialPackage()) || ($isAdmin && $booking->status !== 'batal'))
                                <div class="flex flex-wrap items-center gap-2 pt-0.5">
                                    @if($singleCand->client_form_id)
                                        @if($singleCand->client_id)
                                            <a href="{{ route('clients.show', $singleCand->client_id) }}"
                                               class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep border border-[#D9C2F0] text-xs font-semibold shadow-xs transition">
                                                Profil Klien
                                            </a>
                                        @endif
                                        @if(!$user->isPsikolog())
                                            <a href="{{ route('client-forms.pdf', $singleCand->client_form_id) }}" target="_blank" rel="noopener noreferrer"
                                               class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep border border-[#D9C2F0] text-xs font-semibold shadow-xs transition">
                                                PDF FRH
                                            </a>
                                        @endif
                                    @elseif($singleCand->client_id && $singleCand->isSpecialPackage())
                                        <a href="{{ route('clients.show', $singleCand->client_id) }}"
                                           class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep border border-[#D9C2F0] text-xs font-semibold shadow-xs transition">
                                            Profil Klien
                                        </a>
                                    @elseif($isAdmin && $booking->status !== 'batal')
                                        <button type="button"
                                            @click="openLinkFormModal('{{ route('psychotest-bookings.candidate.link-form', [$booking, $singleCand]) }}', '{{ addslashes($singleCand->candidate_name) }}')"
                                            class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep border border-[#D9C2F0] text-xs font-semibold shadow-xs transition cursor-pointer">
                                            + Tautkan Formulir Susulan
                                        </button>
                                    @endif
                                </div>
                            @endif
                        @endif
                    </div>

                    @if($isAdmin)
                        <form x-ref="formClients" x-show="editClients" x-cloak method="POST" action="{{ route('psychotest-bookings.update-meta', $booking) }}" class="space-y-3.5">
                            @csrf @method('PUT')
                            <input type="hidden" name="section" value="clients">
                            <div class="grid grid-cols-1 gap-3.5">
                                @if($booking->company)
                                    <div>
                                        <span class="text-xs font-medium text-slate-500 mb-1 block">Perusahaan</span>
                                        <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">{{ $booking->company->name }}</div>
                                    </div>
                                @endif

                                @if($showPicRow)
                                    <div>
                                        <span class="text-xs font-medium text-slate-500 mb-1 block">Nama PIC</span>
                                        <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">{{ $picDisplay }}</div>
                                    </div>
                                @endif

                                <div>
                                    <div class="hidden sm:grid sm:grid-cols-[minmax(0,1fr)_88px] gap-2.5 mb-1">
                                        <span class="text-xs font-medium text-slate-500 block">
                                            {{ $totalCandidatesCount > 1 ? 'Daftar Peserta (' . $totalCandidatesCount . ' Orang)' : 'Nama Klien / Peserta' }}
                                        </span>
                                        <span class="text-xs font-medium text-slate-500 block">Prioritas</span>
                                    </div>
                                    <div class="space-y-2 {{ $totalCandidatesCount > 6 ? 'max-h-72 overflow-y-auto custom-scrollbar pr-1' : '' }}">
                                        @foreach($booking->candidates as $candItem)
                                            <div class="grid grid-cols-1 sm:grid-cols-[minmax(0,1fr)_88px] gap-2.5 items-center">
                                                <div class="min-w-0">
                                                    <span class="sm:hidden text-xs font-medium text-slate-500 mb-1 block">
                                                        {{ $totalCandidatesCount > 1 ? 'Peserta #' . $loop->iteration : 'Nama Klien / Peserta' }}
                                                    </span>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                        {{ $totalCandidatesCount > 1 ? $loop->iteration . '. ' . $candItem->candidate_name : $candItem->candidate_name }}
                                                    </div>
                                                </div>
                                                <div class="min-w-0">
                                                    <span class="sm:hidden text-xs font-medium text-slate-500 mb-1 block">Prioritas</span>
                                                    <label class="w-full px-3 py-2.5 rounded-lg border border-[#D9C2F0] bg-white min-h-[42px] flex items-center justify-center gap-2 text-sm font-medium text-black cursor-pointer whitespace-nowrap">
                                                        <input type="checkbox" name="candidate_kilat[{{ $candItem->id }}]" value="1" {{ $candItem->is_kilat ? 'checked' : '' }} class="w-4 h-4 rounded border-slate-300 text-purple-deep shrink-0">
                                                        <span>Kilat</span>
                                                    </label>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center justify-end gap-2.5 pt-1">
                                <button type="button" @click="confirmCancelSection('clients')" class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs sm:text-sm shadow-xs cursor-pointer">
                                    Batal
                                </button>
                                <button type="submit" class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs sm:text-sm shadow-xs cursor-pointer inline-flex items-center gap-2">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                                    <span>Simpan</span>
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>

            {{-- Card 2: Paket & Tarif Layanan (Khusus Admin, Urutan Mengikuti Booking Psikotes) --}}
            @if($isAdmin)
            <div class="glass-card rounded-2xl overflow-hidden">
                <div class="px-5 py-3.5 bg-purple-deep/95 flex items-center justify-between text-white">
                    <h3 class="text-sm sm:text-base font-semibold">Paket &amp; Tarif Layanan</h3>
                </div>
                <div class="p-4 sm:p-5 grid grid-cols-1 gap-3.5">
                    <div>
                        <span class="text-xs font-medium text-slate-500 mb-1 block">Paket Terpilih</span>
                        @if($booking->serviceItems->count() > 1)
                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 space-y-1.5 text-sm font-medium text-black">
                                @foreach($booking->serviceItems as $sItem)
                                    <div class="flex items-start justify-between gap-2">
                                        <span>{{ $loop->iteration }}. {{ $sItem->service_package_name }}</span>
                                        <span class="text-xs text-slate-500 whitespace-nowrap pt-0.5">{{ $sItem->quantity }}x · Rp {{ number_format((float) $sItem->unit_price, 0, ',', '.') }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            @php $onlyPackageItem = $booking->serviceItems->first(); @endphp
                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                {{ $onlyPackageItem?->service_package_name ?: ($booking->service_package_name ?: '-') }}
                            </div>
                            @if($onlyPackageItem)
                                <p class="text-[11px] font-medium text-slate-500 mt-1">
                                    {{ $onlyPackageItem->quantity }} peserta · Rp {{ number_format((float) $onlyPackageItem->unit_price, 0, ',', '.') }}/peserta
                                </p>
                            @endif
                        @endif
                    </div>
                    <div>
                        <span class="text-xs font-medium text-slate-500 mb-1 block">Tarif Resmi UC PSC (Peserta Hadir — Otomatis Terkunci)</span>
                        <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                            {{ $booking->price !== null ? 'Rp ' . number_format((float) $booking->price, 0, ',', '.') : '-' }}
                        </div>
                        <p class="text-[11px] font-medium text-slate-500 mt-1">
                            {{ $isAllSkorerOnly
                                ? 'Paket Konseling Psikotes (SSCT - EPPS) umumnya ditagihkan bersamaan dengan sesi Konseling klien.'
                                : 'Mengikuti katalog paket resmi UC PSC untuk peserta hadir; peserta absen tidak ditagihkan.' }}
                        </p>
                    </div>
                </div>
            </div>
            @endif

            {{-- Card 3: Jadwal & Pelaksanaan --}}
            <div class="glass-card rounded-2xl overflow-hidden">
                <div class="px-5 py-3.5 bg-purple-deep/95 flex items-center justify-between text-white">
                    <h3 class="text-sm sm:text-base font-semibold">Jadwal &amp; Pelaksanaan</h3>
                    @if($isAdmin)
                        <button type="button" x-show="!editSchedule" @click="startEditSection('schedule')" class="px-3 py-1 rounded-lg bg-white/15 hover:bg-white/25 text-white text-xs font-semibold cursor-pointer">Ubah</button>
                    @endif
                </div>
                <div class="p-4 sm:p-5">
                    <div x-show="!editSchedule" class="grid grid-cols-1 gap-3.5">
                        <div>
                            <span class="text-xs font-medium text-slate-500 mb-1 block">Tanggal Pelaksanaan</span>
                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">{{ $booking->tanggal_dijadwalkan ? $booking->tanggal_dijadwalkan->locale('id')->isoFormat('D MMMM Y') : '-' }}</div>
                        </div>
                        <div>
                            <span class="text-xs font-medium text-slate-500 mb-1 block">Metode Pelaksanaan</span>
                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">{{ $methodLabel }}</div>
                        </div>
                        <div>
                            <span class="text-xs font-medium text-slate-500 mb-1 block">{{ $booking->session_type === 'online' ? 'Tautan Meeting' : 'Lokasi Pelaksanaan' }}</span>
                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">{{ trim((string) ($booking->location ?? '')) !== '' ? $booking->location : '-' }}</div>
                        </div>
                        <div>
                            <span class="text-xs font-medium text-slate-500 mb-1 block">Tahap Booking Psikotes</span>
                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">{{ $bookingStatusLabel }}</div>
                        </div>
                    </div>

                    @if($isAdmin)
                        <form x-ref="formSchedule" x-show="editSchedule" x-cloak method="POST" action="{{ route('psychotest-bookings.update-meta', $booking) }}" class="space-y-3.5">
                            @csrf @method('PUT')
                            <input type="hidden" name="section" value="schedule">
                            <div class="grid grid-cols-1 gap-3.5">
                                <div>
                                    <label class="text-xs font-medium text-slate-500 mb-1 block">Tanggal Pelaksanaan *</label>
                                    <input type="date" name="tanggal_dijadwalkan" value="{{ $booking->tanggal_dijadwalkan ? $booking->tanggal_dijadwalkan->format('Y-m-d') : '' }}" required class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black min-h-[42px]">
                                </div>
                                <div>
                                    <label class="text-xs font-medium text-slate-500 mb-1 block">Metode Pelaksanaan</label>
                                    <select name="session_type" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black min-h-[42px]">
                                        <option value="online" {{ $booking->session_type === 'online' ? 'selected' : '' }}>Online</option>
                                        <option value="tatap_muka" {{ $booking->session_type !== 'online' ? 'selected' : '' }}>Offline</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="text-xs font-medium text-slate-500 mb-1 block">{{ $booking->session_type === 'online' ? 'Tautan Meeting' : 'Lokasi Pelaksanaan' }}</label>
                                    <input type="text" name="location" value="{{ $booking->location }}" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black min-h-[42px]">
                                </div>
                                <div>
                                    <label class="text-xs font-medium text-slate-500 mb-1 block">Tahap Booking Psikotes</label>
                                    <select name="status" x-model="scheduleStatus" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black min-h-[42px]">
                                        <option value="baru" {{ $booking->status === 'baru' ? 'selected' : '' }}>Berjalan</option>
                                        <option value="selesai" {{ $booking->status === 'selesai' ? 'selected' : '' }}>Selesai</option>
                                        <option value="batal" {{ $booking->status === 'batal' ? 'selected' : '' }}>Dibatalkan (Batal)</option>
                                    </select>
                                    <p class="text-[11px] font-medium text-slate-500 mt-1">Status Dibatalkan melepas formulir kandidat kembali ke antrean Belum Dibooking &amp; menghapus jadwal GCal.</p>
                                </div>
                            </div>
                            <div class="flex items-center justify-end gap-2.5 pt-1">
                                <button type="button" @click="confirmCancelSection('schedule')" class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs sm:text-sm shadow-xs cursor-pointer">
                                    Batal
                                </button>
                                <button type="submit" class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs sm:text-sm shadow-xs cursor-pointer inline-flex items-center gap-2">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                                    <span>Simpan</span>
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>

            {{-- Card 4: Penugasan Tim --}}
            <div class="glass-card rounded-2xl overflow-hidden">
                <div class="px-5 py-3.5 bg-purple-deep/95 flex flex-wrap items-center justify-between gap-2 text-white">
                    <h3 class="text-sm sm:text-base font-semibold">Penugasan Tim</h3>
                    @if($isAdmin)
                        <div class="flex items-center gap-2">
                            <button type="button" x-show="editAssignees" x-cloak @click="showAllRolesCustom = !showAllRolesCustom"
                                    class="px-2.5 py-1 rounded-lg bg-white/15 hover:bg-white/25 text-white text-[11px] font-semibold cursor-pointer"
                                    x-text="showAllRolesCustom ? 'Aturan Baku' : 'Semua Peran'"></button>
                            <button type="button" x-show="!editAssignees" @click="startEditSection('assignees')" class="px-3 py-1 rounded-lg bg-white/15 hover:bg-white/25 text-white text-xs font-semibold cursor-pointer">Ubah</button>
                        </div>
                    @endif
                </div>
                <div class="p-4 sm:p-5">
                    <div x-show="!editAssignees" class="grid grid-cols-1 gap-3.5">
                        @if($showPsychColumn)
                        <div>
                            <span class="text-xs font-medium text-slate-500 mb-1 block">Psikolog (Kuota)</span>
                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">{{ $booking->formatAssigneeSummary('psikolog') }}</div>
                        </div>
                        @endif
                        @if($roleMatrix['tester'] || !empty($selectedTesterIds))
                        <div>
                            <span class="text-xs font-medium text-slate-500 mb-1 block">Tester</span>
                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">{{ $booking->formatAssigneeSummary('tester') }}</div>
                        </div>
                        @endif
                        <div>
                            <span class="text-xs font-medium text-slate-500 mb-1 block">Skorer Manual</span>
                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">{{ $booking->formatAssigneeSummary('skorer_manual') }}</div>
                        </div>
                        @if($roleMatrix['skorer_software'] || !empty($selectedSkorerSoftwareIds))
                        <div>
                            <span class="text-xs font-medium text-slate-500 mb-1 block">Skorer Software</span>
                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">{{ $booking->formatAssigneeSummary('skorer_software') }}</div>
                        </div>
                        @endif
                        @if($showEditorColumn)
                        <div>
                            <span class="text-xs font-medium text-slate-500 mb-1 block">Editor (Kuota)</span>
                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">{{ $booking->formatAssigneeSummary('editor') }}</div>
                        </div>
                        @endif
                    </div>

                    @if($isAdmin)
                        <form x-ref="formAssignees" x-show="editAssignees" x-cloak method="POST" action="{{ route('psychotest-bookings.update-meta', $booking) }}" class="space-y-4">
                            @csrf @method('PUT')
                            <input type="hidden" name="section" value="assignees">
                            <input type="hidden" name="allow_custom_roles" :value="showAllRolesCustom ? 1 : 0">

                            @if($isSingleCandidate && $singleCand)
                                {{-- Mode 1 Klien: Checkbox multi-select & Radio single-select + kotak Terpilih sejajar --}}
                                <div x-data="{
                                        counselorNames: @js($counselors->pluck('name', 'id')),
                                        staffNames: @js($staffs->pluck('name', 'id')),
                                        initPsikolog: '{{ $singleCand->assigned_psikolog_id ? (string) $singleCand->assigned_psikolog_id : '' }}',
                                        initEditor: '{{ $singleCand->assigned_editor_id ? (string) $singleCand->assigned_editor_id : '' }}',
                                        initTesters: @js(array_map('strval', $selectedTesterIds)),
                                        initSkorerManual: @js(array_map('strval', $selectedSkorerManualIds)),
                                        initSkorerSoftware: @js(array_map('strval', $selectedSkorerSoftwareIds)),
                                        singleEditPsikologId: '{{ $singleCand->assigned_psikolog_id ? (string) $singleCand->assigned_psikolog_id : '' }}',
                                        singleEditEditorId: '{{ $singleCand->assigned_editor_id ? (string) $singleCand->assigned_editor_id : '' }}',
                                        editTesterIds: @js(array_map('strval', $selectedTesterIds)),
                                        editSkorerManualIds: @js(array_map('strval', $selectedSkorerManualIds)),
                                        editSkorerSoftwareIds: @js(array_map('strval', $selectedSkorerSoftwareIds)),
                                        resetToSaved() {
                                            this.singleEditPsikologId = this.initPsikolog;
                                            this.singleEditEditorId = this.initEditor;
                                            this.editTesterIds = [...this.initTesters];
                                            this.editSkorerManualIds = [...this.initSkorerManual];
                                            this.editSkorerSoftwareIds = [...this.initSkorerSoftware];
                                        },
                                        joinNames(ids) {
                                            const names = (ids || []).map(id => this.staffNames[id] || this.staffNames[Number(id)]).filter(Boolean);
                                            return names.length > 0 ? names.join(', ') : '-';
                                        },
                                        selectedPsikologName() {
                                            return this.counselorNames[this.singleEditPsikologId] || this.counselorNames[Number(this.singleEditPsikologId)] || '-';
                                        },
                                        selectedEditorName() {
                                            return this.staffNames[this.singleEditEditorId] || this.staffNames[Number(this.singleEditEditorId)] || '-';
                                        }
                                     }"
                                     x-init="$watch('editAssignees', (val) => { if (!val) resetToSaved(); })"
                                     class="space-y-4">
                                    <input type="hidden" name="candidate_psikolog[{{ $singleCand->id }}]" :value="singleEditPsikologId">
                                    <input type="hidden" name="candidate_editor[{{ $singleCand->id }}]" :value="singleEditEditorId">

                                    <div class="grid grid-cols-1 gap-4">
                                        <div x-show="showAllRolesCustom || {{ $roleMatrix['psikolog'] ? 'true' : 'false' }}" x-cloak class="flex flex-col gap-2.5">
                                            <div>
                                                <div class="flex items-center justify-between gap-2 mb-1.5">
                                                    <label class="text-xs font-medium text-slate-500 block">Psikolog <span class="text-slate-400">(Pilih 1)</span></label>
                                                    <button type="button" x-show="singleEditPsikologId !== ''" x-cloak @click="singleEditPsikologId = ''" class="text-[11px] font-medium text-purple-deep hover:underline cursor-pointer shrink-0">Reset</button>
                                                </div>
                                                <div class="bg-slate-100/80 border border-slate-200 border-t-slate-300/90 rounded-xl p-2 shadow-[inset_0_2px_6px_rgba(15,23,42,0.09)]">
                                                    <div class="max-h-40 overflow-y-auto custom-scrollbar space-y-1 pr-1">
                                                        @foreach($counselors as $c)
                                                            <label class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg transition text-sm font-medium text-black cursor-pointer"
                                                                   :class="String(singleEditPsikologId) === '{{ $c->id }}' ? 'bg-white shadow-2xs ring-1 ring-[#D9C2F0]/70' : 'hover:bg-white/75'">
                                                                <input type="radio" name="_ui_detail_psikolog" value="{{ $c->id }}" x-model="singleEditPsikologId" class="w-4 h-4 border-slate-300 text-purple-deep accent-purple-deep focus:ring-purple-deep cursor-pointer shrink-0">
                                                                <span>{{ $c->name }}</span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            </div>
                                            <div>
                                                <span class="text-xs font-medium text-slate-500 mb-1 block">Psikolog Terpilih</span>
                                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black"
                                                     x-text="selectedPsikologName()"></div>
                                            </div>
                                        </div>

                                        <div x-show="showAllRolesCustom || {{ $roleMatrix['tester'] ? 'true' : 'false' }}" x-cloak class="flex flex-col gap-2.5">
                                            <div>
                                                <div class="flex items-center justify-between gap-2 mb-1.5">
                                                    <span class="text-xs font-medium text-slate-500 block">Tester <span class="text-slate-400">(Bisa &gt;1)</span></span>
                                                    <button type="button" x-show="editTesterIds.length > 0" x-cloak @click="editTesterIds = []" class="text-[11px] font-medium text-purple-deep hover:underline cursor-pointer shrink-0">Reset</button>
                                                </div>
                                                <div class="bg-slate-100/80 border border-slate-200 border-t-slate-300/90 rounded-xl p-2 shadow-[inset_0_2px_6px_rgba(15,23,42,0.09)]">
                                                    <div class="max-h-40 overflow-y-auto custom-scrollbar space-y-1 pr-1">
                                                        @foreach($staffs as $st)
                                                            <label class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg transition text-sm font-medium text-black cursor-pointer"
                                                                   :class="editTesterIds.includes('{{ $st->id }}') ? 'bg-white shadow-2xs ring-1 ring-[#D9C2F0]/70' : 'hover:bg-white/75'">
                                                                <input type="checkbox" name="tester_ids[]" value="{{ $st->id }}" x-model="editTesterIds" class="w-4 h-4 rounded border-slate-300 text-purple-deep accent-purple-deep focus:ring-purple-deep cursor-pointer shrink-0">
                                                                <span>{{ $st->name }}</span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            </div>
                                            <div>
                                                <span class="text-xs font-medium text-slate-500 mb-1 block">Tester Terpilih</span>
                                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black"
                                                     x-text="joinNames(editTesterIds)"></div>
                                            </div>
                                        </div>

                                        <div class="flex flex-col gap-2.5">
                                            <div>
                                                <div class="flex items-center justify-between gap-2 mb-1.5">
                                                    <span class="text-xs font-medium text-slate-500 block">Skorer Manual <span class="text-slate-400">(Bisa &gt;1)</span></span>
                                                    <button type="button" x-show="editSkorerManualIds.length > 0" x-cloak @click="editSkorerManualIds = []" class="text-[11px] font-medium text-purple-deep hover:underline cursor-pointer shrink-0">Reset</button>
                                                </div>
                                                <div class="bg-slate-100/80 border border-slate-200 border-t-slate-300/90 rounded-xl p-2 shadow-[inset_0_2px_6px_rgba(15,23,42,0.09)]">
                                                    <div class="max-h-40 overflow-y-auto custom-scrollbar space-y-1 pr-1">
                                                        @foreach($staffs as $st)
                                                            <label class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg transition text-sm font-medium text-black cursor-pointer"
                                                                   :class="editSkorerManualIds.includes('{{ $st->id }}') ? 'bg-white shadow-2xs ring-1 ring-[#D9C2F0]/70' : 'hover:bg-white/75'">
                                                                <input type="checkbox" name="skorer_manual_ids[]" value="{{ $st->id }}" x-model="editSkorerManualIds" class="w-4 h-4 rounded border-slate-300 text-purple-deep accent-purple-deep focus:ring-purple-deep cursor-pointer shrink-0">
                                                                <span>{{ $st->name }}</span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            </div>
                                            <div>
                                                <span class="text-xs font-medium text-slate-500 mb-1 block">Skorer Manual Terpilih</span>
                                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black"
                                                     x-text="joinNames(editSkorerManualIds)"></div>
                                            </div>
                                        </div>

                                        <div x-show="showAllRolesCustom || {{ $roleMatrix['skorer_software'] ? 'true' : 'false' }}" x-cloak class="flex flex-col gap-2.5">
                                            <div>
                                                <div class="flex items-center justify-between gap-2 mb-1.5">
                                                    <span class="text-xs font-medium text-slate-500 block">Skorer Software <span class="text-slate-400">(Bisa &gt;1)</span></span>
                                                    <button type="button" x-show="editSkorerSoftwareIds.length > 0" x-cloak @click="editSkorerSoftwareIds = []" class="text-[11px] font-medium text-purple-deep hover:underline cursor-pointer shrink-0">Reset</button>
                                                </div>
                                                <div class="bg-slate-100/80 border border-slate-200 border-t-slate-300/90 rounded-xl p-2 shadow-[inset_0_2px_6px_rgba(15,23,42,0.09)]">
                                                    <div class="max-h-40 overflow-y-auto custom-scrollbar space-y-1 pr-1">
                                                        @foreach($staffs as $st)
                                                            <label class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg transition text-sm font-medium text-black cursor-pointer"
                                                                   :class="editSkorerSoftwareIds.includes('{{ $st->id }}') ? 'bg-white shadow-2xs ring-1 ring-[#D9C2F0]/70' : 'hover:bg-white/75'">
                                                                <input type="checkbox" name="skorer_software_ids[]" value="{{ $st->id }}" x-model="editSkorerSoftwareIds" class="w-4 h-4 rounded border-slate-300 text-purple-deep accent-purple-deep focus:ring-purple-deep cursor-pointer shrink-0">
                                                                <span>{{ $st->name }}</span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            </div>
                                            <div>
                                                <span class="text-xs font-medium text-slate-500 mb-1 block">Skorer Software Terpilih</span>
                                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black"
                                                     x-text="joinNames(editSkorerSoftwareIds)"></div>
                                            </div>
                                        </div>

                                        <div x-show="showAllRolesCustom || {{ $roleMatrix['editor'] ? 'true' : 'false' }}" x-cloak class="flex flex-col gap-2.5">
                                            <div>
                                                <div class="flex items-center justify-between gap-2 mb-1.5">
                                                    <label class="text-xs font-medium text-slate-500 block">Editor <span class="text-slate-400">(Pilih 1)</span></label>
                                                    <button type="button" x-show="singleEditEditorId !== ''" x-cloak @click="singleEditEditorId = ''" class="text-[11px] font-medium text-purple-deep hover:underline cursor-pointer shrink-0">Reset</button>
                                                </div>
                                                <div class="bg-slate-100/80 border border-slate-200 border-t-slate-300/90 rounded-xl p-2 shadow-[inset_0_2px_6px_rgba(15,23,42,0.09)]">
                                                    <div class="max-h-40 overflow-y-auto custom-scrollbar space-y-1 pr-1">
                                                        @foreach($staffs as $s)
                                                            <label class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg transition text-sm font-medium text-black cursor-pointer"
                                                                   :class="String(singleEditEditorId) === '{{ $s->id }}' ? 'bg-white shadow-2xs ring-1 ring-[#D9C2F0]/70' : 'hover:bg-white/75'">
                                                                <input type="radio" name="_ui_detail_editor" value="{{ $s->id }}" x-model="singleEditEditorId" class="w-4 h-4 border-slate-300 text-purple-deep accent-purple-deep focus:ring-purple-deep cursor-pointer shrink-0">
                                                                <span>{{ $s->name }}</span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            </div>
                                            <div>
                                                <span class="text-xs font-medium text-slate-500 mb-1 block">Editor Terpilih</span>
                                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black"
                                                     x-text="selectedEditorName()"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-center justify-end gap-2.5 pt-1">
                                    <button type="button" @click="confirmCancelSection('assignees')" class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs sm:text-sm shadow-xs cursor-pointer">
                                        Batal
                                    </button>
                                    <button type="submit" class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs sm:text-sm shadow-xs cursor-pointer inline-flex items-center gap-2">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                                        <span>Simpan Penugasan</span>
                                    </button>
                                </div>
                            @else
                                {{-- Mode Multi-Klien: Tim Kolektif Batch + Tabel Penugasan Per Peserta --}}
                                <div x-data="{
                                        staffNames: @js($staffs->pluck('name', 'id')),
                                        initTesters: @js(array_map('strval', $selectedTesterIds)),
                                        initSkorerManual: @js(array_map('strval', $selectedSkorerManualIds)),
                                        initSkorerSoftware: @js(array_map('strval', $selectedSkorerSoftwareIds)),
                                        editTesterIds: @js(array_map('strval', $selectedTesterIds)),
                                        editSkorerManualIds: @js(array_map('strval', $selectedSkorerManualIds)),
                                        editSkorerSoftwareIds: @js(array_map('strval', $selectedSkorerSoftwareIds)),
                                        resetBatchToSaved() {
                                            this.editTesterIds = [...this.initTesters];
                                            this.editSkorerManualIds = [...this.initSkorerManual];
                                            this.editSkorerSoftwareIds = [...this.initSkorerSoftware];
                                        },
                                        joinNames(ids) {
                                            const names = (ids || []).map(id => this.staffNames[id] || this.staffNames[Number(id)]).filter(Boolean);
                                            return names.length > 0 ? names.join(', ') : '-';
                                        }
                                     }"
                                     x-init="$watch('editAssignees', (val) => { if (!val) resetBatchToSaved(); })"
                                     class="space-y-3">
                                    <p class="text-xs font-medium text-slate-500">Tim Kolektif Batch</p>
                                    <div class="grid grid-cols-1 gap-3.5">
                                        <div x-show="showAllRolesCustom || {{ $roleMatrix['tester'] ? 'true' : 'false' }}" x-cloak class="flex flex-col gap-2.5">
                                            <div>
                                                <div class="flex items-center justify-between gap-2 mb-1.5">
                                                    <span class="text-xs font-medium text-slate-500 block">Tester <span class="text-slate-400">(Bisa &gt;1)</span></span>
                                                    <button type="button" x-show="editTesterIds.length > 0" x-cloak @click="editTesterIds = []" class="text-[11px] font-medium text-purple-deep hover:underline cursor-pointer shrink-0">Reset</button>
                                                </div>
                                                <div class="bg-slate-100/80 border border-slate-200 border-t-slate-300/90 rounded-xl p-2 shadow-[inset_0_2px_6px_rgba(15,23,42,0.09)]">
                                                    <div class="max-h-40 overflow-y-auto custom-scrollbar space-y-1 pr-1">
                                                        @foreach($staffs as $st)
                                                            <label class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg transition text-sm font-medium text-black cursor-pointer"
                                                                   :class="editTesterIds.includes('{{ $st->id }}') ? 'bg-white shadow-2xs ring-1 ring-[#D9C2F0]/70' : 'hover:bg-white/75'">
                                                                <input type="checkbox" name="tester_ids[]" value="{{ $st->id }}" x-model="editTesterIds" class="w-4 h-4 rounded border-slate-300 text-purple-deep accent-purple-deep focus:ring-purple-deep cursor-pointer shrink-0">
                                                                <span>{{ $st->name }}</span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            </div>
                                            <div>
                                                <span class="text-xs font-medium text-slate-500 mb-1 block">Tester Terpilih</span>
                                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black"
                                                     x-text="joinNames(editTesterIds)"></div>
                                            </div>
                                        </div>

                                        <div class="flex flex-col gap-2.5">
                                            <div>
                                                <div class="flex items-center justify-between gap-2 mb-1.5">
                                                    <span class="text-xs font-medium text-slate-500 block">Skorer Manual <span class="text-slate-400">(Bisa &gt;1)</span></span>
                                                    <button type="button" x-show="editSkorerManualIds.length > 0" x-cloak @click="editSkorerManualIds = []" class="text-[11px] font-medium text-purple-deep hover:underline cursor-pointer shrink-0">Reset</button>
                                                </div>
                                                <div class="bg-slate-100/80 border border-slate-200 border-t-slate-300/90 rounded-xl p-2 shadow-[inset_0_2px_6px_rgba(15,23,42,0.09)]">
                                                    <div class="max-h-40 overflow-y-auto custom-scrollbar space-y-1 pr-1">
                                                        @foreach($staffs as $st)
                                                            <label class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg transition text-sm font-medium text-black cursor-pointer"
                                                                   :class="editSkorerManualIds.includes('{{ $st->id }}') ? 'bg-white shadow-2xs ring-1 ring-[#D9C2F0]/70' : 'hover:bg-white/75'">
                                                                <input type="checkbox" name="skorer_manual_ids[]" value="{{ $st->id }}" x-model="editSkorerManualIds" class="w-4 h-4 rounded border-slate-300 text-purple-deep accent-purple-deep focus:ring-purple-deep cursor-pointer shrink-0">
                                                                <span>{{ $st->name }}</span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            </div>
                                            <div>
                                                <span class="text-xs font-medium text-slate-500 mb-1 block">Skorer Manual Terpilih</span>
                                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black"
                                                     x-text="joinNames(editSkorerManualIds)"></div>
                                            </div>
                                        </div>

                                        <div x-show="showAllRolesCustom || {{ $roleMatrix['skorer_software'] ? 'true' : 'false' }}" x-cloak class="flex flex-col gap-2.5">
                                            <div>
                                                <div class="flex items-center justify-between gap-2 mb-1.5">
                                                    <span class="text-xs font-medium text-slate-500 block">Skorer Software <span class="text-slate-400">(Bisa &gt;1)</span></span>
                                                    <button type="button" x-show="editSkorerSoftwareIds.length > 0" x-cloak @click="editSkorerSoftwareIds = []" class="text-[11px] font-medium text-purple-deep hover:underline cursor-pointer shrink-0">Reset</button>
                                                </div>
                                                <div class="bg-slate-100/80 border border-slate-200 border-t-slate-300/90 rounded-xl p-2 shadow-[inset_0_2px_6px_rgba(15,23,42,0.09)]">
                                                    <div class="max-h-40 overflow-y-auto custom-scrollbar space-y-1 pr-1">
                                                        @foreach($staffs as $st)
                                                            <label class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg transition text-sm font-medium text-black cursor-pointer"
                                                                   :class="editSkorerSoftwareIds.includes('{{ $st->id }}') ? 'bg-white shadow-2xs ring-1 ring-[#D9C2F0]/70' : 'hover:bg-white/75'">
                                                                <input type="checkbox" name="skorer_software_ids[]" value="{{ $st->id }}" x-model="editSkorerSoftwareIds" class="w-4 h-4 rounded border-slate-300 text-purple-deep accent-purple-deep focus:ring-purple-deep cursor-pointer shrink-0">
                                                                <span>{{ $st->name }}</span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            </div>
                                            <div>
                                                <span class="text-xs font-medium text-slate-500 mb-1 block">Skorer Software Terpilih</span>
                                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black"
                                                     x-text="joinNames(editSkorerSoftwareIds)"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div x-show="showAllRolesCustom || {{ $roleMatrix['psikolog'] ? 'true' : 'false' }} || {{ $roleMatrix['editor'] ? 'true' : 'false' }}" x-cloak class="space-y-2">
                                    <p class="text-xs font-medium text-slate-500">Penugasan Per Peserta</p>
                                    <div class="overflow-x-auto border border-slate-200 rounded-xl custom-scrollbar">
                                        <table class="w-full text-[13px] font-medium">
                                            <thead>
                                                <tr class="bg-purple-deep/95 text-white font-semibold select-none border-b border-purple-900/30">
                                                    <th class="px-3 py-2.5 text-left font-semibold whitespace-nowrap">Kandidat</th>
                                                    <th x-show="showAllRolesCustom || {{ $roleMatrix['psikolog'] ? 'true' : 'false' }}" x-cloak class="px-3 py-2.5 text-left font-semibold whitespace-nowrap">Psikolog</th>
                                                    <th x-show="showAllRolesCustom || {{ $roleMatrix['editor'] ? 'true' : 'false' }}" x-cloak class="px-3 py-2.5 text-left font-semibold whitespace-nowrap">Editor</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-100 bg-white">
                                                @foreach($booking->candidates as $cand)
                                                    <tr>
                                                        <td class="px-3 py-2 text-xs font-medium text-black whitespace-nowrap">{{ $cand->candidate_name }}</td>
                                                        <td x-show="showAllRolesCustom || {{ $roleMatrix['psikolog'] ? 'true' : 'false' }}" x-cloak class="px-3 py-2">
                                                            <select name="candidate_psikolog[{{ $cand->id }}]" class="w-full min-w-[140px] px-2.5 py-1.5 rounded-lg border border-[#D9C2F0] bg-white text-xs font-medium text-black">
                                                                <option value="">-- Pilih Psikolog --</option>
                                                                @foreach($counselors as $c)
                                                                    <option value="{{ $c->id }}" {{ (int) $cand->assigned_psikolog_id === $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                                                                @endforeach
                                                            </select>
                                                        </td>
                                                        <td x-show="showAllRolesCustom || {{ $roleMatrix['editor'] ? 'true' : 'false' }}" x-cloak class="px-3 py-2">
                                                            <select name="candidate_editor[{{ $cand->id }}]" class="w-full min-w-[140px] px-2.5 py-1.5 rounded-lg border border-[#D9C2F0] bg-white text-xs font-medium text-black">
                                                                <option value="">-- Pilih Editor --</option>
                                                                @foreach($staffs as $s)
                                                                    <option value="{{ $s->id }}" {{ (int) $cand->assigned_editor_id === $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                                                                @endforeach
                                                            </select>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <div class="flex items-center justify-end gap-2.5 pt-1">
                                    <button type="button" @click="confirmCancelSection('assignees')" class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs sm:text-sm shadow-xs cursor-pointer">
                                        Batal
                                    </button>
                                    <button type="submit" class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs sm:text-sm shadow-xs cursor-pointer inline-flex items-center gap-2">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                                        <span>Simpan Penugasan</span>
                                    </button>
                                </div>
                            @endif
                        </form>
                    @endif
                </div>
            </div>

            {{-- Card 5: Penagihan & Pengiriman Hasil (Khusus Admin, Urutan Mengikuti Booking Psikotes) --}}
            @if($isAdmin)
            @php
                $normalizedPsyPayStatus = match ($booking->payment_workflow_status) {
                    'lunas', 'lunas_overtime' => 'lunas',
                    'menunggu_bayar', 'draft_ke_finance' => 'menunggu_bayar',
                    default => 'menunggu_sesi_selesai',
                };
            @endphp
            <div class="glass-card rounded-2xl overflow-hidden">
                <div class="px-5 py-3.5 bg-purple-deep/95 flex items-center justify-between text-white">
                    <h3 class="text-sm sm:text-base font-semibold">Penagihan &amp; Pengiriman Hasil</h3>
                    <button type="button" x-show="!editFinance" @click="startEditSection('finance')" class="px-3 py-1 rounded-lg bg-white/15 hover:bg-white/25 text-white text-xs font-semibold cursor-pointer">Ubah</button>
                </div>
                <div class="p-4 sm:p-5">
                    <div x-show="!editFinance" class="grid grid-cols-1 gap-3.5">
                        <div>
                            <span class="text-xs font-medium text-slate-500 mb-1 block">Skema Penagihan (Invoice)</span>
                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                {{ $booking->billing_scheme_label }}
                            </div>
                        </div>
                        <div>
                            <span class="text-xs font-medium text-slate-500 mb-1 block">Status Pembayaran</span>
                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                {{ match($normalizedPsyPayStatus) {
                                    'menunggu_bayar' => 'Menunggu Bayar',
                                    'lunas' => 'Lunas',
                                    default => 'Belum Bayar',
                                } }}
                            </div>
                        </div>
                        <div>
                            <span class="text-xs font-medium text-slate-500 mb-1 block">Metode Pengiriman Hasil</span>
                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                {{ $booking->delivery_mode_label }}
                            </div>
                        </div>
                        <div>
                            <span class="text-xs font-medium text-slate-500 mb-1 block">Dokumen Pendukung</span>
                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                {{ $booking->requires_outgoing_letter ? 'Perlu Surat Keluar (Wajib)' : 'Tidak Perlu Surat Keluar' }}
                            </div>
                        </div>
                        <div>
                            <span class="text-xs font-medium text-slate-500 mb-1 block">Catatan Booking</span>
                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                {{ trim((string) ($booking->notes ?? '')) !== '' ? $booking->notes : '-' }}
                            </div>
                        </div>
                    </div>

                    <form x-ref="formFinance" x-show="editFinance" x-cloak method="POST" action="{{ route('psychotest-bookings.update-meta', $booking) }}" class="space-y-3.5">
                        @csrf @method('PUT')
                        <input type="hidden" name="section" value="finance">
                        <input type="hidden" name="requires_outgoing_letter_present" value="1">
                        <input type="hidden" name="notes_present" value="1">
                        <div class="grid grid-cols-1 gap-3.5">
                            <div>
                                <label class="text-xs font-medium text-slate-500 mb-1 block">Skema Penagihan (Invoice) *</label>
                                <select name="billing_scheme" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black min-h-[42px]">
                                    <option value="v" {{ $booking->billing_scheme === 'v' ? 'selected' : '' }}>Reguler / Per-Order (v)</option>
                                    <option value="I" {{ $booking->billing_scheme === 'I' ? 'selected' : '' }}>Rekap Internal UCS (I)</option>
                                    <option value="R" {{ $booking->billing_scheme === 'R' ? 'selected' : '' }}>Rekap Perusahaan (R)</option>
                                    <option value="-" {{ $booking->billing_scheme === '-' ? 'selected' : '' }}>Tanpa Invoice Finance (-)</option>
                                </select>
                            </div>
                            <div>
                                <label class="text-xs font-medium text-slate-500 mb-1 block">Status Pembayaran *</label>
                                <select name="payment_workflow_status" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black min-h-[42px]">
                                    <option value="menunggu_sesi_selesai" {{ $normalizedPsyPayStatus === 'menunggu_sesi_selesai' ? 'selected' : '' }}>Belum Bayar</option>
                                    <option value="menunggu_bayar" {{ $normalizedPsyPayStatus === 'menunggu_bayar' ? 'selected' : '' }}>Menunggu Bayar</option>
                                    <option value="lunas" {{ $normalizedPsyPayStatus === 'lunas' ? 'selected' : '' }}>Lunas</option>
                                </select>
                            </div>
                            <div>
                                <label class="text-xs font-medium text-slate-500 mb-1 block">Metode Pengiriman Hasil *</label>
                                <select name="delivery_mode" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black min-h-[42px]">
                                    <option value="softcopy" {{ $booking->delivery_mode === 'softcopy' ? 'selected' : '' }}>Softcopy</option>
                                    <option value="hardcopy" {{ $booking->delivery_mode === 'hardcopy' ? 'selected' : '' }}>Hardcopy</option>
                                    <option value="both" {{ $booking->delivery_mode === 'both' ? 'selected' : '' }}>Softcopy &amp; Hardcopy</option>
                                </select>
                            </div>
                            <div>
                                <span class="text-xs font-medium text-slate-500 mb-1 block">Dokumen Pendukung</span>
                                <label class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white min-h-[42px] flex items-center gap-2.5 cursor-pointer">
                                    <input type="checkbox" name="requires_outgoing_letter" value="1" {{ $booking->requires_outgoing_letter ? 'checked' : '' }} class="w-4 h-4 rounded border-slate-300 text-purple-deep">
                                    <span class="text-sm font-medium text-black">Perlu Surat Keluar?</span>
                                </label>
                            </div>
                            <div>
                                <label class="text-xs font-medium text-slate-500 mb-1 block">Catatan Booking</label>
                                <textarea name="notes" rows="2" placeholder="Catatan tambahan atau instruksi khusus..." class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black">{{ $booking->notes }}</textarea>
                            </div>
                        </div>
                        <div class="flex items-center justify-end gap-2.5 pt-1">
                            <button type="button" @click="confirmCancelSection('finance')" class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs sm:text-sm shadow-xs cursor-pointer">
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs sm:text-sm shadow-xs cursor-pointer inline-flex items-center gap-2">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                                <span>Simpan</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            @endif
        </div>
    </div>

    {{-- Modal Input Resi Pengiriman Hardcopy --}}
    <div x-show="resiModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-[#1F0E38]/50 backdrop-blur-md"></div>
        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative w-full max-w-md rounded-2xl bg-white shadow-[0_30px_70px_rgba(74,35,128,0.2)] overflow-hidden">
                <div class="px-6 py-4 bg-purple-deep/95 flex items-center justify-between text-white">
                    <h3 class="text-base font-semibold">Konfirmasi Kirim / Pengambilan Laporan</h3>
                    <button type="button" @click="resiModalOpen = false" class="p-1 rounded-lg text-white/80 hover:text-white hover:bg-white/15 cursor-pointer">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>
                <form method="POST" :action="resiActionUrl" class="p-6 space-y-4">
                    @csrf
                    <input type="hidden" name="step" value="kirim">
                    <div class="p-3.5 rounded-lg bg-slate-50 border border-slate-100">
                        <span class="text-xs font-medium text-slate-500 block">Kandidat</span>
                        <span class="text-sm font-medium text-black" x-text="resiCandidateName"></span>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-500 mb-1 block">Tanggal Kirim / Ambil *</label>
                        <input type="date" name="resi_date" x-model="resiDate" required class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black min-h-[42px]">
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-500 mb-1 block">Nomor Resi Ekspedisi (Opsional)</label>
                        <input type="text" name="resi_number" x-model="resiNumber" placeholder="Kosongkan jika diambil langsung di kantor UC PSC" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black min-h-[42px]">
                    </div>
                    @if($booking->delivery_mode === 'both')
                        <p class="text-[11px] font-medium text-slate-500">Untuk metode Softcopy &amp; Hardcopy, tanggal kirim resmi mengikuti pengiriman fisik Hardcopy (+ Invoice).</p>
                    @endif
                    <div class="pt-3 flex items-center justify-end gap-3 border-t border-slate-100">
                        <button type="button" @click="resiModalOpen = false" class="px-5 py-2.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-sm shadow-xs cursor-pointer">Batal</button>
                        <button type="submit" class="px-5 py-2.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-sm shadow-xs cursor-pointer inline-flex items-center gap-2">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                            <span>Simpan &amp; Tandai Terkirim</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal Tautkan Formulir Susulan Kandidat --}}
    @if($isAdmin)
        <div x-show="linkFormModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-[#1F0E38]/50 backdrop-blur-md"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative w-full max-w-lg rounded-2xl bg-white shadow-[0_30px_70px_rgba(74,35,128,0.2)] overflow-hidden">
                    <div class="px-6 py-4 bg-purple-deep/95 flex items-center justify-between text-white">
                        <h3 class="text-base font-semibold">Tautkan Formulir Susulan Kandidat</h3>
                        <button type="button" @click="requestCloseLinkFormModal()" class="p-1 rounded-lg text-white/80 hover:text-white hover:bg-white/15 cursor-pointer">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        </button>
                    </div>
                    <form method="POST" :action="linkFormActionUrl" class="p-6 space-y-4">
                        @csrf
                        <div class="p-3.5 rounded-lg bg-slate-50 border border-slate-100">
                            <span class="text-xs font-medium text-slate-500 block">Kandidat pada Jadwal Batch</span>
                            <span class="text-sm font-medium text-black" x-text="linkFormCandidateName"></span>
                        </div>
                        <div>
                            <label class="text-xs font-medium text-slate-500 mb-1 block">Pilih Formulir Psikotes Masuk (Belum Dibooking) *</label>
                            <select name="client_form_id" x-model="linkFormSelectedId" required class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black min-h-[42px]">
                                <option value="">-- Pilih Formulir Kandidat --</option>
                                @foreach($unbookedPsychotestForms as $uf)
                                    <option value="{{ $uf['id'] }}">
                                        {{ $uf['client_name'] }} — {{ $uf['form_type_label'] }}{{ $uf['company_name'] ? ' (' . $uf['company_name'] . ')' : '' }} · {{ $uf['created_at'] }}
                                    </option>
                                @endforeach
                            </select>
                            @if($unbookedPsychotestForms->isEmpty())
                                <p class="text-[11px] font-medium text-slate-500 mt-1.5">Belum ada formulir Psikotes masuk berstatus Belum Dibooking saat ini.</p>
                            @else
                                <p class="text-[11px] font-medium text-slate-500 mt-1.5">Menautkan formulir akan otomatis memperbarui status formulir menjadi Sudah Dibooking dan menyinkronkan profil klien ke perusahaan ini.</p>
                            @endif
                        </div>
                        <div class="pt-3 flex items-center justify-end gap-3 border-t border-slate-100">
                            <button type="button" @click="requestCloseLinkFormModal()" class="px-5 py-2.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-sm shadow-xs cursor-pointer">Batal</button>
                            <button type="submit" :disabled="!linkFormSelectedId" class="px-5 py-2.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 disabled:opacity-50 text-white font-semibold text-sm shadow-xs cursor-pointer inline-flex items-center gap-2">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                                <span>Tautkan Formulir</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal Unsaved Changes --}}
    <x-ui.unsaved-changes-modal
        show="unsavedModalOpen"
        cancel="unsavedModalOpen = false"
        confirm="discardSectionEdit()"
        z-index="z-[120]"
    />
</div>
@endsection
