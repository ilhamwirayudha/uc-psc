@extends('layouts.dashboard')

@section('title', 'Booking Psikotes — UC PSC')
@section('page-title', 'Booking Psikotes')
@section('page-subtitle', 'Pilih perusahaan/klien, centang formulir kandidat yang masuk, atur multi-paket dan penugasan tim')

@section('content')
@php
    $formsPayload = $unbookedForms->map(function ($f) {
        $cl = $f->client;
        $ans = is_array($f->answers) ? $f->answers : [];
        $jobTitle = $cl?->occupation;
        if ($jobTitle && str_contains($jobTitle, ' - ')) {
            $jobTitle = trim(explode(' - ', $jobTitle)[0]);
        }
        $birthOrder = trim((string) ($ans['urutan_kelahiran'] ?? $ans['birth_order'] ?? ''));
        $cityOrigin = trim((string) ($ans['asal_kota'] ?? $ans['city_of_origin'] ?? ''));
        $ethnicity = trim((string) ($ans['suku_bangsa'] ?? $ans['suku'] ?? $ans['ethnicity'] ?? ''));

        return [
            'id' => $f->id,
            'client_id' => $f->client_id,
            'form_type' => $f->form_type,
            'form_type_label' => match ($f->form_type) {
                'industri' => 'Formulir Riwayat Hidup - Industri',
                'non_industri' => 'Formulir Riwayat Hidup - Non-Industri',
                'biography_en' => 'Biography Form (English)',
                default => $f->form_type_label,
            },
            'client_name' => $f->client_name,
            'client_phone' => $f->client_phone ?: ($cl?->phone ?: '-'),
            'client_email' => $cl?->email ?: '-',
            'client_gender' => $cl?->gender_label ?: '-',
            'client_birth_place' => $cl?->birth_place ?: '-',
            'client_dob' => $cl?->dob ? $cl->dob->locale('id')->isoFormat('D MMMM Y') : '-',
            'client_birth_order' => $birthOrder !== '' ? $birthOrder : '-',
            'client_city_origin' => $cityOrigin !== '' ? $cityOrigin : '-',
            'client_religion' => $cl?->religion_label ?: '-',
            'client_ethnicity' => $ethnicity !== '' ? $ethnicity : '-',
            'client_education' => $cl?->education_label ?? ($cl?->education ?: '-'),
            'client_occupation' => $jobTitle ?: '-',
            'client_address' => $cl?->address ?: '-',
            'client_profile_url' => $f->client_id ? route('clients.show', $f->client_id) : '',
            'form_log_url' => route('incoming-forms.index', ['search' => $f->ticket_number, 'open' => $f->id]),
            'company_name' => $f->company_name ?? ($cl?->company_name ?? ''),
            'target_position' => $ans['posisi_dituju'] ?? ($ans['tujuan_asesmen'] ?? ''),
            'created_at' => $f->created_at ? $f->created_at->locale('id')->isoFormat('D MMMM Y, HH:mm') : '-',
            'created_at_iso' => $f->created_at ? $f->created_at->format('Y-m-d') : '',
        ];
    })->values();

    $companiesPayload = $companies->map(fn ($c) => [
        'id' => $c->id,
        'name' => $c->name,
        'category' => $c->category,
        'pic_name' => $c->pic_name,
    ])->values();

    $counselingClientsPayload = ($counselingClients ?? collect())->map(function ($cl) {
        $latestBooking = $cl->bookings->first();
        $latestDate = $latestBooking?->tanggal_dijadwalkan
            ? $latestBooking->tanggal_dijadwalkan->locale('id')->isoFormat('D MMMM Y')
            : ($cl->created_at ? $cl->created_at->locale('id')->isoFormat('D MMMM Y') : '-');
        return [
            'id' => $cl->id,
            'name' => $cl->name,
            'phone' => $cl->phone ?: '-',
            'email' => $cl->email ?: '-',
            'latest_label' => $latestBooking?->service_package_name ?: 'Klien Konseling Terdaftar',
            'latest_date' => $latestDate,
            'profile_url' => route('clients.show', $cl),
        ];
    })->values();

    $resolvedDefaultMode = old('mode', $defaultMode ?? 'industri');
    $isDirectNonIndustriOrWna = isset($preselectedForm)
        && $preselectedForm
        && in_array($preselectedForm->form_type, ['non_industri', 'biography_en'], true)
        && $resolvedDefaultMode === 'non_industri';

    $defaultTier = $resolvedDefaultMode === 'non_industri' ? 'non_industri_bakat_minat' : 'industri';
    $defaultPkgKey = $resolvedDefaultMode === 'non_industri'
        ? 'short_umum'
        : ((isset($preselectedCompany) && $preselectedCompany && $preselectedCompany->category === 'kerja_sama')
            ? 'long_staf_kerja_sama'
            : 'long_staf_umum');

    $oldItems = old('items', [
        ['service_tier' => $defaultTier, 'service_package_key' => $defaultPkgKey, 'quantity' => 1],
    ]);
    $oldCandidatesRaw = old('candidates', []);
    $oldCandidates = collect($oldCandidatesRaw)->values()->map(function ($cand, $idx) {
        return [
            'uid' => 'old-' . $idx,
            'client_id' => $cand['client_id'] ?? '',
            'client_form_id' => $cand['client_form_id'] ?? '',
            'candidate_name' => $cand['candidate_name'] ?? '',
            'target_position' => $cand['target_position'] ?? '',
            'job_level' => $cand['job_level'] ?? '',
            'service_item_index' => (int) ($cand['service_item_index'] ?? 0),
            'is_kilat' => !empty($cand['is_kilat']),
            'assigned_psikolog_id' => (string) ($cand['assigned_psikolog_id'] ?? ''),
            'assigned_editor_id' => (string) ($cand['assigned_editor_id'] ?? ''),
        ];
    })->values();
    $oldSelectedFormIds = collect($oldCandidatesRaw)->pluck('client_form_id')->filter()->map(fn ($id) => (int) $id)->values();
    $oldSelectedCounselingClientIds = collect($oldCandidatesRaw)
        ->filter(fn ($c) => empty($c['client_form_id']) && !empty($c['client_id']))
        ->pluck('client_id')
        ->map(fn ($id) => (int) $id)
        ->values();
    if ($oldSelectedFormIds->isEmpty() && isset($preselectedForm) && $preselectedForm) {
        $oldSelectedFormIds = collect([(int) $preselectedForm->id]);
    }
@endphp

<div x-data="{
    mode: '{{ $resolvedDefaultMode }}',
    companyId: '{{ old('company_id', isset($preselectedCompany) && $preselectedCompany ? $preselectedCompany->id : '') }}',
    picName: '{{ old('pic_name', isset($preselectedCompany) && $preselectedCompany ? ($preselectedCompany->pic_name ?? '') : '') }}',
    tanggalDijadwalkan: '{{ old('tanggal_dijadwalkan', now()->toDateString()) }}',
    sessionType: '{{ old('session_type', 'online') }}',
    location: '{{ old('location', '') }}',
    billingScheme: '{{ old('billing_scheme', 'v') }}',
    requiresOutgoingLetter: {{ old('requires_outgoing_letter') ? 'true' : 'false' }},
    deliveryMode: '{{ old('delivery_mode', 'softcopy') }}',
    notes: @js(old('notes', '')),

    companies: @js($companiesPayload),
    unbookedForms: @js($formsPayload),
    counselingClients: @js($counselingClientsPayload),
    catalog: @js($catalog),
    counselors: @js($counselors->map(fn($c) => ['id' => $c->id, 'name' => $c->name])->values()),
    staffs: @js($staffs->map(fn($s) => ['id' => $s->id, 'name' => $s->name])->values()),

    formSearch: '',
    formTypeFilter: '',
    formDateFrom: '',
    formDateTo: '',
    clientListFilter: 'all',
    pinnedFormIdsAtEditStart: [],
    preselectedFormId: {{ isset($preselectedForm) && $preselectedForm ? (int) $preselectedForm->id : 'null' }},
    isEditingClients: {{ ((isset($preselectedForm) && $preselectedForm) || $oldCandidates->isNotEmpty()) ? 'false' : 'true' }},
    selectedFormIds: @js($oldSelectedFormIds),
    selectedCounselingClientIds: @js($oldSelectedCounselingClientIds),
    draftSelectedFormIds: [],
    draftKilatFormIds: [],
    draftSelectedCounselingClientIds: [],
    draftKilatCounselingClientIds: [],
    draftManualCandidates: [],
    draftClientError: '',
    showDiscardClientEditModal: false,
    items: @js(array_values($oldItems)),

    // Kolektif batch roles (multi-select)
    testerIds: @js(array_map('strval', (array) old('tester_ids', []))),
    skorerManualIds: @js(array_map('strval', (array) old('skorer_manual_ids', []))),
    skorerSoftwareIds: @js(array_map('strval', (array) old('skorer_software_ids', []))),
    showAllRolesCustom: {{ old('allow_custom_roles') ? 'true' : 'false' }},

    // State modal unsaved, Biodata Klien, & Quick-Add Perusahaan Baru
    showBiodataModal: false,
    biodataClient: null,
    unsavedModalOpen: false,
    pendingCancelUrl: '{{ route('bookings.psychotest') }}',
    showQuickCompanyModal: false,
    showQuickCompanyUnsaved: false,
    isSavingQuickCompany: false,
    quickCompanyErrors: [],
    openBiodataModal(formObj) {
        if (!formObj) return;
        this.biodataClient = formObj;
        this.showBiodataModal = true;
    },
    quickCompanyForm: {
        name: '',
        category: 'umum',
        email: '',
        phone: '',
        address: '',
        nib: '',
        npwp: '',
        pic_name: '',
        pic_phone: '',
        pic_email: '',
    },
    initialQuickCompanyForm: null,

    emptyQuickCompany() {
        return {
            name: '', category: 'umum', email: '', phone: '', address: '',
            nib: '', npwp: '', pic_name: '', pic_phone: '', pic_email: '',
        };
    },

    init() {
        if (this.selectedFormIds.length > 0 && this.candidateRows.length === 0) {
            this.syncCandidatesFromForms();
        }
        if (this.companyId) {
            this.onCompanyChange();
        }
        if (this.isEditingClients) {
            this.hydrateClientDrafts();
            if (this.clientSourceKind === 'mna' && this.draftManualCandidates.length === 0) {
                this.addDraftManualCandidate();
            }
        }
    },

    openQuickCompanyModal() {
        this.quickCompanyForm = this.emptyQuickCompany();
        this.initialQuickCompanyForm = JSON.parse(JSON.stringify(this.quickCompanyForm));
        this.quickCompanyErrors = [];
        this.showQuickCompanyModal = true;
    },

    isQuickCompanyDirty() {
        if (!this.showQuickCompanyModal || !this.initialQuickCompanyForm) return false;
        return JSON.stringify(this.quickCompanyForm) !== JSON.stringify(this.initialQuickCompanyForm);
    },

    requestCloseQuickCompany() {
        if (this.isQuickCompanyDirty()) {
            this.showQuickCompanyUnsaved = true;
            return;
        }
        this.showQuickCompanyModal = false;
    },

    confirmDiscardQuickCompany() {
        this.showQuickCompanyUnsaved = false;
        this.showQuickCompanyModal = false;
        this.quickCompanyForm = this.emptyQuickCompany();
    },

    async submitQuickCompany() {
        if (this.isSavingQuickCompany) return;
        this.isSavingQuickCompany = true;
        this.quickCompanyErrors = [];
        try {
            const resp = await fetch('{{ route('companies.store') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                },
                body: JSON.stringify(this.quickCompanyForm),
            });
            const data = await resp.json();
            if (!resp.ok) {
                if (data && data.errors) {
                    this.quickCompanyErrors = Object.values(data.errors).flat();
                } else {
                    this.quickCompanyErrors = [data?.message || 'Gagal menyimpan perusahaan baru.'];
                }
                return;
            }
            if (data.company) {
                this.companies.push({
                    id: data.company.id,
                    name: data.company.name,
                    category: data.company.category,
                    pic_name: data.company.pic_name,
                });
                this.companies.sort((a, b) => a.name.localeCompare(b.name));
                this.companyId = String(data.company.id);
                this.picName = data.company.pic_name || '';
                this.onCompanyChange();
            }
            this.showQuickCompanyModal = false;
            this.quickCompanyForm = this.emptyQuickCompany();
            if (window.showToast) {
                window.showToast('Perusahaan baru berhasil ditambahkan dan dipilih.', 'success');
            }
        } catch (err) {
            this.quickCompanyErrors = ['Terjadi kesalahan jaringan saat menyimpan perusahaan.'];
        } finally {
            this.isSavingQuickCompany = false;
        }
    },

    get selectedCompany() {
        return this.companies.find(c => String(c.id) === String(this.companyId)) || null;
    },

    get companyCategory() {
        return this.selectedCompany ? this.selectedCompany.category : 'umum';
    },

    onCompanyChange() {
        if (this.selectedCompany && !this.picName) {
            this.picName = this.selectedCompany.pic_name || '';
        }
        if (this.mode === 'industri' && this.selectedCompany) {
            const targetSuffix = this.companyCategory === 'kerja_sama' ? '_kerja_sama' : '_umum';
            const altSuffix = this.companyCategory === 'kerja_sama' ? '_umum' : '_kerja_sama';
            this.items.forEach(it => {
                if (it.service_tier === 'industri' && it.service_package_key && it.service_package_key.endsWith(altSuffix)) {
                    const candidateKey = it.service_package_key.slice(0, -altSuffix.length) + targetSuffix;
                    if (this.packagesForTier('industri')[candidateKey]) {
                        it.service_package_key = candidateKey;
                    }
                }
            });
        }
    },

    onModeChange() {
        this.selectedFormIds = [];
        this.selectedCounselingClientIds = [];
        this.draftSelectedFormIds = [];
        this.draftKilatFormIds = [];
        this.draftSelectedCounselingClientIds = [];
        this.draftKilatCounselingClientIds = [];
        this.draftManualCandidates = [];
        this.pinnedFormIdsAtEditStart = [];
        this.candidateRows = [];
        this.draftClientError = '';
        this.resetClientFilters();
        this.isEditingClients = true;
        const defaultTier = this.mode === 'industri' ? 'industri' : 'non_industri_bakat_minat';
        const defaultKey = this.mode === 'industri'
            ? (this.companyCategory === 'kerja_sama' ? 'long_staf_kerja_sama' : 'long_staf_umum')
            : 'short_umum';
        this.items = [
            { service_tier: defaultTier, service_package_key: defaultKey, quantity: 1 }
        ];
    },

    syncItemQuantities() {
        if (this.candidateRows.length === 0) return;
        const counts = {};
        this.candidateRows.forEach(c => {
            const idx = Number(c.service_item_index || 0);
            counts[idx] = (counts[idx] || 0) + 1;
        });
        this.items.forEach((it, idx) => {
            it.quantity = counts[idx] || 0;
        });
    },

    get hasActiveClientFilters() {
        return Boolean(this.formSearch.trim() || this.formTypeFilter || this.formDateFrom || this.formDateTo || this.clientListFilter !== 'all');
    },

    resetClientFilters() {
        this.formSearch = '';
        this.formTypeFilter = '';
        this.formDateFrom = '';
        this.formDateTo = '';
        this.clientListFilter = 'all';
        window.dispatchEvent(new CustomEvent('ucpsc-reset-date-range'));
    },

    get formTypeFilterOptions() {
        if (this.mode === 'industri') {
            return [
                { value: 'industri', label: 'Formulir Riwayat Hidup - Industri' },
                { value: 'biography_en', label: 'Biography Form (English)' },
            ];
        }
        return [
            { value: 'non_industri', label: 'Formulir Riwayat Hidup - Non-Industri' },
            { value: 'biography_en', label: 'Biography Form (English)' },
        ];
    },

    get availableFormsForMode() {
        return this.unbookedForms.filter(f => {
            if (this.mode === 'industri') return ['industri', 'biography_en'].includes(f.form_type);
            if (this.mode === 'non_industri') return ['non_industri', 'biography_en'].includes(f.form_type);
            return true;
        });
    },

    get filteredForms() {
        const q = this.formSearch.toLowerCase().trim();
        const pinnedSet = new Set(this.pinnedFormIdsAtEditStart.map(id => Number(id)));
        const list = this.availableFormsForMode.filter(f => {
            if (this.clientListFilter === 'selected' && !this.draftSelectedFormIds.includes(Number(f.id))) {
                return false;
            }
            if (this.formTypeFilter && f.form_type !== this.formTypeFilter) {
                return false;
            }
            if (this.formDateFrom && (!f.created_at_iso || f.created_at_iso < this.formDateFrom)) {
                return false;
            }
            if (this.formDateTo && (!f.created_at_iso || f.created_at_iso > this.formDateTo)) {
                return false;
            }
            if (!q) return true;
            return (f.client_name || '').toLowerCase().includes(q)
                || (f.form_type_label || '').toLowerCase().includes(q)
                || (f.company_name || '').toLowerCase().includes(q)
                || (f.target_position || '').toLowerCase().includes(q)
                || (f.client_phone || '').toLowerCase().includes(q)
                || (f.created_at || '').toLowerCase().includes(q);
        });
        return list.sort((a, b) => {
            const aPinned = pinnedSet.has(Number(a.id)) ? 0 : 1;
            const bPinned = pinnedSet.has(Number(b.id)) ? 0 : 1;
            return aPinned - bPinned;
        });
    },

    get areAllVisibleFormsSelected() {
        if (this.filteredForms.length === 0) return false;
        return this.filteredForms.every(f => this.draftSelectedFormIds.includes(Number(f.id)));
    },

    toggleSelectAllVisibleForms() {
        const visibleIds = this.filteredForms.map(f => Number(f.id));
        if (this.areAllVisibleFormsSelected) {
            const visibleSet = new Set(visibleIds);
            this.draftSelectedFormIds = this.draftSelectedFormIds.filter(id => !visibleSet.has(Number(id)));
            this.draftKilatFormIds = this.draftKilatFormIds.filter(id => !visibleSet.has(Number(id)));
        } else {
            const merged = new Set([...this.draftSelectedFormIds.map(id => Number(id)), ...visibleIds]);
            this.draftSelectedFormIds = Array.from(merged);
        }
        this.draftClientError = '';
    },

    candidateRows: @js($oldCandidates),

    syncCandidatesFromForms() {
        // Pertahankan kandidat yang sudah ada & tambahkan form baru yang dicentang
        const byFormId = {};
        this.candidateRows.filter(r => r.client_form_id).forEach(r => { byFormId[r.client_form_id] = r; });

        const nextRows = [];
        this.selectedFormIds.forEach(fid => {
            if (byFormId[fid]) {
                nextRows.push(byFormId[fid]);
            } else {
                const form = this.unbookedForms.find(u => String(u.id) === String(fid));
                if (form) {
                    nextRows.push({
                        uid: 'form-' + form.id,
                        client_form_id: form.id,
                        candidate_name: form.client_name,
                        target_position: form.target_position || '',
                        job_level: '',
                        service_item_index: 0,
                        is_kilat: false,
                        assigned_psikolog_id: '',
                        assigned_editor_id: '',
                    });
                }
            }
        });
        this.candidateRows = nextRows;
        this.syncItemQuantities();
    },

    get filteredCounselingClients() {
        const q = this.formSearch.toLowerCase().trim();
        return this.counselingClients.filter(cl => {
            if (this.clientListFilter === 'selected' && !this.draftSelectedCounselingClientIds.includes(Number(cl.id))) {
                return false;
            }
            if (!q) return true;
            return (cl.name || '').toLowerCase().includes(q)
                || (cl.phone || '').toLowerCase().includes(q)
                || (cl.email || '').toLowerCase().includes(q)
                || (cl.latest_label || '').toLowerCase().includes(q);
        });
    },

    hydrateClientDrafts() {
        this.draftSelectedFormIds = [...this.selectedFormIds.map(id => Number(id))];
        this.draftKilatFormIds = this.candidateRows
            .filter(r => r.client_form_id && r.is_kilat)
            .map(r => Number(r.client_form_id));
        this.draftSelectedCounselingClientIds = this.candidateRows
            .filter(r => !r.client_form_id && r.client_id)
            .map(r => Number(r.client_id));
        this.draftKilatCounselingClientIds = this.candidateRows
            .filter(r => !r.client_form_id && r.client_id && r.is_kilat)
            .map(r => Number(r.client_id));
        this.draftManualCandidates = this.candidateRows
            .filter(r => !r.client_form_id && !r.client_id)
            .map(r => ({
                uid: r.uid,
                candidate_name: r.candidate_name || '',
                target_position: r.target_position || '',
                is_kilat: Boolean(r.is_kilat),
            }));
        this.pinnedFormIdsAtEditStart = [...this.selectedFormIds.map(id => Number(id))];
        this.resetClientFilters();
        this.draftClientError = '';
    },

    enterClientEditMode() {
        this.hydrateClientDrafts();
        this.isEditingClients = true;
    },

    addDraftManualCandidate() {
        this.draftManualCandidates.push({
            uid: 'manual-' + Date.now() + '-' + Math.random().toString(36).slice(2, 6),
            candidate_name: '',
            target_position: '',
            is_kilat: false,
        });
        this.draftClientError = '';
    },

    removeDraftManualCandidate(idx) {
        this.draftManualCandidates.splice(idx, 1);
        this.draftClientError = '';
    },

    toggleDraftFormCheck(formId) {
        const numericId = Number(formId);
        const idx = this.draftSelectedFormIds.indexOf(numericId);
        if (idx === -1) {
            this.draftSelectedFormIds.push(numericId);
        } else {
            this.draftSelectedFormIds.splice(idx, 1);
            this.draftKilatFormIds = this.draftKilatFormIds.filter(id => Number(id) !== numericId);
        }
        this.draftClientError = '';
    },

    toggleDraftKilat(formId) {
        const numericId = Number(formId);
        if (!this.draftSelectedFormIds.includes(numericId)) return;
        const idx = this.draftKilatFormIds.indexOf(numericId);
        if (idx === -1) {
            this.draftKilatFormIds.push(numericId);
        } else {
            this.draftKilatFormIds.splice(idx, 1);
        }
    },

    toggleDraftCounselingClientCheck(clientId) {
        const numericId = Number(clientId);
        const idx = this.draftSelectedCounselingClientIds.indexOf(numericId);
        if (idx === -1) {
            this.draftSelectedCounselingClientIds.push(numericId);
        } else {
            this.draftSelectedCounselingClientIds.splice(idx, 1);
            this.draftKilatCounselingClientIds = this.draftKilatCounselingClientIds.filter(id => Number(id) !== numericId);
        }
        this.draftClientError = '';
    },

    toggleDraftCounselingKilat(clientId) {
        const numericId = Number(clientId);
        if (!this.draftSelectedCounselingClientIds.includes(numericId)) return;
        const idx = this.draftKilatCounselingClientIds.indexOf(numericId);
        if (idx === -1) {
            this.draftKilatCounselingClientIds.push(numericId);
        } else {
            this.draftKilatCounselingClientIds.splice(idx, 1);
        }
    },

    get clientSourceKind() {
        const first = this.items[0];
        if (!first) return 'industri';
        if (first.service_tier === 'industri') return 'industri';
        if (first.service_tier === 'non_industri_bakat_minat') return 'bakat_minat';
        if (first.service_tier === 'non_industri_khusus') {
            return this.isItemUcsMnaOnlineOnly(first) ? 'mna' : 'konseling_psikotes';
        }
        return 'bakat_minat';
    },

    onClientSourceSelect(nextKind) {
        const prevKind = this.clientSourceKind;
        if (prevKind === nextKind) return;
        if (nextKind === 'industri') {
            this.items = [{ service_tier: 'industri', service_package_key: this.defaultPackageForTier('industri'), quantity: 1 }];
        } else if (nextKind === 'bakat_minat') {
            this.items = [{ service_tier: 'non_industri_bakat_minat', service_package_key: this.defaultPackageForTier('non_industri_bakat_minat'), quantity: 1 }];
        } else if (nextKind === 'mna') {
            this.items = [{ service_tier: 'non_industri_khusus', service_package_key: 'ucs_med_mmpi', quantity: 1 }];
        } else if (nextKind === 'konseling_psikotes') {
            this.items = [{ service_tier: 'non_industri_khusus', service_package_key: 'konseling_ssct_epps', quantity: 1 }];
        }
        this.syncSessionTypeForPackages();
        this.syncModeAndSourceFromPrimaryPackage(prevKind);
    },

    syncModeAndSourceFromPrimaryPackage(prevKind) {
        const nextKind = this.clientSourceKind;
        this.mode = nextKind === 'industri' ? 'industri' : 'non_industri';
        if (prevKind === nextKind) return;

        this.selectedFormIds = [];
        this.selectedCounselingClientIds = [];
        this.draftSelectedFormIds = [];
        this.draftKilatFormIds = [];
        this.draftSelectedCounselingClientIds = [];
        this.draftKilatCounselingClientIds = [];
        this.draftManualCandidates = [];
        this.pinnedFormIdsAtEditStart = [];
        this.candidateRows = [];
        this.draftClientError = '';
        this.resetClientFilters();
        this.items = [this.items[0]];
        this.items[0].quantity = 1;
        this.isEditingClients = true;

        if (nextKind === 'mna') {
            this.addDraftManualCandidate();
        }
    },

    get draftTotalCount() {
        if (this.clientSourceKind === 'mna') {
            return this.draftManualCandidates.length;
        }
        if (this.clientSourceKind === 'konseling_psikotes') {
            return this.draftSelectedCounselingClientIds.length;
        }
        if (this.clientSourceKind === 'bakat_minat') {
            return this.draftSelectedFormIds.length;
        }
        return this.draftSelectedFormIds.length + this.draftManualCandidates.length;
    },

    get draftKilatCount() {
        if (this.clientSourceKind === 'mna') {
            return this.draftManualCandidates.filter(m => Boolean(m.is_kilat)).length;
        }
        if (this.clientSourceKind === 'konseling_psikotes') {
            return this.draftKilatCounselingClientIds.length;
        }
        if (this.clientSourceKind === 'bakat_minat') {
            return this.draftKilatFormIds.length;
        }
        return this.draftKilatFormIds.length + this.draftManualCandidates.filter(m => Boolean(m.is_kilat)).length;
    },

    get committedKilatCount() {
        return this.candidateRows.filter(r => Boolean(r.is_kilat)).length;
    },

    get committedClientDisplayRows() {
        return this.candidateRows
            .map(r => {
                if (r.client_form_id) {
                    const f = this.unbookedForms.find(u => String(u.id) === String(r.client_form_id));
                    if (!f) return null;
                    return {
                        key: 'form-' + f.id,
                        rowKind: 'form',
                        formObj: f,
                        profileUrl: null,
                        name: f.client_name,
                        typeLabel: f.form_type === 'industri'
                            ? (f.target_position || f.form_type_label)
                            : f.form_type_label,
                        createdAt: f.created_at || '-',
                        isKilat: Boolean(r.is_kilat),
                    };
                }
                if (r.client_id) {
                    const cl = this.counselingClients.find(u => String(u.id) === String(r.client_id));
                    return {
                        key: 'counseling-' + r.client_id,
                        rowKind: 'counseling',
                        formObj: null,
                        profileUrl: cl ? cl.profile_url : null,
                        name: cl ? cl.name : r.candidate_name,
                        typeLabel: 'Klien Konseling Terdaftar (Tanpa FRH Psikotes)',
                        createdAt: cl ? cl.latest_date : '-',
                        isKilat: Boolean(r.is_kilat),
                    };
                }
                return {
                    key: r.uid,
                    rowKind: 'manual',
                    formObj: null,
                    profileUrl: null,
                    name: r.candidate_name,
                    typeLabel: this.mode === 'industri'
                        ? (r.target_position ? (r.target_position + ' · Belum Isi Form') : 'Slot Kandidat (Belum Isi Form)')
                        : (r.target_position ? (r.target_position + ' · Data MNA') : 'Peserta MNA (Tanpa FRH)'),
                    createdAt: this.mode === 'industri' ? 'Menunggu Formulir' : 'Data dari MNA',
                    isKilat: Boolean(r.is_kilat),
                };
            })
            .filter(Boolean);
    },

    isClientEditDirty() {
        if (!this.isEditingClients) return false;
        const origIds = [...this.selectedFormIds.map(id => Number(id))].sort((a, b) => a - b);
        const draftIds = [...this.draftSelectedFormIds.map(id => Number(id))].sort((a, b) => a - b);
        if (JSON.stringify(origIds) !== JSON.stringify(draftIds)) return true;

        const origKilatIds = this.candidateRows
            .filter(r => r.client_form_id && r.is_kilat)
            .map(r => Number(r.client_form_id))
            .sort((a, b) => a - b);
        const draftKilatIds = [...this.draftKilatFormIds.map(id => Number(id))].sort((a, b) => a - b);
        if (JSON.stringify(origKilatIds) !== JSON.stringify(draftKilatIds)) return true;

        const origCounselingIds = this.candidateRows
            .filter(r => !r.client_form_id && r.client_id)
            .map(r => Number(r.client_id))
            .sort((a, b) => a - b);
        const draftCounselingIds = (this.mode === 'non_industri' ? [...this.draftSelectedCounselingClientIds.map(id => Number(id))] : []).sort((a, b) => a - b);
        if (JSON.stringify(origCounselingIds) !== JSON.stringify(draftCounselingIds)) return true;

        const origCounselingKilat = this.candidateRows
            .filter(r => !r.client_form_id && r.client_id && r.is_kilat)
            .map(r => Number(r.client_id))
            .sort((a, b) => a - b);
        const draftCounselingKilat = (this.mode === 'non_industri' ? [...this.draftKilatCounselingClientIds.map(id => Number(id))] : []).sort((a, b) => a - b);
        if (JSON.stringify(origCounselingKilat) !== JSON.stringify(draftCounselingKilat)) return true;

        const origManuals = this.candidateRows
            .filter(r => !r.client_form_id && !r.client_id)
            .map(r => ({
                uid: r.uid,
                candidate_name: (r.candidate_name || '').trim(),
                target_position: (r.target_position || '').trim(),
                is_kilat: Boolean(r.is_kilat),
            }));
        const draftManuals = this.draftManualCandidates.map(m => ({
            uid: m.uid,
            candidate_name: (m.candidate_name || '').trim(),
            target_position: (m.target_position || '').trim(),
            is_kilat: Boolean(m.is_kilat),
        }));
        return JSON.stringify(origManuals) !== JSON.stringify(draftManuals);
    },

    requestCancelClientEdit() {
        if (this.isClientEditDirty()) {
            this.showDiscardClientEditModal = true;
            return;
        }
        this.confirmDiscardClientEdit();
    },

    confirmDiscardClientEdit() {
        this.showDiscardClientEditModal = false;
        this.hydrateClientDrafts();
        this.formSearch = '';
        this.isEditingClients = false;
    },

    saveClientSelection() {
        const kind = this.clientSourceKind;
        const activeFormIds = (kind === 'industri' || kind === 'bakat_minat') ? this.draftSelectedFormIds : [];
        const activeCounselingIds = kind === 'konseling_psikotes' ? this.draftSelectedCounselingClientIds : [];
        const activeManuals = (kind === 'industri' || kind === 'mna') ? this.draftManualCandidates : [];

        if (activeFormIds.length === 0 && activeCounselingIds.length === 0 && activeManuals.length === 0) {
            if (kind === 'mna') {
                this.draftClientError = 'Tambahkan minimal 1 peserta MNA sebelum menyimpan.';
            } else if (kind === 'konseling_psikotes') {
                this.draftClientError = 'Pilih minimal 1 klien konseling terdaftar sebelum menyimpan.';
            } else if (kind === 'industri') {
                this.draftClientError = 'Pilih minimal 1 peserta dari formulir atau tambahkan slot kandidat perusahaan terlebih dahulu.';
            } else {
                this.draftClientError = 'Pilih minimal 1 peserta dari daftar formulir terlebih dahulu sebelum menyimpan.';
            }
            return;
        }

        if (activeManuals.some(m => !String(m.candidate_name || '').trim())) {
            this.draftClientError = kind === 'industri'
                ? 'Isi nama lengkap pada seluruh slot kandidat perusahaan sebelum menyimpan.'
                : 'Isi nama lengkap pada seluruh peserta MNA sebelum menyimpan.';
            return;
        }

        const byFormId = {};
        const byCounselingId = {};
        const byManualUid = {};
        this.candidateRows.forEach(r => {
            if (r.client_form_id) {
                byFormId[String(r.client_form_id)] = r;
            } else if (r.client_id) {
                byCounselingId[String(r.client_id)] = r;
            } else if (r.uid) {
                byManualUid[String(r.uid)] = r;
            }
        });

        this.selectedFormIds = [...activeFormIds];
        this.selectedCounselingClientIds = [...activeCounselingIds];
        const kilatSet = new Set(this.draftKilatFormIds.map(id => Number(id)));
        const counselingKilatSet = new Set(this.draftKilatCounselingClientIds.map(id => Number(id)));
        const nextRows = [];

        this.selectedFormIds.forEach(fid => {
            const isKilat = kilatSet.has(Number(fid));
            if (byFormId[String(fid)]) {
                nextRows.push({
                    ...byFormId[String(fid)],
                    is_kilat: isKilat,
                });
            } else {
                const form = this.unbookedForms.find(u => String(u.id) === String(fid));
                if (form) {
                    nextRows.push({
                        uid: 'form-' + form.id,
                        client_id: form.client_id || '',
                        client_form_id: form.id,
                        candidate_name: form.client_name,
                        target_position: form.target_position || '',
                        job_level: '',
                        service_item_index: 0,
                        is_kilat: isKilat,
                        assigned_psikolog_id: '',
                        assigned_editor_id: '',
                    });
                }
            }
        });

        activeCounselingIds.forEach(cid => {
            const isKilat = counselingKilatSet.has(Number(cid));
            if (byCounselingId[String(cid)]) {
                nextRows.push({
                    ...byCounselingId[String(cid)],
                    is_kilat: isKilat,
                });
            } else {
                const cl = this.counselingClients.find(u => String(u.id) === String(cid));
                if (cl) {
                    nextRows.push({
                        uid: 'counseling-' + cl.id,
                        client_id: cl.id,
                        client_form_id: '',
                        candidate_name: cl.name,
                        target_position: '',
                        job_level: '',
                        service_item_index: 0,
                        is_kilat: isKilat,
                        assigned_psikolog_id: '',
                        assigned_editor_id: '',
                    });
                }
            }
        });

        activeManuals.forEach(m => {
            const existing = byManualUid[String(m.uid)];
            if (existing) {
                nextRows.push({
                    ...existing,
                    candidate_name: String(m.candidate_name || '').trim(),
                    target_position: String(m.target_position || '').trim(),
                    is_kilat: Boolean(m.is_kilat),
                });
            } else {
                nextRows.push({
                    uid: m.uid,
                    client_id: '',
                    client_form_id: '',
                    candidate_name: String(m.candidate_name || '').trim(),
                    target_position: String(m.target_position || '').trim(),
                    job_level: '',
                    service_item_index: 0,
                    is_kilat: Boolean(m.is_kilat),
                    assigned_psikolog_id: '',
                    assigned_editor_id: '',
                });
            }
        });

        this.candidateRows = nextRows;
        this.syncItemQuantities();
        this.draftClientError = '';
        this.resetClientFilters();
        this.isEditingClients = false;
    },

    removeCandidate(index) {
        const row = this.candidateRows[index];
        if (row && row.client_form_id) {
            this.selectedFormIds = this.selectedFormIds.filter(id => String(id) !== String(row.client_form_id));
        }
        this.candidateRows.splice(index, 1);
        this.syncItemQuantities();
    },

    get isMultiPackageMode() {
        return this.candidateRows.length > 1 || this.items.length > 1;
    },

    get tierOptionsForMode() {
        @if($isDirectNonIndustriOrWna)
        return [
            { value: 'non_industri_bakat_minat', label: 'Non-Industri Bakat Minat Biasa' },
            { value: 'non_industri_khusus', label: 'Non-Industri Khusus' },
        ];
        @else
        return [
            { value: 'industri', label: 'Industri' },
            { value: 'non_industri_bakat_minat', label: 'Non-Industri Bakat Minat Biasa' },
            { value: 'non_industri_khusus', label: 'Non-Industri Khusus' },
        ];
        @endif
    },

    defaultPackageForTier(tier) {
        const pkgs = Object.keys(this.catalog[tier]?.packages || {});
        if (pkgs.length === 0) return '';
        if (tier === 'industri' || tier === 'non_industri_bakat_minat') {
            const suffix = (this.mode === 'industri' && this.companyCategory === 'kerja_sama') ? '_kerja_sama' : '_umum';
            const match = pkgs.find(k => k.endsWith(suffix));
            if (match) return match;
        }
        return pkgs[0];
    },

    addItem() {
        const defaultTier = this.mode === 'industri' ? 'industri' : 'non_industri_bakat_minat';
        this.items.push({
            service_tier: defaultTier,
            service_package_key: this.defaultPackageForTier(defaultTier),
            quantity: 0,
        });
        this.syncItemQuantities();
    },

    removeItem(idx) {
        if (this.items.length > 1) {
            this.items.splice(idx, 1);
            this.candidateRows.forEach(r => {
                if (Number(r.service_item_index || 0) >= this.items.length) {
                    r.service_item_index = 0;
                }
            });
            this.syncItemQuantities();
        }
    },

    packagesForTier(tier) {
        return this.catalog[tier]?.packages || {};
    },

    packageMeta(item) {
        const pkgs = this.packagesForTier(item.service_tier);
        return pkgs[item.service_package_key] || Object.values(pkgs)[0] || null;
    },

    tierMethodOptions(tier) {
        if (tier === 'non_industri_khusus') {
            return [
                { value: 'ucs_mna_online', label: 'UCS MNA (Online)' },
                { value: 'konseling_online', label: 'Online' },
                { value: 'konseling_offline', label: 'Offline' },
            ];
        }
        return [
            { value: 'online', label: 'Online' },
            { value: 'tatap_muka', label: 'Offline' },
        ];
    },

    itemMethodValue(item) {
        if (item.service_tier === 'non_industri_khusus') {
            if (this.isItemUcsMnaOnlineOnly(item)) return 'ucs_mna_online';
            return this.sessionType === 'tatap_muka' ? 'konseling_offline' : 'konseling_online';
        }
        return this.sessionType === 'tatap_muka' ? 'tatap_muka' : 'online';
    },

    itemMethodLabel(item) {
        const val = this.itemMethodValue(item);
        const opt = this.tierMethodOptions(item.service_tier).find(o => o.value === val);
        return opt ? opt.label : 'Online';
    },

    tierFormatsForItem(item) {
        const pkgs = Object.values(this.packagesForTier(item.service_tier));
        if (item.service_tier === 'non_industri_khusus') {
            const isUcsMna = this.itemMethodValue(item) === 'ucs_mna_online';
            return [...new Set(
                pkgs
                    .filter(p => isUcsMna ? (p.format || '').startsWith('UCS-') : !(p.format || '').startsWith('UCS-'))
                    .map(p => p.format)
                    .filter(Boolean)
            )];
        }
        return [...new Set(pkgs.map(p => p.format).filter(Boolean))];
    },

    onItemMethodChange(item, newMethod) {
        const prevKind = this.clientSourceKind;
        if (item.service_tier === 'non_industri_khusus') {
            if (newMethod === 'ucs_mna_online') {
                this.sessionType = 'online';
                if (!this.isItemUcsMnaOnlineOnly(item)) {
                    item.service_package_key = 'ucs_med_mmpi';
                }
            } else {
                this.sessionType = newMethod === 'konseling_offline' ? 'tatap_muka' : 'online';
                item.service_package_key = 'konseling_ssct_epps';
            }
            if (item === this.items[0]) {
                this.syncModeAndSourceFromPrimaryPackage(prevKind);
            }
            return;
        }
        this.sessionType = newMethod === 'tatap_muka' ? 'tatap_muka' : 'online';
    },

    tierFormats(tier) {
        const pkgs = Object.values(this.packagesForTier(tier));
        return [...new Set(pkgs.map(p => p.format).filter(Boolean))];
    },

    tierLevelsForFormat(tier, format) {
        const pkgs = Object.values(this.packagesForTier(tier)).filter(p => p.format === format);
        return [...new Set(pkgs.map(p => p.level).filter(Boolean))];
    },

    tierCategoriesForSelection(tier, format, level = '') {
        const pkgs = Object.values(this.packagesForTier(tier)).filter(p => {
            if (p.format !== format) return false;
            if (level && p.level && p.level !== level) return false;
            return true;
        });
        return [...new Set(pkgs.map(p => p.kategori).filter(Boolean))];
    },

    resolvePackageKey(tier, format, level = '', kategori = '') {
        const entries = Object.entries(this.packagesForTier(tier));
        if (entries.length === 0) return '';

        const exact = entries.find(([, p]) =>
            p.format === format
            && (!level || !p.level || p.level === level)
            && (!kategori || p.kategori === kategori)
        );
        if (exact) return exact[0];

        const matchFormatAndCat = entries.find(([, p]) =>
            p.format === format && (!kategori || p.kategori === kategori)
        );
        if (matchFormatAndCat) return matchFormatAndCat[0];

        const matchFormatAndLevel = entries.find(([, p]) =>
            p.format === format && (!level || !p.level || p.level === level)
        );
        if (matchFormatAndLevel) return matchFormatAndLevel[0];

        const matchFormat = entries.find(([, p]) => p.format === format);
        return matchFormat ? matchFormat[0] : entries[0][0];
    },

    onItemTierChange(item) {
        const prevKind = this.clientSourceKind;
        item.service_package_key = this.defaultPackageForTier(item.service_tier);
        this.syncSessionTypeForPackages();
        if (item === this.items[0]) {
            this.syncModeAndSourceFromPrimaryPackage(prevKind);
        }
    },

    onItemFormatChange(item, newFormat) {
        const prevKind = this.clientSourceKind;
        const cur = this.packageMeta(item) || {};
        item.service_package_key = this.resolvePackageKey(item.service_tier, newFormat, cur.level || '', cur.kategori || '');
        this.syncSessionTypeForPackages();
        if (item === this.items[0]) {
            this.syncModeAndSourceFromPrimaryPackage(prevKind);
        }
    },

    onItemLevelChange(item, newLevel) {
        const cur = this.packageMeta(item) || {};
        item.service_package_key = this.resolvePackageKey(item.service_tier, cur.format || '', newLevel, cur.kategori || '');
        this.syncSessionTypeForPackages();
    },

    onItemCategoryChange(item, newKategori) {
        const cur = this.packageMeta(item) || {};
        item.service_package_key = this.resolvePackageKey(item.service_tier, cur.format || '', cur.level || '', newKategori);
        this.syncSessionTypeForPackages();
    },

    isItemUcsMnaOnlineOnly(item) {
        if (item.service_tier !== 'non_industri_khusus') return false;
        const fmt = this.packageMeta(item)?.format || '';
        return fmt.startsWith('UCS-');
    },

    get isUcsMnaOnlineOnly() {
        return this.items.length > 0 && this.items.every(it => this.isItemUcsMnaOnlineOnly(it));
    },

    syncSessionTypeForPackages() {
        if (this.isUcsMnaOnlineOnly) {
            this.sessionType = 'online';
        }
    },

    itemSummaryText(item) {
        const tierLabel = this.catalog[item.service_tier]?.label || item.service_tier;
        const meta = this.packageMeta(item);
        if (!meta) return tierLabel;

        const parts = [tierLabel, this.itemMethodLabel(item)];
        if (meta.format) parts.push(meta.format);
        if (meta.level) parts.push(meta.level);
        if (meta.kategori) parts.push(meta.kategori);
        return parts.join(' · ');
    },

    itemPackageDisplayLabel(item) {
        return this.packageMeta(item)?.label || item.service_package_key;
    },

    itemUnitPrice(item) {
        return Number(this.catalog[item.service_tier]?.packages?.[item.service_package_key]?.price || 0);
    },

    get totalBasePrice() {
        return this.items.reduce((sum, it) => sum + (this.itemUnitPrice(it) * Number(it.quantity || 0)), 0);
    },

    get isAllSpecialTier() {
        return this.items.length > 0 && this.items.every(it => it.service_tier === 'non_industri_khusus');
    },

    get hasSpecialTierItem() {
        return this.items.some(it => it.service_tier === 'non_industri_khusus');
    },

    itemWorkflowProfile(it) {
        const tier = String(it?.service_tier || '').toLowerCase();
        const key = String(it?.service_package_key || '').toLowerCase();
        const session = String(this.sessionType || 'online').toLowerCase();
        if (key === 'konseling_ssct_epps') {
            return 'skorer_only';
        }
        if (tier === 'non_industri_khusus') {
            return 'skorer_editor';
        }
        if (tier === 'non_industri_bakat_minat' && session === 'online' && key.startsWith('short_')) {
            return 'skorer_editor';
        }
        return 'full';
    },

    get activeRoleMatrix() {
        const profiles = this.items.length > 0
            ? this.items.map(it => this.itemWorkflowProfile(it))
            : ['full'];
        const hasFull = profiles.includes('full');
        const hasEditorNeed = hasFull || profiles.includes('skorer_editor');
        const allSkorerOnly = profiles.every(p => p === 'skorer_only');
        const isOffline = String(this.sessionType || 'online') === 'tatap_muka';

        return {
            psikolog: hasFull,
            tester: hasFull,
            skorer_manual: true,
            skorer_software: isOffline && !allSkorerOnly,
            editor: hasEditorNeed,
            all_skorer_only: allSkorerOnly,
        };
    },

    get showTesterRole() {
        return this.showAllRolesCustom || this.activeRoleMatrix.tester;
    },

    get showSkorerSoftwareRole() {
        return this.showAllRolesCustom || this.activeRoleMatrix.skorer_software;
    },

    get showPsikologRole() {
        return this.showAllRolesCustom || this.activeRoleMatrix.psikolog;
    },

    get showEditorRole() {
        return this.showAllRolesCustom || this.activeRoleMatrix.editor;
    },

    get isSingleClientInlineMode() {
        return this.candidateRows.length === 1 && this.items.length <= 1;
    },

    get singleCandidateLabel() {
        const c = this.candidateRows[0];
        if (!c) return '';
        return c.candidate_name + (c.is_kilat ? ' · Kilat' : '');
    },

    get singleCandidatePsikologId() {
        return this.candidateRows[0]?.assigned_psikolog_id ?? '';
    },

    set singleCandidatePsikologId(val) {
        if (this.candidateRows[0]) {
            this.candidateRows[0].assigned_psikolog_id = val;
        }
    },

    get singleCandidateEditorId() {
        return this.candidateRows[0]?.assigned_editor_id ?? '';
    },

    set singleCandidateEditorId(val) {
        if (this.candidateRows[0]) {
            this.candidateRows[0].assigned_editor_id = val;
        }
    },

    get singleCandidateTargetPosition() {
        return this.candidateRows[0]?.target_position ?? '';
    },

    set singleCandidateTargetPosition(val) {
        if (this.candidateRows[0]) {
            this.candidateRows[0].target_position = val;
        }
    },

    get showCandidateAssignmentTable() {
        if (this.isSingleClientInlineMode) {
            return false;
        }
        return this.mode === 'industri' || this.items.length > 1 || this.showPsikologRole || this.showEditorRole;
    },

    get visibleBatchRoleGridClass() {
        let count = 1 + (this.showTesterRole ? 1 : 0) + (this.showSkorerSoftwareRole ? 1 : 0);
        if (this.isSingleClientInlineMode) {
            count += (this.showPsikologRole ? 1 : 0) + (this.showEditorRole ? 1 : 0);
        }
        if (count >= 5) return 'md:grid-cols-2 lg:grid-cols-3';
        if (count === 4) return 'md:grid-cols-2';
        if (count === 3) return 'md:grid-cols-3';
        if (count === 2) return 'md:grid-cols-2';
        return 'md:grid-cols-1';
    },

    get psychologistQuotaSummary() {
        const counts = {};
        this.candidateRows.forEach(c => {
            if (c.assigned_psikolog_id) {
                counts[c.assigned_psikolog_id] = (counts[c.assigned_psikolog_id] || 0) + 1;
            }
        });
        const parts = Object.entries(counts).map(([id, cnt]) => {
            const p = this.counselors.find(x => String(x.id) === String(id));
            return `${p ? p.name : 'Psikolog'} (${cnt})`;
        });
        return parts.join(', ') || '-';
    },

    get editorQuotaSummary() {
        const counts = {};
        this.candidateRows.forEach(c => {
            if (c.assigned_editor_id) {
                counts[c.assigned_editor_id] = (counts[c.assigned_editor_id] || 0) + 1;
            }
        });
        const parts = Object.entries(counts).map(([id, cnt]) => {
            const s = this.staffs.find(x => String(x.id) === String(id));
            return `${s ? s.name : 'Editor'} (${cnt})`;
        });
        return parts.join(', ') || '-';
    },

    staffNamesSummary(ids) {
        const names = (ids || [])
            .map(id => this.staffs.find(x => String(x.id) === String(id))?.name)
            .filter(Boolean);
        return names.length > 0 ? names.join(', ') : '-';
    },

    get singleCandidatePsikologName() {
        if (!this.singleCandidatePsikologId) return '-';
        return this.counselors.find(x => String(x.id) === String(this.singleCandidatePsikologId))?.name || '-';
    },

    get singleCandidateEditorName() {
        if (!this.singleCandidateEditorId) return '-';
        return this.staffs.find(x => String(x.id) === String(this.singleCandidateEditorId))?.name || '-';
    },

    get kilatPriorityInfo() {
        const kilatCounts = {};
        for (const c of this.candidateRows) {
            if (c.is_kilat && c.assigned_psikolog_id) {
                kilatCounts[c.assigned_psikolog_id] = (kilatCounts[c.assigned_psikolog_id] || 0) + 1;
            }
        }
        const multi = Object.entries(kilatCounts).filter(([, cnt]) => cnt > 1);
        if (multi.length > 0) {
            const parts = multi.map(([id, cnt]) => {
                const p = this.counselors.find(x => String(x.id) === String(id));
                return `${p ? p.name : 'Psikolog'} (${cnt} Kilat)`;
            });
            return `Catatan Kilat: ${parts.join(', ')} — seluruh kandidat Kilat akan didahulukan di urutan SLA terdepan.`;
        }
        return '';
    },

    formatRupiah(val) {
        return 'Rp ' + Number(val || 0).toLocaleString('id-ID');
    },

    attemptCancel() {
        const isDirty = this.candidateRows.length > 0
            || this.isClientEditDirty()
            || Boolean(this.companyId)
            || Boolean(this.picName)
            || Boolean(this.location)
            || Boolean(this.notes)
            || this.requiresOutgoingLetter
            || this.items.length > 1
            || this.testerIds.length > 0
            || this.skorerManualIds.length > 0
            || this.skorerSoftwareIds.length > 0;
        if (isDirty) {
            this.unsavedModalOpen = true;
            return;
        }
        window.location.href = this.pendingCancelUrl;
    }
}" class="space-y-6">

    @if($errors->any())
        <div class="bg-red-50 border border-red-200 rounded-2xl p-4 space-y-1">
            <p class="text-xs font-semibold text-red-700">Mohon perbaiki kesalahan berikut sebelum menyimpan booking:</p>
            <ul class="list-disc list-inside text-xs font-medium text-red-700 space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('psychotest-bookings.store') }}" class="space-y-6">
        @csrf
        <input type="hidden" name="mode" :value="mode">

        <datalist id="pic-name-suggestions">
            @foreach(($existingPicNames ?? collect()) as $picOption)
                <option value="{{ $picOption }}"></option>
            @endforeach
        </datalist>

        {{-- Card 1: Pilih Daftar Klien --}}
        <div class="glass-card rounded-2xl">
            <div class="px-6 py-4 bg-purple-deep/95 text-white rounded-t-2xl flex items-center justify-between gap-3">
                <h3 class="text-base font-bold text-white truncate">Pilih Daftar Klien</h3>
                <span class="text-xs text-purple-100 font-medium whitespace-nowrap"
                      x-text="isEditingClients
                        ? (draftTotalCount + ' Peserta Dipilih' + (draftKilatCount > 0 ? ' · ' + draftKilatCount + ' Kilat' : '') + ' (Mode Edit)')
                        : (candidateRows.length + ' Peserta Terpilih' + (committedKilatCount > 0 ? ' · ' + committedKilatCount + ' Kilat' : ''))"></span>
            </div>

            <div class="p-6 space-y-5">
                @if(!$isDirectNonIndustriOrWna)
                    <div class="grid grid-cols-1 gap-4"
                         :class="clientSourceKind === 'industri' ? 'md:grid-cols-3' : (clientSourceKind === 'mna' ? 'md:grid-cols-2' : 'md:grid-cols-1')">
                        <div>
                            <label class="text-xs font-medium text-slate-500 mb-1 block">Jenis Layanan Psikotes *</label>
                            <select :value="clientSourceKind" @change="onClientSourceSelect($event.target.value)"
                                class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black min-h-[42px] cursor-pointer">
                                <option value="industri">Psikotes Industri (Perusahaan)</option>
                                <option value="bakat_minat">Psikotes Non-Industri — Bakat Minat Biasa</option>
                                <option value="mna">Psikotes Non-Industri Khusus — MNA (Tanpa FRH)</option>
                                <option value="konseling_psikotes">Psikotes Non-Industri Khusus — Konseling Psikotes (SSCT - EPPS)</option>
                            </select>
                        </div>

                        <div x-show="clientSourceKind === 'industri'" x-cloak>
                            <div class="flex items-center justify-between mb-1">
                                <label class="text-xs font-medium text-slate-500 block">Perusahaan *</label>
                                <button type="button" @click="openQuickCompanyModal()"
                                    class="text-xs font-semibold text-purple-deep hover:text-orange transition cursor-pointer">
                                    + Perusahaan Baru
                                </button>
                            </div>
                            <select name="company_id" x-model="companyId" @change="onCompanyChange()"
                                :disabled="clientSourceKind !== 'industri'" :required="clientSourceKind === 'industri'"
                                class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black min-h-[42px]">
                                <option value="">-- Pilih Perusahaan --</option>
                                <template x-for="comp in companies" :key="comp.id">
                                    <option :value="comp.id" x-text="comp.name + ' (' + (comp.category === 'kerja_sama' ? 'Kerja Sama' : 'Umum') + ')'"></option>
                                </template>
                            </select>
                        </div>

                        <div x-show="clientSourceKind === 'industri' || clientSourceKind === 'mna'" x-cloak>
                            <label class="text-xs font-medium text-slate-500 mb-1 block"
                                   x-text="clientSourceKind === 'mna' ? 'Nama PIC (MNA / Prodi / Koordinator)' : 'Nama PIC (Perusahaan)'"></label>
                            <input type="text" name="pic_name" x-model="picName" list="pic-name-suggestions"
                                :disabled="clientSourceKind !== 'industri' && clientSourceKind !== 'mna'"
                                :placeholder="clientSourceKind === 'mna' ? 'Contoh: Ibu Nana (PIC MNA)' : 'Contoh: Ibu Nini (HRD)'"
                                class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black min-h-[42px]">
                        </div>
                    </div>
                @else
                    <div x-show="clientSourceKind === 'mna'" x-cloak>
                        <label class="text-xs font-medium text-slate-500 mb-1 block">Nama PIC (MNA / Prodi / Koordinator)</label>
                        <input type="text" name="pic_name" x-model="picName" list="pic-name-suggestions"
                            :disabled="clientSourceKind !== 'mna'"
                            placeholder="Contoh: Ibu Nana (PIC MNA)"
                            class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black min-h-[42px]">
                    </div>
                @endif

                {{-- Unified Section: Daftar Peserta (Kontekstual per Jalur Layanan, Struktur 3 Kolom Identik) --}}
                <div class="space-y-3">
                    {{-- Toolbar Kontekstual Mode Edit --}}
                    <div x-show="isEditingClients" x-cloak class="flex flex-wrap items-center justify-between gap-3 pb-1">
                        {{-- Sisi Kiri Toolbar: Filter Formulir / Pencarian Klien Konseling / Keterangan MNA --}}
                        <div class="flex flex-wrap items-center gap-2.5 flex-1 min-w-0">
                            <template x-if="clientSourceKind === 'mna'">
                                <p class="text-xs font-medium text-slate-500">
                                    Input daftar nama peserta langsung dari data MNA (tanpa FRH) — setiap peserta otomatis tercatat ke Daftar Klien untuk rekap bulanan.
                                </p>
                            </template>

                            <template x-if="clientSourceKind !== 'mna'">
                                <div class="flex flex-wrap items-center gap-2.5 flex-1 min-w-0">
                                    <div class="relative w-full sm:w-64">
                                        <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                                        <input type="text" x-model="formSearch"
                                            :placeholder="clientSourceKind === 'konseling_psikotes' ? 'Cari nama klien konseling...' : 'Cari nama klien...'"
                                            class="w-full h-[42px] pl-10 pr-9 rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-purple-deep">
                                        <button type="button" x-show="formSearch.length > 0" x-cloak @click="formSearch = ''"
                                                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-purple-deep transition cursor-pointer" title="Hapus pencarian">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                        </button>
                                    </div>

                                    <select x-show="clientSourceKind === 'industri' || clientSourceKind === 'bakat_minat'"
                                            x-model="formTypeFilter" aria-label="Filter Jenis Formulir"
                                            class="h-[42px] px-3.5 rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep cursor-pointer">
                                        <option value="">Semua Jenis Formulir</option>
                                        <template x-for="opt in formTypeFilterOptions" :key="opt.value">
                                            <option :value="opt.value" x-text="opt.label"></option>
                                        </template>
                                    </select>

                                    <div x-show="clientSourceKind === 'industri' || clientSourceKind === 'bakat_minat'"
                                         @date-range-changed="formDateFrom = $event.detail.from; formDateTo = $event.detail.to">
                                        <x-ui.date-range-picker
                                            mode="alpine"
                                            placeholder="Semua Tanggal"
                                        />
                                    </div>

                                    <div class="inline-flex items-center p-1 rounded-lg bg-slate-50 border border-slate-200 h-[42px]">
                                        <button type="button" @click="clientListFilter = 'all'"
                                                class="h-[32px] px-3 rounded-md text-xs font-semibold transition cursor-pointer whitespace-nowrap"
                                                :class="clientListFilter === 'all' ? 'bg-purple-deep text-white shadow-xs' : 'text-black hover:text-purple-deep'"
                                                x-text="'Semua (' + (clientSourceKind === 'konseling_psikotes' ? counselingClients.length : availableFormsForMode.length) + ')'"></button>
                                        <button type="button" @click="clientListFilter = 'selected'"
                                                class="h-[32px] px-3 rounded-md text-xs font-semibold transition cursor-pointer whitespace-nowrap"
                                                :class="clientListFilter === 'selected' ? 'bg-purple-deep text-white shadow-xs' : 'text-black hover:text-purple-deep'"
                                                x-text="'Terpilih (' + draftTotalCount + ')'"></button>
                                    </div>

                                    <button type="button" x-show="hasActiveClientFilters" x-cloak @click="resetClientFilters()"
                                            class="h-[42px] px-3.5 rounded-lg bg-white hover:bg-purple-50 border border-[#D9C2F0] text-purple-deep text-xs font-semibold shadow-xs transition cursor-pointer whitespace-nowrap">
                                        Reset
                                    </button>
                                </div>
                            </template>
                        </div>

                        {{-- Sisi Kanan Toolbar: Aksi Tambah Slot (Hanya Industri & MNA) / Pilih Semua --}}
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <button type="button" x-show="clientSourceKind === 'industri' || clientSourceKind === 'mna'" x-cloak @click="addDraftManualCandidate()"
                                    class="h-[42px] px-3.5 rounded-lg bg-white hover:bg-purple-50 border border-[#D9C2F0] text-purple-deep text-xs font-semibold shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer whitespace-nowrap">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                                <span x-text="clientSourceKind === 'industri' ? 'Tambah Kandidat (Belum Isi Form)' : 'Tambah Peserta MNA'"></span>
                            </button>
                            <button type="button" x-show="(clientSourceKind === 'industri' || clientSourceKind === 'bakat_minat') && filteredForms.length > 1" @click="toggleSelectAllVisibleForms()"
                                    class="h-[42px] px-3.5 rounded-lg bg-white hover:bg-purple-50 border border-[#D9C2F0] text-black hover:text-purple-deep text-xs font-semibold shadow-xs transition cursor-pointer whitespace-nowrap"
                                    x-text="areAllVisibleFormsSelected ? 'Batal Pilih Semua' : 'Pilih Semua'"></button>
                        </div>
                    </div>

                    {{-- Kontainer Scroll Terpadu (Sticky Header + Daftar Mode View / Mode Edit Sejajar 0px Shift) --}}
                    <div class="overflow-y-auto custom-scrollbar pr-1"
                         :class="isEditingClients ? 'max-h-80' : 'max-h-64'">
                        {{-- Header Label Kolom Sticky (Identik & Selalu Sejajar Saat Scrollbar Muncul) --}}
                        <div x-show="isEditingClients || committedClientDisplayRows.length > 0"
                             class="hidden lg:grid lg:grid-cols-[minmax(0,1fr)_96px_268px] gap-3 sticky top-0 z-10 bg-white pb-2">
                            <div class="px-3.5 grid grid-cols-[minmax(0,1.35fr)_minmax(0,1.2fr)_minmax(0,0.95fr)] gap-4">
                                <span class="text-xs font-medium text-slate-500">Nama Klien</span>
                                <span class="text-xs font-medium text-slate-500"
                                      x-text="clientSourceKind === 'industri' ? 'Posisi / Formulir' : (clientSourceKind === 'mna' ? 'Prodi / Keterangan' : (clientSourceKind === 'konseling_psikotes' ? 'Keterangan Layanan' : 'Jenis Formulir'))"></span>
                                <span class="text-xs font-medium text-slate-500"
                                      x-text="clientSourceKind === 'mna' ? 'Sumber Data' : (clientSourceKind === 'konseling_psikotes' ? 'Sesi / Terdaftar' : 'Waktu Masuk Formulir')"></span>
                            </div>
                            <span class="text-xs font-medium text-slate-500">Prioritas</span>
                            <span class="text-xs font-medium text-slate-500">Aksi</span>
                        </div>

                        {{-- MODE VIEW (Read-Only): Kotak Data Klien + Field Prioritas Terpisah + Aksi --}}
                        <div x-show="!isEditingClients" class="space-y-2.5">
                            <template x-for="row in committedClientDisplayRows" :key="row.key">
                                <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_96px_268px] gap-3 items-center">
                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-[minmax(0,1.35fr)_minmax(0,1.2fr)_minmax(0,0.95fr)] gap-2 sm:gap-4 items-center">
                                        <div class="min-w-0">
                                            <span class="lg:hidden text-[11px] font-medium text-slate-500 block">Nama Klien</span>
                                            <span class="text-sm font-medium text-black truncate block" x-text="row.name"></span>
                                        </div>
                                        <div class="min-w-0">
                                            <span class="lg:hidden text-[11px] font-medium text-slate-500 block"
                                                  x-text="clientSourceKind === 'industri' ? 'Posisi / Formulir' : (clientSourceKind === 'mna' ? 'Prodi / Keterangan' : (clientSourceKind === 'konseling_psikotes' ? 'Keterangan Layanan' : 'Jenis Formulir'))"></span>
                                            <span class="text-sm font-medium text-black truncate block" x-text="row.typeLabel"></span>
                                        </div>
                                        <div class="min-w-0">
                                            <span class="lg:hidden text-[11px] font-medium text-slate-500 block"
                                                  x-text="clientSourceKind === 'mna' ? 'Sumber Data' : (clientSourceKind === 'konseling_psikotes' ? 'Sesi / Terdaftar' : 'Waktu Masuk Formulir')"></span>
                                            <span class="text-sm font-medium text-black truncate block" x-text="row.createdAt"></span>
                                        </div>
                                    </div>
                                    <div class="min-w-0">
                                        <span class="lg:hidden text-[11px] font-medium text-slate-500 mb-1 block">Prioritas</span>
                                        <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center">
                                            <span x-show="row.isKilat" x-cloak class="inline-flex items-center gap-1.5 text-sm font-medium text-orange whitespace-nowrap">
                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                                                <span>Kilat</span>
                                            </span>
                                            <span x-show="!row.isKilat" class="text-sm font-medium text-black whitespace-nowrap">Reguler</span>
                                        </div>
                                    </div>
                                    <div>
                                        <template x-if="row.rowKind === 'form' && row.formObj">
                                            <div class="grid grid-cols-2 gap-2">
                                                <button type="button" @click="openBiodataModal(row.formObj)"
                                                        class="w-full h-[42px] px-3 rounded-lg bg-white hover:bg-purple-50 border border-[#D9C2F0] text-purple-deep text-xs font-semibold shadow-xs transition inline-flex items-center justify-center gap-1.5 cursor-pointer whitespace-nowrap">
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                                    <span>Lihat Biodata</span>
                                                </button>
                                                <a :href="row.formObj.form_log_url" target="_blank" rel="noopener noreferrer"
                                                   class="w-full h-[42px] px-3 rounded-lg bg-white hover:bg-purple-50 border border-[#D9C2F0] text-purple-deep text-xs font-semibold shadow-xs transition inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                                                    <span>Lihat Formulir</span>
                                                </a>
                                            </div>
                                        </template>
                                        <template x-if="row.rowKind === 'counseling' && row.profileUrl">
                                            <a :href="row.profileUrl" target="_blank" rel="noopener noreferrer"
                                               class="w-full h-[42px] px-3.5 rounded-lg bg-white hover:bg-purple-50 border border-[#D9C2F0] text-purple-deep text-xs font-semibold shadow-xs transition inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                                <span>Buka Profil Klien</span>
                                            </a>
                                        </template>
                                        <template x-if="row.rowKind === 'manual'">
                                            <div class="w-full h-[42px] px-3.5 rounded-lg bg-slate-50 border border-slate-100 flex items-center justify-center text-xs font-medium text-slate-500 whitespace-nowrap"
                                                 x-text="clientSourceKind === 'industri' ? 'Menunggu formulir susulan' : 'Tercatat ke Daftar Klien'"></div>
                                        </template>
                                    </div>
                                </div>
                            </template>

                            <div x-show="committedClientDisplayRows.length === 0" x-cloak
                                 class="px-4 py-6 bg-slate-50 rounded-lg border border-slate-100 text-center text-sm font-medium text-slate-500">
                                Belum ada peserta terpilih. Klik &ldquo;+ Pilih Peserta&rdquo; untuk memilih klien.
                            </div>
                        </div>

                        {{-- MODE EDIT / UBAH PESERTA (Editable): 100% Kontekstual Mengikuti Jenis Layanan --}}
                        <div x-show="isEditingClients" x-cloak class="space-y-2.5">
                            {{-- 1. Slot Manual: Hanya untuk Industri (Belum Isi Form) & MNA (Tanpa FRH) --}}
                            <template x-if="(clientSourceKind === 'industri' || clientSourceKind === 'mna') && draftManualCandidates.length > 0">
                                <div class="space-y-2.5">
                                    <template x-for="(mc, mIdx) in draftManualCandidates" :key="mc.uid">
                                        <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_96px_268px] gap-3 items-center">
                                            <div class="px-3.5 py-2 rounded-lg border border-[#D9C2F0] ring-1 ring-purple-deep/20 bg-white min-h-[42px] grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-[minmax(0,1.35fr)_minmax(0,1.2fr)_minmax(0,0.95fr)] gap-2 sm:gap-3 items-center">
                                                <div class="min-w-0">
                                                    <span class="lg:hidden text-[11px] font-medium text-slate-500 mb-0.5 block">Nama Peserta *</span>
                                                    <input type="text" x-model="mc.candidate_name" @input="draftClientError = ''"
                                                           :placeholder="clientSourceKind === 'industri' ? 'Nama lengkap kandidat *' : 'Nama lengkap peserta MNA *'"
                                                           class="w-full px-2.5 py-1.5 rounded-md border border-[#D9C2F0] bg-white text-sm font-medium text-black placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-purple-deep">
                                                </div>
                                                <div class="min-w-0">
                                                    <span class="lg:hidden text-[11px] font-medium text-slate-500 mb-0.5 block" x-text="clientSourceKind === 'industri' ? 'Posisi / Jabatan' : 'Prodi / Keterangan'"></span>
                                                    <input type="text" x-model="mc.target_position"
                                                           :placeholder="clientSourceKind === 'industri' ? 'Posisi / Jabatan (opsional)' : 'Prodi / Keterangan (opsional)'"
                                                           class="w-full px-2.5 py-1.5 rounded-md border border-slate-200 bg-white text-sm font-medium text-black placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-purple-deep">
                                                </div>
                                                <div class="min-w-0">
                                                    <span class="lg:hidden text-[11px] font-medium text-slate-500 block">Status Formulir</span>
                                                    <span class="text-xs font-medium text-slate-500 truncate block"
                                                          x-text="clientSourceKind === 'industri' ? 'Belum Isi Form (Susulan)' : 'Data MNA (Tanpa FRH)'"></span>
                                                </div>
                                            </div>
                                            <div class="min-w-0">
                                                <span class="lg:hidden text-[11px] font-medium text-slate-500 mb-1 block">Prioritas</span>
                                                <label class="w-full px-3.5 py-2.5 rounded-lg border min-h-[42px] flex items-center gap-2 text-sm font-medium cursor-pointer select-none transition bg-white"
                                                       :class="mc.is_kilat ? 'border-orange/60 ring-1 ring-orange/25 text-orange' : 'border-[#D9C2F0] text-black hover:border-purple-deep'">
                                                    <input type="checkbox" x-model="mc.is_kilat"
                                                           class="w-4 h-4 rounded border-slate-300 text-orange focus:ring-orange shrink-0 cursor-pointer">
                                                    <span class="whitespace-nowrap">Kilat</span>
                                                </label>
                                            </div>
                                            <div>
                                                <button type="button" @click="removeDraftManualCandidate(mIdx)"
                                                        class="w-full h-[42px] px-3.5 rounded-lg bg-red-500 hover:bg-red-600 text-white text-xs font-semibold shadow-xs transition inline-flex items-center justify-center gap-1.5 cursor-pointer whitespace-nowrap">
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                                                    <span>Hapus Slot</span>
                                                </button>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </template>

                            {{-- 2. Daftar Klien Konseling Terdaftar: Hanya untuk Konseling Psikotes (SSCT - EPPS) --}}
                            <template x-if="clientSourceKind === 'konseling_psikotes'">
                                <div class="space-y-2.5">
                                    <template x-for="cl in filteredCounselingClients" :key="'edit-counseling-' + cl.id">
                                        <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_96px_268px] gap-3 items-center">
                                            <div @click="toggleDraftCounselingClientCheck(cl.id)"
                                                 class="px-3.5 py-2.5 rounded-lg border min-h-[42px] grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-[minmax(0,1.35fr)_minmax(0,1.2fr)_minmax(0,0.95fr)] gap-2 sm:gap-4 items-center cursor-pointer transition"
                                                 :class="draftSelectedCounselingClientIds.includes(Number(cl.id)) ? 'bg-white border-[#D9C2F0] ring-1 ring-purple-deep/20' : 'bg-white border-slate-200 hover:border-[#D9C2F0]'">
                                                <div class="flex items-center gap-2.5 min-w-0">
                                                    <input type="checkbox" :checked="draftSelectedCounselingClientIds.includes(Number(cl.id))" @click.stop @change="toggleDraftCounselingClientCheck(cl.id)"
                                                           class="w-4 h-4 rounded border-slate-300 text-purple-deep focus:ring-purple-deep shrink-0 cursor-pointer">
                                                    <div class="min-w-0">
                                                        <span class="lg:hidden text-[11px] font-medium text-slate-500 block">Nama Klien</span>
                                                        <span class="text-sm font-medium text-black truncate block" x-text="cl.name"></span>
                                                    </div>
                                                </div>
                                                <div class="min-w-0">
                                                    <span class="lg:hidden text-[11px] font-medium text-slate-500 block">Keterangan Layanan</span>
                                                    <span class="text-sm font-medium text-black truncate block" x-text="cl.latest_label"></span>
                                                </div>
                                                <div class="min-w-0">
                                                    <span class="lg:hidden text-[11px] font-medium text-slate-500 block">Sesi / Terdaftar</span>
                                                    <span class="text-sm font-medium text-black truncate block" x-text="cl.latest_date"></span>
                                                </div>
                                            </div>
                                            <div class="min-w-0">
                                                <span class="lg:hidden text-[11px] font-medium text-slate-500 mb-1 block">Prioritas</span>
                                                <template x-if="draftSelectedCounselingClientIds.includes(Number(cl.id))">
                                                    <label class="w-full px-3.5 py-2.5 rounded-lg border min-h-[42px] flex items-center gap-2 text-sm font-medium cursor-pointer select-none transition bg-white"
                                                           :class="draftKilatCounselingClientIds.includes(Number(cl.id)) ? 'border-orange/60 ring-1 ring-orange/25 text-orange' : 'border-[#D9C2F0] text-black hover:border-purple-deep'">
                                                        <input type="checkbox" :checked="draftKilatCounselingClientIds.includes(Number(cl.id))" @change="toggleDraftCounselingKilat(cl.id)"
                                                               class="w-4 h-4 rounded border-slate-300 text-orange focus:ring-orange shrink-0 cursor-pointer">
                                                        <span class="whitespace-nowrap">Kilat</span>
                                                    </label>
                                                </template>
                                                <template x-if="!draftSelectedCounselingClientIds.includes(Number(cl.id))">
                                                    <div class="w-full px-3.5 py-2.5 rounded-lg border border-slate-100 bg-slate-50 min-h-[42px] flex items-center text-sm font-medium text-slate-400 select-none">
                                                        -
                                                    </div>
                                                </template>
                                            </div>
                                            <div>
                                                <a :href="cl.profile_url" target="_blank" rel="noopener noreferrer"
                                                   class="w-full h-[42px] px-3.5 rounded-lg bg-white hover:bg-purple-50 border border-[#D9C2F0] text-purple-deep text-xs font-semibold shadow-xs transition inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                                    <span>Buka Profil Klien</span>
                                                </a>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </template>

                            {{-- 3. Daftar Formulir Masuk: Hanya untuk Industri & Non-Industri Bakat Minat Biasa --}}
                            <template x-if="clientSourceKind === 'industri' || clientSourceKind === 'bakat_minat'">
                                <div class="space-y-2.5">
                                    <template x-for="f in filteredForms" :key="'edit-form-' + f.id">
                                        <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_96px_268px] gap-3 items-center">
                                            <div @click="toggleDraftFormCheck(f.id)"
                                                 class="px-3.5 py-2.5 rounded-lg border min-h-[42px] grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-[minmax(0,1.35fr)_minmax(0,1.2fr)_minmax(0,0.95fr)] gap-2 sm:gap-4 items-center cursor-pointer transition"
                                                 :class="draftSelectedFormIds.includes(Number(f.id)) ? 'bg-white border-[#D9C2F0] ring-1 ring-purple-deep/20' : 'bg-white border-slate-200 hover:border-[#D9C2F0]'">
                                                <div class="flex items-center gap-2.5 min-w-0">
                                                    <input type="checkbox" :checked="draftSelectedFormIds.includes(Number(f.id))" @click.stop @change="toggleDraftFormCheck(f.id)"
                                                           class="w-4 h-4 rounded border-slate-300 text-purple-deep focus:ring-purple-deep shrink-0 cursor-pointer">
                                                    <div class="min-w-0">
                                                        <span class="lg:hidden text-[11px] font-medium text-slate-500 block">Nama Klien</span>
                                                        <span class="text-sm font-medium text-black truncate block" x-text="f.client_name"></span>
                                                    </div>
                                                </div>
                                                <div class="min-w-0">
                                                    <span class="lg:hidden text-[11px] font-medium text-slate-500 block" x-text="clientSourceKind === 'industri' ? 'Posisi / Formulir' : 'Jenis Formulir'"></span>
                                                    <span class="text-sm font-medium text-black truncate block" x-text="f.form_type === 'industri' ? (f.target_position || f.form_type_label) : f.form_type_label"></span>
                                                </div>
                                                <div class="min-w-0">
                                                    <span class="lg:hidden text-[11px] font-medium text-slate-500 block">Waktu Masuk Formulir</span>
                                                    <span class="text-sm font-medium text-black truncate block" x-text="f.created_at || '-'"></span>
                                                </div>
                                            </div>
                                            <div class="min-w-0">
                                                <span class="lg:hidden text-[11px] font-medium text-slate-500 mb-1 block">Prioritas</span>
                                                <template x-if="draftSelectedFormIds.includes(Number(f.id))">
                                                    <label class="w-full px-3.5 py-2.5 rounded-lg border min-h-[42px] flex items-center gap-2 text-sm font-medium cursor-pointer select-none transition bg-white"
                                                           :class="draftKilatFormIds.includes(Number(f.id)) ? 'border-orange/60 ring-1 ring-orange/25 text-orange' : 'border-[#D9C2F0] text-black hover:border-purple-deep'">
                                                        <input type="checkbox" :checked="draftKilatFormIds.includes(Number(f.id))" @change="toggleDraftKilat(f.id)"
                                                               class="w-4 h-4 rounded border-slate-300 text-orange focus:ring-orange shrink-0 cursor-pointer">
                                                        <span class="whitespace-nowrap">Kilat</span>
                                                    </label>
                                                </template>
                                                <template x-if="!draftSelectedFormIds.includes(Number(f.id))">
                                                    <div class="w-full px-3.5 py-2.5 rounded-lg border border-slate-100 bg-slate-50 min-h-[42px] flex items-center text-sm font-medium text-slate-400 select-none">
                                                        -
                                                    </div>
                                                </template>
                                            </div>
                                            <div class="grid grid-cols-2 gap-2">
                                                <button type="button" @click="openBiodataModal(f)"
                                                        class="w-full h-[42px] px-3 rounded-lg bg-white hover:bg-purple-50 border border-[#D9C2F0] text-purple-deep text-xs font-semibold shadow-xs transition inline-flex items-center justify-center gap-1.5 cursor-pointer whitespace-nowrap">
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                                    <span>Lihat Biodata</span>
                                                </button>
                                                <a :href="f.form_log_url" target="_blank" rel="noopener noreferrer"
                                                   class="w-full h-[42px] px-3 rounded-lg bg-white hover:bg-purple-50 border border-[#D9C2F0] text-purple-deep text-xs font-semibold shadow-xs transition inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                                                    <span>Lihat Formulir</span>
                                                </a>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </template>

                            {{-- Empty State Kontekstual --}}
                            <div x-show="(clientSourceKind === 'mna' ? draftManualCandidates.length === 0 : (clientSourceKind === 'konseling_psikotes' ? filteredCounselingClients.length === 0 : (filteredForms.length === 0 && !(clientSourceKind === 'industri' && draftManualCandidates.length > 0))))"
                                 class="px-4 py-6 bg-slate-50 rounded-lg border border-slate-100 text-center text-xs font-medium text-slate-500"
                                 x-text="clientSourceKind === 'mna'
                                    ? 'Belum ada peserta MNA ditambahkan. Klik tombol + Tambah Peserta MNA di atas.'
                                    : (clientSourceKind === 'konseling_psikotes'
                                        ? (clientListFilter === 'selected' ? 'Belum ada klien konseling yang dicentang.' : 'Tidak ada klien konseling terdaftar yang cocok.')
                                        : (clientListFilter === 'selected'
                                            ? 'Belum ada peserta yang dipilih.'
                                            : (clientSourceKind === 'industri'
                                                ? 'Belum ada formulir masuk yang cocok. Gunakan tombol + Tambah Kandidat (Belum Isi Form) bila kandidat perusahaan belum mengisi formulir.'
                                                : 'Tidak ada formulir belum dibooking yang cocok.')))">
                            </div>
                        </div>
                    </div>

                    {{-- Footer Action Bar Card 1 (Konsisten di Kedua Mode) --}}
                    <div class="pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                        {{-- Sisi Kiri: Info / Error --}}
                        <div class="min-w-0">
                            <p x-show="!isEditingClients" class="text-xs font-medium text-slate-500"
                               x-text="candidateRows.length > 0 ? (candidateRows.length + ' peserta terpilih untuk sesi psikotes ini.') : 'Belum ada peserta dipilih.'"></p>
                            <p x-show="isEditingClients && !draftClientError" x-cloak class="text-xs font-medium text-slate-500"
                               x-text="draftTotalCount + ' peserta dipilih — simpan pilihan klien untuk melanjutkan ke tahap berikutnya.'"></p>
                            <p x-show="isEditingClients && draftClientError" x-cloak class="text-xs font-medium text-red-600"
                               x-text="draftClientError"></p>
                        </div>

                        {{-- Sisi Kanan: Tombol Aksi Mode View vs Mode Edit --}}
                        <div x-show="!isEditingClients" class="flex items-center gap-2.5 shrink-0">
                            <button type="button" @click="enterClientEditMode()"
                                    class="h-[40px] px-4 rounded-lg bg-white hover:bg-purple-50 border border-[#D9C2F0] text-purple-deep text-xs font-semibold shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer whitespace-nowrap">
                                <svg x-show="candidateRows.length > 0" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                <span x-text="candidateRows.length > 0 ? 'Edit / Ubah Peserta' : '+ Pilih Peserta'"></span>
                            </button>
                        </div>

                        <div x-show="isEditingClients" x-cloak class="flex items-center gap-2.5 shrink-0">
                            <button type="button" x-show="candidateRows.length > 0" @click="requestCancelClientEdit()"
                                    class="h-[40px] px-4 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs shadow-xs transition cursor-pointer whitespace-nowrap">
                                Batal
                            </button>
                            <button type="button" @click="saveClientSelection()"
                                    class="h-[40px] px-4 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer whitespace-nowrap">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                                <span>Simpan Pilihan Klien</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Card 2: Paket & Tarif Layanan --}}
        <div class="glass-card rounded-2xl overflow-hidden transition-opacity duration-200"
             :class="isEditingClients ? 'opacity-50 pointer-events-none select-none' : ''"
             :inert="isEditingClients">
            <div class="px-6 py-4 bg-purple-deep/95 text-white flex items-center justify-between gap-3">
                <h3 class="text-base font-bold text-white truncate">Paket &amp; Tarif Layanan</h3>
                <span class="text-xs text-purple-100 font-medium whitespace-nowrap"
                      x-text="'Estimasi Harga Dasar: ' + formatRupiah(totalBasePrice)"></span>
            </div>

            <div class="p-6 space-y-4">
                <div x-show="isMultiPackageMode" x-cloak class="flex items-center justify-end">
                    <button type="button" @click="addItem()"
                            class="h-[36px] px-3.5 rounded-lg bg-white hover:bg-purple-50 border border-[#D9C2F0] text-purple-deep text-xs font-semibold shadow-xs transition cursor-pointer whitespace-nowrap">
                        + Tambah Paket / Level
                    </button>
                </div>

                <div class="space-y-4">
                    <template x-for="(item, idx) in items" :key="idx">
                        <div class="space-y-3" :class="idx > 0 ? 'pt-4 border-t border-slate-100' : ''">
                            <input type="hidden" :name="`items[${idx}][service_package_key]`" :value="item.service_package_key">

                            {{-- Baris Atas: Layanan (Locked) + Dropdown 1-to-1 Kolom Pricelist (Non-Industri = 5 kolom; Industri = 6 kolom; +Jumlah Peserta bila Batch) --}}
                            <div class="grid grid-cols-1 gap-4 items-end"
                                 :class="item.service_tier === 'industri'
                                    ? (isMultiPackageMode ? 'sm:grid-cols-2 lg:grid-cols-7' : 'sm:grid-cols-2 lg:grid-cols-6')
                                    : (isMultiPackageMode ? 'sm:grid-cols-2 lg:grid-cols-6' : 'sm:grid-cols-2 lg:grid-cols-5')">
                                {{-- Kolom 1: Layanan (Locked: Psikotes) --}}
                                <div>
                                    <label class="text-xs font-medium text-slate-500 mb-1 block">Layanan</label>
                                    <div class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black h-[42px] flex items-center select-none cursor-not-allowed">
                                        Psikotes
                                    </div>
                                </div>

                                {{-- Kolom 2: Jenis --}}
                                <div>
                                    <label class="text-xs font-medium text-slate-500 mb-1 block">Jenis *</label>
                                    <select :name="`items[${idx}][service_tier]`" x-model="item.service_tier"
                                        @change="onItemTierChange(item)"
                                        class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep cursor-pointer">
                                        <template x-for="tOpt in tierOptionsForMode" :key="tOpt.value">
                                            <option :value="tOpt.value" :selected="item.service_tier === tOpt.value" x-text="tOpt.label"></option>
                                        </template>
                                    </select>
                                </div>

                                {{-- Kolom 3: Metode --}}
                                <div>
                                    <label class="text-xs font-medium text-slate-500 mb-1 block">Metode *</label>
                                    <select :value="itemMethodValue(item)"
                                        @change="onItemMethodChange(item, $event.target.value)"
                                        class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep cursor-pointer">
                                        <template x-for="mOpt in tierMethodOptions(item.service_tier)" :key="mOpt.value">
                                            <option :value="mOpt.value" :selected="itemMethodValue(item) === mOpt.value" x-text="mOpt.label"></option>
                                        </template>
                                    </select>
                                </div>

                                {{-- Kolom 4: Format --}}
                                <div>
                                    <label class="text-xs font-medium text-slate-500 mb-1 block">Format *</label>
                                    <select :value="packageMeta(item)?.format || ''"
                                        @change="onItemFormatChange(item, $event.target.value)"
                                        class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep cursor-pointer">
                                        <template x-for="fmt in tierFormatsForItem(item)" :key="fmt">
                                            <option :value="fmt" :selected="(packageMeta(item)?.format || '') === fmt" x-text="fmt"></option>
                                        </template>
                                    </select>
                                </div>

                                {{-- Kolom 5 (Khusus Industri): Level --}}
                                <div x-show="item.service_tier === 'industri'" x-cloak>
                                    <label class="text-xs font-medium text-slate-500 mb-1 block">Level *</label>
                                    <select :value="packageMeta(item)?.level || ''"
                                        @change="onItemLevelChange(item, $event.target.value)"
                                        class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep cursor-pointer">
                                        <template x-for="lvl in tierLevelsForFormat(item.service_tier, packageMeta(item)?.format || '')" :key="lvl">
                                            <option :value="lvl" :selected="(packageMeta(item)?.level || '') === lvl" x-text="lvl"></option>
                                        </template>
                                    </select>
                                </div>

                                {{-- Kolom 6: Kategori --}}
                                <div>
                                    <label class="text-xs font-medium text-slate-500 mb-1 block">Kategori *</label>
                                    <select :value="packageMeta(item)?.kategori || ''"
                                        @change="onItemCategoryChange(item, $event.target.value)"
                                        class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep cursor-pointer">
                                        <template x-for="kat in tierCategoriesForSelection(item.service_tier, packageMeta(item)?.format || '', packageMeta(item)?.level || '')" :key="kat">
                                            <option :value="kat" :selected="(packageMeta(item)?.kategori || '') === kat" x-text="kat"></option>
                                        </template>
                                    </select>
                                </div>

                                {{-- Jumlah Peserta (Otomatis tampil hanya saat batch > 1 peserta atau > 1 paket) --}}
                                <div x-show="isMultiPackageMode" x-cloak>
                                    <label class="text-xs font-medium text-slate-500 mb-1 block">Jumlah Peserta *</label>
                                    <input type="number" min="0" :name="`items[${idx}][quantity]`" x-model="item.quantity"
                                        class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                                </div>
                            </div>

                            {{-- Baris Tengah & Bawah: Paket Terpilih lalu Total Tarif tepat di bawahnya (Full Width) --}}
                            <div class="space-y-3">
                                <div>
                                    <span class="text-xs font-medium text-slate-500 mb-1 block">Paket Terpilih</span>
                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black"
                                         x-text="itemSummaryText(item)"></div>
                                </div>

                                <div>
                                    <span class="text-xs font-medium text-slate-500 mb-1 block">Total Tarif</span>
                                    <div class="flex items-center gap-2">
                                        <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black flex-1"
                                             x-text="Number(item.quantity || 0) > 1
                                                ? (item.quantity + ' × ' + formatRupiah(itemUnitPrice(item)) + ' = ' + formatRupiah(itemUnitPrice(item) * Number(item.quantity || 0)))
                                                : formatRupiah(itemUnitPrice(item) * Number(item.quantity || 0))"></div>
                                        <button type="button" x-show="items.length > 1" x-cloak @click="removeItem(idx)" title="Hapus baris paket"
                                                class="h-[42px] px-3 rounded-lg bg-red-500 hover:bg-red-600 text-white text-xs font-semibold shadow-xs transition inline-flex items-center justify-center cursor-pointer shrink-0">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        {{-- Card 3: Jadwal & Pelaksanaan --}}
        <div class="glass-card rounded-2xl overflow-hidden transition-opacity duration-200"
             :class="isEditingClients ? 'opacity-50 pointer-events-none select-none' : ''"
             :inert="isEditingClients">
            <div class="px-6 py-4 bg-purple-deep/95 text-white flex items-center justify-between gap-3">
                <h3 class="text-base font-bold text-white truncate">Jadwal &amp; Pelaksanaan</h3>
                <span class="text-xs text-purple-100 font-medium whitespace-nowrap"
                      x-text="sessionType === 'online' ? 'Online' : 'Offline'"></span>
            </div>

            <div class="p-6">
                <input type="hidden" name="session_type" :value="sessionType">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="text-xs font-medium text-slate-500 mb-1 block">Tanggal Pelaksanaan *</label>
                        <input type="date" name="tanggal_dijadwalkan" x-model="tanggalDijadwalkan" required
                            class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                    </div>

                    <div>
                        <label class="text-xs font-medium text-slate-500 mb-1 block"
                               x-text="sessionType === 'online' ? 'Tautan Meeting' : 'Ruangan / Lokasi'"></label>
                        <input type="text" name="location" x-model="location"
                            :placeholder="sessionType === 'online' ? 'Link Zoom / Google Meet' : 'Ruang 2133 (Lt. 21)'"
                            class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black placeholder:text-slate-400 h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                    </div>
                </div>
            </div>
        </div>

        {{-- Card 4: Penugasan Tim (Matriks Baku Peran per Paket & Metode + Toggle Custom Opsional) --}}
        <div class="glass-card rounded-2xl overflow-hidden transition-opacity duration-200"
             :class="isEditingClients ? 'opacity-50 pointer-events-none select-none' : ''"
             :inert="isEditingClients">
            <div class="px-6 py-4 bg-purple-deep/95 text-white flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <h3 class="text-base font-bold text-white truncate">Penugasan Tim</h3>
                    <button type="button"
                            @click="showAllRolesCustom = !showAllRolesCustom"
                            class="px-2.5 py-1 rounded-lg bg-white/15 hover:bg-white/25 text-white text-[11px] font-semibold transition cursor-pointer whitespace-nowrap"
                            x-text="showAllRolesCustom ? 'Kembali ke Aturan Baku' : 'Tampilkan Semua Peran (Custom)'"></button>
                </div>
                <span class="text-xs text-purple-100 font-medium whitespace-nowrap"
                      x-show="showPsikologRole || showEditorRole"
                      x-text="(showPsikologRole ? 'Psikolog: ' + psychologistQuotaSummary : '') + (showPsikologRole && showEditorRole ? ' | ' : '') + (showEditorRole ? 'Editor: ' + editorQuotaSummary : '')"></span>
            </div>

            <div class="p-6 space-y-5">
                <input type="hidden" name="allow_custom_roles" :value="showAllRolesCustom ? 1 : 0">

                {{-- Canonical Hidden Inputs Kandidat (selalu sinkron baik mode 1 klien inline maupun tabel multi-klien) --}}
                <div class="hidden" aria-hidden="true">
                    <template x-for="(cand, cIdx) in candidateRows" :key="'hidden-' + cand.uid">
                        <div>
                            <input type="hidden" :name="`candidates[${cIdx}][client_id]`" :value="cand.client_id || ''">
                            <input type="hidden" :name="`candidates[${cIdx}][client_form_id]`" :value="cand.client_form_id || ''">
                            <input type="hidden" :name="`candidates[${cIdx}][candidate_name]`" :value="cand.candidate_name">
                            <input type="hidden" :name="`candidates[${cIdx}][is_kilat]`" :value="cand.is_kilat ? 1 : 0">
                            <input type="hidden" :name="`candidates[${cIdx}][target_position]`" :value="cand.target_position || ''">
                            <input type="hidden" :name="`candidates[${cIdx}][service_item_index]`" :value="cand.service_item_index ?? 0">
                            <input type="hidden" :name="`candidates[${cIdx}][assigned_psikolog_id]`" :value="cand.assigned_psikolog_id || ''">
                            <input type="hidden" :name="`candidates[${cIdx}][assigned_editor_id]`" :value="cand.assigned_editor_id || ''">
                        </div>
                    </template>
                </div>

                {{-- Penugasan Tim: 1 Klien (Checkbox multi-select & Radio single-select + hasil terpilih sejajar) vs Multi-Klien (Tim Kolektif Batch) --}}
                <div class="space-y-2.5">
                    <p x-show="showCandidateAssignmentTable && candidateRows.length > 1" x-cloak class="text-xs font-medium text-slate-500">Tim Kolektif Batch</p>
                    <div class="grid grid-cols-1 gap-4" :class="visibleBatchRoleGridClass">
                        <div class="flex flex-col gap-3" x-show="isSingleClientInlineMode && showPsikologRole" x-cloak>
                            <div class="flex-1 flex flex-col">
                                <div class="flex items-center justify-between gap-2 mb-1.5">
                                    <label class="text-xs font-medium text-slate-500 block">
                                        <span>Psikolog</span>
                                        <span class="text-slate-400" x-show="singleCandidateLabel" x-text="' — ' + singleCandidateLabel"></span>
                                        <span class="text-slate-400"> (Pilih 1)</span>
                                    </label>
                                    <button type="button"
                                            x-show="String(singleCandidatePsikologId || '') !== ''"
                                            x-cloak
                                            @click="singleCandidatePsikologId = ''"
                                            class="text-[11px] font-medium text-purple-deep hover:underline cursor-pointer shrink-0">Reset</button>
                                </div>
                                <div class="bg-slate-100/80 border border-slate-200 border-t-slate-300/90 rounded-xl p-2 shadow-[inset_0_2px_6px_rgba(15,23,42,0.09)] flex-1">
                                    <div class="max-h-52 overflow-y-auto custom-scrollbar space-y-1 pr-1">
                                        <template x-for="p in counselors" :key="'single-p-' + p.id">
                                            <label class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg transition text-sm font-medium text-black cursor-pointer"
                                                   :class="String(singleCandidatePsikologId) === String(p.id) ? 'bg-white shadow-2xs ring-1 ring-[#D9C2F0]/70' : 'hover:bg-white/75'">
                                                <input type="radio"
                                                       name="_ui_single_psikolog"
                                                       :value="String(p.id)"
                                                       :checked="String(singleCandidatePsikologId) === String(p.id)"
                                                       @change="singleCandidatePsikologId = String(p.id)"
                                                       class="w-4 h-4 border-slate-300 text-purple-deep accent-purple-deep focus:ring-purple-deep cursor-pointer shrink-0">
                                                <span x-text="p.name"></span>
                                            </label>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            <div>
                                <span class="text-xs font-medium text-slate-500 mb-1 block">Psikolog Terpilih</span>
                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black"
                                     x-text="singleCandidatePsikologName"></div>
                            </div>
                        </div>

                        <div class="flex flex-col gap-3" x-show="showTesterRole" x-cloak>
                            <div class="flex-1 flex flex-col">
                                <div class="flex items-center justify-between gap-2 mb-1.5">
                                    <label class="text-xs font-medium text-slate-500 block">Tester <span class="text-slate-400">(Bisa &gt;1)</span></label>
                                    <button type="button"
                                            x-show="testerIds.length > 0"
                                            x-cloak
                                            @click="testerIds = []"
                                            class="text-[11px] font-medium text-purple-deep hover:underline cursor-pointer shrink-0">Reset</button>
                                </div>
                                <div class="bg-slate-100/80 border border-slate-200 border-t-slate-300/90 rounded-xl p-2 shadow-[inset_0_2px_6px_rgba(15,23,42,0.09)] flex-1">
                                    <div class="max-h-52 overflow-y-auto custom-scrollbar space-y-1 pr-1">
                                        <template x-for="st in staffs" :key="'t-' + st.id">
                                            <label class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg transition text-sm font-medium text-black cursor-pointer"
                                                   :class="testerIds.map(String).includes(String(st.id)) ? 'bg-white shadow-2xs ring-1 ring-[#D9C2F0]/70' : 'hover:bg-white/75'">
                                                <input type="checkbox" name="tester_ids[]" :value="st.id" x-model="testerIds" class="w-4 h-4 rounded border-slate-300 text-purple-deep accent-purple-deep focus:ring-purple-deep cursor-pointer shrink-0">
                                                <span x-text="st.name"></span>
                                            </label>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            <div>
                                <span class="text-xs font-medium text-slate-500 mb-1 block">Tester Terpilih</span>
                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black"
                                     x-text="staffNamesSummary(testerIds)"></div>
                            </div>
                        </div>

                        <div class="flex flex-col gap-3">
                            <div class="flex-1 flex flex-col">
                                <div class="flex items-center justify-between gap-2 mb-1.5">
                                    <label class="text-xs font-medium text-slate-500 block">Skorer Manual <span class="text-slate-400">(Bisa &gt;1)</span></label>
                                    <button type="button"
                                            x-show="skorerManualIds.length > 0"
                                            x-cloak
                                            @click="skorerManualIds = []"
                                            class="text-[11px] font-medium text-purple-deep hover:underline cursor-pointer shrink-0">Reset</button>
                                </div>
                                <div class="bg-slate-100/80 border border-slate-200 border-t-slate-300/90 rounded-xl p-2 shadow-[inset_0_2px_6px_rgba(15,23,42,0.09)] flex-1">
                                    <div class="max-h-52 overflow-y-auto custom-scrollbar space-y-1 pr-1">
                                        <template x-for="st in staffs" :key="'sm-' + st.id">
                                            <label class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg transition text-sm font-medium text-black cursor-pointer"
                                                   :class="skorerManualIds.map(String).includes(String(st.id)) ? 'bg-white shadow-2xs ring-1 ring-[#D9C2F0]/70' : 'hover:bg-white/75'">
                                                <input type="checkbox" name="skorer_manual_ids[]" :value="st.id" x-model="skorerManualIds" class="w-4 h-4 rounded border-slate-300 text-purple-deep accent-purple-deep focus:ring-purple-deep cursor-pointer shrink-0">
                                                <span x-text="st.name"></span>
                                            </label>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            <div>
                                <span class="text-xs font-medium text-slate-500 mb-1 block">Skorer Manual Terpilih</span>
                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black"
                                     x-text="staffNamesSummary(skorerManualIds)"></div>
                            </div>
                        </div>

                        <div class="flex flex-col gap-3" x-show="showSkorerSoftwareRole" x-cloak>
                            <div class="flex-1 flex flex-col">
                                <div class="flex items-center justify-between gap-2 mb-1.5">
                                    <label class="text-xs font-medium text-slate-500 block">Skorer Software <span class="text-slate-400">(Bisa &gt;1)</span></label>
                                    <button type="button"
                                            x-show="skorerSoftwareIds.length > 0"
                                            x-cloak
                                            @click="skorerSoftwareIds = []"
                                            class="text-[11px] font-medium text-purple-deep hover:underline cursor-pointer shrink-0">Reset</button>
                                </div>
                                <div class="bg-slate-100/80 border border-slate-200 border-t-slate-300/90 rounded-xl p-2 shadow-[inset_0_2px_6px_rgba(15,23,42,0.09)] flex-1">
                                    <div class="max-h-52 overflow-y-auto custom-scrollbar space-y-1 pr-1">
                                        <template x-for="st in staffs" :key="'ss-' + st.id">
                                            <label class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg transition text-sm font-medium text-black cursor-pointer"
                                                   :class="skorerSoftwareIds.map(String).includes(String(st.id)) ? 'bg-white shadow-2xs ring-1 ring-[#D9C2F0]/70' : 'hover:bg-white/75'">
                                                <input type="checkbox" name="skorer_software_ids[]" :value="st.id" x-model="skorerSoftwareIds" class="w-4 h-4 rounded border-slate-300 text-purple-deep accent-purple-deep focus:ring-purple-deep cursor-pointer shrink-0">
                                                <span x-text="st.name"></span>
                                            </label>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            <div>
                                <span class="text-xs font-medium text-slate-500 mb-1 block">Skorer Software Terpilih</span>
                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black"
                                     x-text="staffNamesSummary(skorerSoftwareIds)"></div>
                            </div>
                        </div>

                        <div class="flex flex-col gap-3" x-show="isSingleClientInlineMode && showEditorRole" x-cloak>
                            <div class="flex-1 flex flex-col">
                                <div class="flex items-center justify-between gap-2 mb-1.5">
                                    <label class="text-xs font-medium text-slate-500 block">
                                        <span>Editor</span>
                                        <span class="text-slate-400" x-show="singleCandidateLabel" x-text="' — ' + singleCandidateLabel"></span>
                                        <span class="text-slate-400"> (Pilih 1)</span>
                                    </label>
                                    <button type="button"
                                            x-show="String(singleCandidateEditorId || '') !== ''"
                                            x-cloak
                                            @click="singleCandidateEditorId = ''"
                                            class="text-[11px] font-medium text-purple-deep hover:underline cursor-pointer shrink-0">Reset</button>
                                </div>
                                <div class="bg-slate-100/80 border border-slate-200 border-t-slate-300/90 rounded-xl p-2 shadow-[inset_0_2px_6px_rgba(15,23,42,0.09)] flex-1">
                                    <div class="max-h-52 overflow-y-auto custom-scrollbar space-y-1 pr-1">
                                        <template x-for="s in staffs" :key="'single-e-' + s.id">
                                            <label class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg transition text-sm font-medium text-black cursor-pointer"
                                                   :class="String(singleCandidateEditorId) === String(s.id) ? 'bg-white shadow-2xs ring-1 ring-[#D9C2F0]/70' : 'hover:bg-white/75'">
                                                <input type="radio"
                                                       name="_ui_single_editor"
                                                       :value="String(s.id)"
                                                       :checked="String(singleCandidateEditorId) === String(s.id)"
                                                       @change="singleCandidateEditorId = String(s.id)"
                                                       class="w-4 h-4 border-slate-300 text-purple-deep accent-purple-deep focus:ring-purple-deep cursor-pointer shrink-0">
                                                <span x-text="s.name"></span>
                                            </label>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            <div>
                                <span class="text-xs font-medium text-slate-500 mb-1 block">Editor Terpilih</span>
                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black"
                                     x-text="singleCandidateEditorName"></div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Jabatan Kandidat (khusus 1 klien mode Industri agar tidak perlu tabel 1 baris) --}}
                <div x-show="isSingleClientInlineMode && mode === 'industri'" x-cloak class="bg-slate-50 border border-slate-100 rounded-xl p-4 space-y-2">
                    <label class="text-xs font-medium text-slate-500 block">
                        <span>Jabatan yang Dilamar</span>
                        <span class="text-slate-400" x-show="singleCandidateLabel" x-text="' — ' + singleCandidateLabel"></span>
                    </label>
                    <input type="text"
                           :value="singleCandidateTargetPosition"
                           @input="singleCandidateTargetPosition = $event.target.value"
                           placeholder="Contoh: QC Staff / Production Staff"
                           class="w-full px-3.5 py-2.5 h-[42px] rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black">
                </div>

                <div x-show="kilatPriorityInfo" x-cloak class="p-3.5 rounded-lg bg-slate-50 border border-slate-100 text-xs font-medium text-black" x-text="kilatPriorityInfo"></div>

                {{-- Tabel Pembagian Psikolog & Editor Per Peserta (muncul otomatis saat multi-klien / multi-paket / belum pilih peserta) --}}
                <div x-show="showCandidateAssignmentTable" x-cloak class="space-y-2.5">
                    <p x-show="candidateRows.length > 1" x-cloak class="text-xs font-medium text-slate-500">Penugasan Per Peserta</p>
                    <div class="overflow-x-auto custom-scrollbar border border-slate-200 rounded-xl">
                        <table class="w-full text-[13px] font-medium">
                            <thead>
                                <tr class="bg-purple-deep/95 text-white font-semibold select-none border-b border-purple-900/30">
                                    <th class="px-4 py-3 text-left font-semibold">Nama Peserta</th>
                                    <th class="px-4 py-3 text-left font-semibold" x-show="mode === 'industri'" x-cloak>Jabatan</th>
                                    <th class="px-4 py-3 text-left font-semibold" x-show="items.length > 1" x-cloak>Paket Layanan</th>
                                    <th class="px-4 py-3 text-left font-semibold" x-show="showPsikologRole" x-cloak>Psikolog</th>
                                    <th class="px-4 py-3 text-left font-semibold" x-show="showEditorRole" x-cloak>Editor</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                <template x-for="(cand, cIdx) in candidateRows" :key="cand.uid">
                                    <tr>
                                        <td class="px-4 py-3 text-sm font-medium text-black whitespace-nowrap">
                                            <span x-text="cand.candidate_name + (cand.is_kilat ? ' · Kilat' : '')"></span>
                                        </td>
                                        <td class="px-4 py-3" x-show="mode === 'industri'" x-cloak>
                                            <input type="text" x-model="cand.target_position" placeholder="Contoh: QC Staff / Production Staff"
                                                class="w-full min-w-[180px] px-3.5 py-2.5 h-[42px] rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black">
                                        </td>
                                        <td class="px-4 py-3" x-show="items.length > 1" x-cloak>
                                            <select x-model="cand.service_item_index" @change="syncItemQuantities()"
                                                class="w-full min-w-[180px] px-3.5 py-2.5 h-[42px] rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black cursor-pointer">
                                                <template x-for="(it, iIdx) in items" :key="iIdx">
                                                    <option :value="iIdx" x-text="`Paket #${iIdx + 1}: ${itemPackageDisplayLabel(it)}`"></option>
                                                </template>
                                            </select>
                                        </td>
                                        <td class="px-4 py-3" x-show="showPsikologRole" x-cloak>
                                            <select x-model="cand.assigned_psikolog_id"
                                                class="w-full min-w-[180px] px-3.5 py-2.5 h-[42px] rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black cursor-pointer">
                                                <option value="">-- Pilih Psikolog --</option>
                                                <template x-for="p in counselors" :key="p.id">
                                                    <option :value="p.id" x-text="p.name"></option>
                                                </template>
                                            </select>
                                        </td>
                                        <td class="px-4 py-3" x-show="showEditorRole" x-cloak>
                                            <select x-model="cand.assigned_editor_id"
                                                class="w-full min-w-[180px] px-3.5 py-2.5 h-[42px] rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black cursor-pointer">
                                                <option value="">-- Pilih Editor --</option>
                                                <template x-for="s in staffs" :key="s.id">
                                                    <option :value="s.id" x-text="s.name"></option>
                                                </template>
                                            </select>
                                        </td>
                                    </tr>
                                </template>
                                <tr x-show="candidateRows.length === 0">
                                    <td colspan="5" class="px-4 py-8 text-center text-[13px] font-medium text-slate-400">
                                        Belum ada peserta dipilih. Pilih peserta pada kartu &ldquo;Pilih Daftar Klien&rdquo; di atas lalu klik &ldquo;Simpan Pilihan Klien&rdquo;.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div x-show="showPsikologRole || showEditorRole" x-cloak
                         class="grid grid-cols-1 gap-4 pt-1"
                         :class="showPsikologRole && showEditorRole ? 'md:grid-cols-2' : 'md:grid-cols-1'">
                        <div x-show="showPsikologRole" x-cloak>
                            <span class="text-xs font-medium text-slate-500 mb-1 block">Psikolog Terpilih (Kuota)</span>
                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black"
                                 x-text="psychologistQuotaSummary"></div>
                        </div>
                        <div x-show="showEditorRole" x-cloak>
                            <span class="text-xs font-medium text-slate-500 mb-1 block">Editor Terpilih (Kuota)</span>
                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black"
                                 x-text="editorQuotaSummary"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Card 5: Penagihan & Pengiriman Hasil (Paling Bawah + Tombol Simpan Booking) --}}
        <div class="glass-card rounded-2xl overflow-hidden">
            <div class="transition-opacity duration-200"
                 :class="isEditingClients ? 'opacity-50 pointer-events-none select-none' : ''"
                 :inert="isEditingClients">
                <div class="px-6 py-4 bg-purple-deep/95 text-white flex items-center justify-between gap-3">
                    <h3 class="text-base font-bold text-white truncate">Penagihan &amp; Pengiriman Hasil</h3>
                    <span class="text-xs text-purple-100 font-medium whitespace-nowrap"
                          x-text="'Total Tagihan: ' + formatRupiah(totalBasePrice)"></span>
                </div>

                <div class="p-6 pb-0 space-y-4">
                    <div class="grid grid-cols-1 gap-4" :class="activeRoleMatrix.all_skorer_only ? 'md:grid-cols-1' : 'md:grid-cols-3'">
                        <div>
                            <label class="text-xs font-medium text-slate-500 mb-1 block">Skema Penagihan (Invoice) *</label>
                            <select name="billing_scheme" x-model="billingScheme" required
                                class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep cursor-pointer">
                                <option value="v">Reguler / Per-Order (v)</option>
                                <option value="I">Rekap Internal UC (I)</option>
                                <option value="R">Rekap Perusahaan / Instansi (R)</option>
                                <option value="-">Tanpa Invoice Finance (-)</option>
                            </select>
                        </div>
                        <div x-show="!activeRoleMatrix.all_skorer_only" x-cloak>
                            <label class="text-xs font-medium text-slate-500 mb-1 block">Metode Pengiriman Hasil *</label>
                            <select name="delivery_mode" x-model="deliveryMode" required
                                class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep cursor-pointer">
                                <option value="softcopy">Softcopy (Tanpa Cetak)</option>
                                <option value="hardcopy">Hardcopy (Cetak &amp; Kirim/Ambil)</option>
                                <option value="both">Softcopy &amp; Hardcopy (Email + Cetak &amp; Kirim/Ambil)</option>
                            </select>
                        </div>
                        <div x-show="!activeRoleMatrix.all_skorer_only" x-cloak>
                            <span class="text-xs font-medium text-slate-500 mb-1 block">Dokumen Pendukung</span>
                            <label class="w-full px-3.5 py-2.5 rounded-lg bg-white border border-[#D9C2F0] hover:bg-purple-50/40 h-[42px] flex items-center gap-2.5 cursor-pointer transition">
                                <input type="checkbox" name="requires_outgoing_letter" value="1" x-model="requiresOutgoingLetter"
                                    class="w-4 h-4 rounded border-slate-300 text-purple-deep focus:ring-purple-deep shrink-0">
                                <span class="text-sm font-medium text-black">Perlu Surat Keluar?</span>
                            </label>
                        </div>
                    </div>

                    <div x-show="activeRoleMatrix.all_skorer_only" x-cloak
                         class="p-3.5 rounded-lg bg-slate-50 border border-slate-100 text-xs font-medium text-black">
                        Konseling Psikotes (SSCT - EPPS): hasil skoring diserahkan langsung ke psikolog konseling tanpa pengiriman fisik/Surat Keluar. Penagihan Rp 75.000 umumnya ditagihkan bersama sesi Konseling klien.
                    </div>

                    <div>
                        <label class="text-xs font-medium text-slate-500 mb-1 block">Catatan Booking</label>
                        <textarea name="notes" x-model="notes" rows="2"
                            class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-purple-deep"
                            placeholder="Catatan tambahan atau instruksi khusus..."></textarea>
                    </div>
                </div>
            </div>

            <div class="px-6 py-5 mt-6 border-t border-slate-100 flex items-center justify-end gap-3">
                <button type="button" @click="attemptCancel()" class="px-5 py-2.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-sm shadow-xs cursor-pointer">
                    Batal
                </button>
                <button type="submit" :disabled="candidateRows.length === 0 || isEditingClients"
                    class="px-5 py-2.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 disabled:opacity-50 disabled:cursor-not-allowed text-white font-semibold text-sm shadow-xs cursor-pointer inline-flex items-center gap-2">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                    <span>Simpan Booking Psikotes</span>
                </button>
            </div>
        </div>
    </form>

    {{-- Modal Unsaved Changes (Halaman Booking) --}}
    <x-ui.unsaved-changes-modal
        show="unsavedModalOpen"
        cancel="unsavedModalOpen = false"
        confirm-href="pendingCancelUrl"
        z-index="z-[120]"
    />

    {{-- Modal Unsaved Changes (Batalkan Perubahan Pilihan Peserta) --}}
    <x-ui.unsaved-changes-modal
        show="showDiscardClientEditModal"
        cancel="showDiscardClientEditModal = false"
        confirm="confirmDiscardClientEdit()"
        z-index="z-[125]"
    />

    {{-- Modal Quick-Add Perusahaan Baru --}}
    <template x-teleport="body">
        <div x-show="showQuickCompanyModal" x-cloak class="fixed inset-0 z-[100] overflow-y-auto" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-[#1F0E38]/50 backdrop-blur-md"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative w-full max-w-2xl rounded-2xl bg-white shadow-[0_30px_70px_rgba(74,35,128,0.2)] overflow-hidden flex flex-col max-h-[90vh]">
                    <div class="px-6 py-4 bg-purple-deep/95 flex items-center justify-between text-white shrink-0">
                        <div>
                            <h3 class="text-base font-semibold text-white">Tambah Perusahaan Baru</h3>
                            <p class="text-xs text-purple-100 mt-0.5">Perusahaan otomatis tersimpan ke Daftar Perusahaan dan langsung terpilih pada booking ini.</p>
                        </div>
                        <button type="button" @click="requestCloseQuickCompany()" class="p-1 rounded-lg text-white/80 hover:text-white hover:bg-white/15 cursor-pointer">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        </button>
                    </div>

                    <form @submit.prevent="submitQuickCompany()" class="flex flex-col flex-1 min-h-0">
                        <div class="p-6 space-y-5 overflow-y-auto custom-scrollbar flex-1">
                            <div x-show="quickCompanyErrors.length > 0" x-cloak class="p-3.5 rounded-lg bg-red-50 border border-red-200 space-y-1">
                                <p class="text-xs font-medium text-red-700">Mohon periksa kembali isian berikut:</p>
                                <ul class="list-disc list-inside text-xs font-medium text-red-700 space-y-0.5">
                                    <template x-for="(err, idx) in quickCompanyErrors" :key="idx">
                                        <li x-text="err"></li>
                                    </template>
                                </ul>
                            </div>

                            {{-- Section: Data Perusahaan --}}
                            <div class="space-y-4">
                                <div class="pb-2 border-b border-slate-100">
                                    <h4 class="text-sm font-semibold text-purple-deep">Data Perusahaan</h4>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="text-xs font-medium text-slate-500 mb-1 block">Nama Perusahaan <span class="text-red-500">*</span></label>
                                        <input type="text" x-model="quickCompanyForm.name" required placeholder="Contoh: PT Maju Bersama"
                                            class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs">
                                    </div>
                                    <div>
                                        <label class="text-xs font-medium text-slate-500 mb-1 block">Kategori Perusahaan <span class="text-red-500">*</span></label>
                                        <select x-model="quickCompanyForm.category" required
                                            class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs">
                                            <option value="umum">Umum (Non-Kerja Sama)</option>
                                            <option value="kerja_sama">Kerja Sama</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="text-xs font-medium text-slate-500 mb-1 block">Email Perusahaan <span class="text-red-500">*</span></label>
                                        <input type="email" x-model="quickCompanyForm.email" required placeholder="hrd@perusahaan.co.id"
                                            class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs">
                                    </div>
                                    <div>
                                        <label class="text-xs font-medium text-slate-500 mb-1 block">No. Telepon Perusahaan <span class="text-red-500">*</span></label>
                                        <input type="text" x-model="quickCompanyForm.phone" required placeholder="031-7451234"
                                            class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs">
                                    </div>
                                    <div>
                                        <label class="text-xs font-medium text-slate-500 mb-1 block">NIB <span class="text-slate-400">(Opsional)</span></label>
                                        <input type="text" x-model="quickCompanyForm.nib" placeholder="Nomor Induk Berusaha"
                                            class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs">
                                    </div>
                                    <div>
                                        <label class="text-xs font-medium text-slate-500 mb-1 block">NPWP <span class="text-slate-400">(Opsional)</span></label>
                                        <input type="text" x-model="quickCompanyForm.npwp" placeholder="XX.XXX.XXX.X-XXX.XXX"
                                            class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs">
                                    </div>
                                </div>

                                <div>
                                    <label class="text-xs font-medium text-slate-500 mb-1 block">Alamat Perusahaan <span class="text-red-500">*</span></label>
                                    <textarea x-model="quickCompanyForm.address" required rows="2" placeholder="Alamat lengkap kantor perusahaan..."
                                        class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black shadow-xs"></textarea>
                                </div>
                            </div>

                            {{-- Section: Data PIC Perusahaan --}}
                            <div class="space-y-4">
                                <div class="pb-2 border-b border-slate-100">
                                    <h4 class="text-sm font-semibold text-purple-deep">Data PIC Perusahaan</h4>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="text-xs font-medium text-slate-500 mb-1 block">Nama PIC <span class="text-red-500">*</span></label>
                                        <input type="text" x-model="quickCompanyForm.pic_name" required placeholder="Nama lengkap PIC HRD / Rekrutmen"
                                            class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs">
                                    </div>
                                    <div>
                                        <label class="text-xs font-medium text-slate-500 mb-1 block">No. Telepon / WA PIC <span class="text-slate-400">(Opsional)</span></label>
                                        <input type="text" x-model="quickCompanyForm.pic_phone" placeholder="Opsional — 0812xxxxxxxx"
                                            class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs">
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="text-xs font-medium text-slate-500 mb-1 block">Email PIC <span class="text-red-500">*</span></label>
                                        <input type="email" x-model="quickCompanyForm.pic_email" required placeholder="pic@perusahaan.co.id"
                                            class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-3 shrink-0">
                            <button type="button" @click="requestCloseQuickCompany()" class="px-5 py-2.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-sm shadow-xs cursor-pointer">
                                Batal
                            </button>
                            <button type="submit" :disabled="isSavingQuickCompany"
                                class="px-5 py-2.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 disabled:opacity-60 text-white font-semibold text-sm shadow-xs cursor-pointer inline-flex items-center gap-2">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                                <span x-text="isSavingQuickCompany ? 'Menyimpan...' : 'Simpan Perusahaan'"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </template>

    {{-- Modal Unsaved Changes untuk Quick-Add Perusahaan --}}
    <x-ui.unsaved-changes-modal
        show="showQuickCompanyUnsaved"
        cancel="showQuickCompanyUnsaved = false"
        confirm="confirmDiscardQuickCompany()"
        z-index="z-[120]"
    />

    {{-- Modal Pop-up Biodata Klien (Read-Only — Strict Rule: Tanpa backdrop close & tanpa border putih) --}}
    <template x-teleport="body">
        <div x-show="showBiodataModal" x-cloak class="fixed inset-0 z-[105] overflow-y-auto" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-[#1F0E38]/50 backdrop-blur-md"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative w-full max-w-2xl rounded-2xl bg-white shadow-[0_30px_70px_rgba(74,35,128,0.2)] overflow-hidden flex flex-col max-h-[90vh]">
                    <div class="px-6 py-4 bg-purple-deep/95 flex items-center justify-between text-white shrink-0">
                        <div class="min-w-0">
                            <h3 class="text-base font-semibold text-white truncate">Biodata Klien</h3>
                            <p class="text-xs text-purple-100 mt-0.5 truncate"
                               x-text="biodataClient ? (biodataClient.form_type_label + ' · Formulir masuk ' + biodataClient.created_at) : ''"></p>
                        </div>
                        <button type="button" @click="showBiodataModal = false" class="p-1 rounded-lg text-white/80 hover:text-white hover:bg-white/15 cursor-pointer shrink-0" title="Tutup">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        </button>
                    </div>

                    <div class="p-6 overflow-y-auto custom-scrollbar flex-1" x-show="biodataClient">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <span class="text-xs font-medium text-slate-500 mb-1 block">Nama Lengkap</span>
                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black"
                                     x-text="biodataClient?.client_name || '-'"></div>
                            </div>
                            <div>
                                <span class="text-xs font-medium text-slate-500 mb-1 block">Jenis Kelamin</span>
                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black"
                                     x-text="biodataClient?.client_gender || '-'"></div>
                            </div>
                            <div class="sm:col-span-2">
                                <span class="text-xs font-medium text-slate-500 mb-1 block">Tempat &amp; Tanggal Lahir</span>
                                <div class="grid grid-cols-2 gap-2">
                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black"
                                         x-text="biodataClient?.client_birth_place || '-'"></div>
                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black"
                                         x-text="biodataClient?.client_dob || '-'"></div>
                                </div>
                            </div>
                            <div>
                                <span class="text-xs font-medium text-slate-500 mb-1 block">No. Telepon / WhatsApp</span>
                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black"
                                     x-text="biodataClient?.client_phone || '-'"></div>
                            </div>
                            <div>
                                <span class="text-xs font-medium text-slate-500 mb-1 block">Email</span>
                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black break-all"
                                     x-text="biodataClient?.client_email || '-'"></div>
                            </div>
                            <div>
                                <span class="text-xs font-medium text-slate-500 mb-1 block">Agama / Kepercayaan</span>
                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black"
                                     x-text="biodataClient?.client_religion || '-'"></div>
                            </div>
                            <div>
                                <span class="text-xs font-medium text-slate-500 mb-1 block">Suku / Etnis</span>
                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black"
                                     x-text="biodataClient?.client_ethnicity || '-'"></div>
                            </div>
                            <div>
                                <span class="text-xs font-medium text-slate-500 mb-1 block">Urutan Kelahiran</span>
                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black"
                                     x-text="biodataClient?.client_birth_order || '-'"></div>
                            </div>
                            <div>
                                <span class="text-xs font-medium text-slate-500 mb-1 block">Asal Kota</span>
                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black"
                                     x-text="biodataClient?.client_city_origin || '-'"></div>
                            </div>
                            <div :class="biodataClient?.form_type === 'industri' ? '' : 'sm:col-span-2'">
                                <span class="text-xs font-medium text-slate-500 mb-1 block">Pendidikan Terakhir</span>
                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black"
                                     x-text="biodataClient?.client_education || '-'"></div>
                            </div>
                            <div x-show="biodataClient?.form_type === 'industri'" x-cloak>
                                <span class="text-xs font-medium text-slate-500 mb-1 block">Pekerjaan / Instansi</span>
                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black"
                                     x-text="biodataClient?.client_occupation || '-'"></div>
                            </div>
                            <div class="sm:col-span-2">
                                <span class="text-xs font-medium text-slate-500 mb-1 block">Alamat Lengkap</span>
                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-line"
                                     x-text="biodataClient?.client_address || '-'"></div>
                            </div>
                        </div>
                    </div>

                    <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-between gap-3 shrink-0">
                        <a x-show="biodataClient?.client_profile_url" x-cloak :href="biodataClient?.client_profile_url" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-1.5 text-xs font-semibold text-purple-deep hover:underline">
                            <span>Buka Profil Lengkap</span>
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                        </a>
                        <button type="button" @click="showBiodataModal = false"
                                class="ml-auto px-5 py-2.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-sm shadow-xs cursor-pointer">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>
@endsection
