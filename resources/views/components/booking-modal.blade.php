<div x-data="{
    bookingModalOpen: false,
    unsavedBookingModalOpen: false,
    deleteBookingModalOpen: false,
    deleteAuditReason: '',
    bookingInitialSnapshot: null,
    editingBookingId: null,
    editingUpdateUrl: '',
    editingDeleteUrl: '',
    editingClientUrl: '',
    editingRawPackageName: '',
    editingRawPrice: '',
    editingRawOvertimePrice: '',
    canEditBooking: true,
    canDeleteBooking: false,
    canViewBilling: {{ auth()->check() && auth()->user()->isAdmin() ? 'true' : 'false' }},
    isBookingPaid: false,
    isFinancialLocked: false,
    loadingBookingDetail: false,
    bookingDetailError: '',
    serviceType: '{{ old('kategori', request('kategori', 'konseling')) }}',
    lockCategory: null,
    jenis: '{{ old('jenis', 'individu') }}',
    clientId: '{{ old('client_id', '') }}',
    selectedClient: null,
    searchQuery: '',
    showClientSelector: false,
    today: '',
    sessionType: '{{ old('session_type', '') }}',
    counselorId: '{{ old('counselor_id', '') }}',
    tanggalBookingDibuat: '{{ old('tanggal_booking_dibuat', '') }}',
    tanggalFormulirMasukLabel: '',
    tanggalDijadwalkan: '{{ old('tanggal_dijadwalkan', '') }}',
    originalTanggalDijadwalkan: '',
    startTime: '{{ old('start_time', '') }}',
    originalStartTime: '',
    endTime: '{{ old('end_time', '') }}',
    location: '',
    bookingStatus: '{{ old('status', 'data_masuk') }}',
    originalBookingStatus: 'data_masuk',
    bookingNotes: '',
    rescheduledBy: 'client',
    billingScheme: 'v',
    originalBillingScheme: 'v',
    paymentWorkflowStatus: 'menunggu_sesi_selesai',
    originalPaymentWorkflowStatus: 'menunggu_sesi_selesai',
    finalPrice: '',
    originalFinalPrice: '',
    vaNumber: '',
    originalVaNumber: '',
    financeInvoiceNumber: '',
    originalFinanceInvoiceNumber: '',
    paymentProofNotes: '',
    isOvertime: false,
    overtimeMinutes: 0,
    overtimeUnits: 0,
    overtimePaymentStatus: 'tidak_ada',
    originalOvertimePaymentStatus: 'tidak_ada',
    overtimeVaNumber: '',
    overtimeFinalPrice: '',
    isPaymentForfeited: false,
    forfeitedReason: '',
    paidAtLabel: '',
    auditReason: '',
    participants: {{ json_encode(old('participants', [''])) }},
    clientsList: [],
    clientsData: {},
    counselorsList: [],
    staffsList: [],
    companiesList: [],
    modalDataLoaded: false,
    modalDataLoading: false,
    modalDataPromise: null,
    oldCounselorId: '{{ old('counselor_id', '') }}',
    oldStaffPengujiId: '{{ old('staff_penguji_id', '') }}',
    oldStaffKoreksiId: '{{ old('staff_koreksi_id', '') }}',
    oldStaffKoreksiSoftwareId: '{{ old('staff_koreksi_software_id', '') }}',
    oldStaffPelaporId: '{{ old('staff_pelapor_id', '') }}',

    // Dropdown bertingkat Konseling (Default kosong sesuai permintaan user)
    counselingJenis: '{{ old('counseling_jenis', '') }}',
    counselingMetode: '{{ old('counseling_metode', '') }}',
    counselingKlien: '{{ old('counseling_klien', '') }}',
    counselingKategori: '{{ old('counseling_kategori', '') }}',

    // Katalog Psikotes Resmi & Master Perusahaan
    psikotesCatalog: @js(config('service_catalog.psikotes')),
    companyId: '{{ old('company_id', '') }}',
    picName: '{{ old('pic_name', '') }}',
    requiresOutgoingLetter: {{ old('requires_outgoing_letter') ? 'true' : 'false' }},
    isKilat: {{ old('is_kilat') ? 'true' : 'false' }},
    psikotesTier: '{{ old('service_tier', 'industri') }}',
    psikotesPackageKey: '{{ old('service_package_key', 'short_staf_umum') }}',

    get psikotesPackagesForTier() {
        return this.psikotesCatalog?.[this.psikotesTier]?.packages || {};
    },

    get psikotesSelectedPackage() {
        return this.psikotesPackagesForTier?.[this.psikotesPackageKey] || null;
    },

    get psikotesUnitPrice() {
        return Number(this.psikotesSelectedPackage?.price || 0);
    },

    onPsikotesTierChange() {
        const keys = Object.keys(this.psikotesPackagesForTier);
        this.psikotesPackageKey = keys[0] || '';
    },

    get isCounselingConfigured() {
        return Boolean(this.counselingJenis && this.counselingMetode && this.counselingKlien && this.counselingKategori);
    },

    get counselingPrice() {
        if (!this.counselingJenis || !this.counselingKlien || !this.counselingKategori) {
            return 0;
        }
        if (this.counselingJenis === 'Pro') {
            if (this.counselingKlien === 'WNI') {
                return this.counselingKategori === 'Kerja Sama' ? 450000 : 525000;
            } else {
                return this.counselingKategori === 'Kerja Sama' ? 675000 : 775000;
            }
        } else {
            if (this.counselingKlien === 'WNI') {
                return this.counselingKategori === 'Kerja Sama' ? 225000 : 275000;
            } else {
                return this.counselingKategori === 'Kerja Sama' ? 450000 : 525000;
            }
        }
    },

    get counselingOvertime() {
        return this.counselingPrice;
    },

    get modalTitle() {
        if (this.editingBookingId) {
            return this.canEditBooking ? 'Detail & Atur Booking Konseling' : 'Detail Booking Konseling';
        }
        return this.lockCategory === 'konseling'
            ? 'Buat Booking Jadwal Konseling'
            : (this.lockCategory === 'psikotes' ? 'Buat Booking Jadwal Psikotes' : 'Buat Booking / Jadwal Sesi');
    },

    get isScheduleModifiedInEdit() {
        if (!this.editingBookingId) return false;
        const dateChanged = Boolean(this.originalTanggalDijadwalkan && this.tanggalDijadwalkan && this.originalTanggalDijadwalkan !== this.tanggalDijadwalkan);
        const timeChanged = Boolean(this.originalStartTime && this.startTime && this.originalStartTime !== this.startTime);
        return dateChanged || timeChanged;
    },

    get needsAuditReason() {
        if (!this.editingBookingId || !this.canEditBooking) return false;
        const isCancelling = this.bookingStatus === 'batal' && this.originalBookingStatus !== 'batal';
        const isSwitchingFree = this.billingScheme === '-' && this.originalBillingScheme !== '-';
        const origPrice = this.originalFinalPrice !== '' ? Number(this.originalFinalPrice) : (this.editingRawPrice !== '' ? Number(this.editingRawPrice) : null);
        const curPrice = this.finalPrice !== '' ? Number(this.finalPrice) : null;
        const isLoweringPrice = origPrice !== null && curPrice !== null && curPrice < origPrice;
        const isChangingPaid = this.isBookingPaid && (
            this.paymentWorkflowStatus !== this.originalPaymentWorkflowStatus ||
            String(this.finalPrice) !== String(this.originalFinalPrice) ||
            this.billingScheme !== this.originalBillingScheme ||
            this.vaNumber !== this.originalVaNumber ||
            this.financeInvoiceNumber !== this.originalFinanceInvoiceNumber ||
            this.overtimePaymentStatus !== this.originalOvertimePaymentStatus
        );
        return isCancelling || isSwitchingFree || isLoweringPrice || isChangingPaid;
    },

    get isRealizedOvertimeEligible() {
        return ['perlu_bayar_overtime', 'perlu_sesi_lanjutan', 'selesai'].includes(this.bookingStatus);
    },

    get computedDurationMinutes() {
        if (!this.startTime || !this.endTime) return 0;
        const s = this.startTime.split(':');
        const e = this.endTime.split(':');
        if (s.length < 2 || e.length < 2) return 0;
        const diff = (Number(e[0]) * 60 + Number(e[1])) - (Number(s[0]) * 60 + Number(s[1]));
        return diff > 0 ? diff : 0;
    },

    get fullCounselingTitle() {
        if (!this.isCounselingConfigured) {
            return this.editingRawPackageName || '-';
        }
        return `Konseling ${this.counselingJenis} - ${this.counselingMetode} - ${this.counselingKlien} - ${this.counselingKategori}`;
    },

    formatRupiah(val) {
        if (!val || val === 0) return '-';
        return 'Rp ' + Number(val).toLocaleString('id-ID');
    },

    formatIndoDate(isoStr) {
        if (!isoStr) return '-';
        const parts = String(isoStr).split('-');
        if (parts.length !== 3) return isoStr;
        const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        const mIdx = Number(parts[1]) - 1;
        return Number(parts[2]) + ' ' + (months[mIdx] || parts[1]) + ' ' + parts[0];
    },

    syncCounselingAutoStatus() {
        if (this.serviceType !== 'konseling') return;
        const hasCounselor = !!(this.counselorId && String(this.counselorId).trim() !== '');
        const hasDate = !!(this.tanggalDijadwalkan && String(this.tanggalDijadwalkan).trim() !== '');
        const hasStart = !!(this.startTime && String(this.startTime).trim() !== '');
        if (hasCounselor && hasDate && hasStart) {
            if (['data_masuk', 'waiting_list', 'menunggu_konfirmasi'].includes(this.bookingStatus)) {
                this.bookingStatus = 'terjadwal_gocal';
            }
        } else if (['terjadwal_gocal', 'reminder_h1'].includes(this.bookingStatus)) {
            this.bookingStatus = (hasCounselor || hasDate) ? 'waiting_list' : 'data_masuk';
        }
    },

    get currentManualStageAction() {
        if (this.bookingStatus === 'batal') return 'batal';
        if (this.serviceType === 'konseling' && this.bookingStatus === 'perlu_sesi_lanjutan') return 'perlu_sesi_lanjutan';
        return 'otomatis';
    },

    applyManualStageAction(mode) {
        if (mode === 'batal') {
            this.bookingStatus = 'batal';
            return;
        }
        if (mode === 'perlu_sesi_lanjutan' && this.serviceType === 'konseling') {
            this.bookingStatus = 'perlu_sesi_lanjutan';
            return;
        }
        if (this.serviceType !== 'konseling') {
            this.bookingStatus = 'baru';
            return;
        }
        const hasCounselor = !!(this.counselorId && String(this.counselorId).trim() !== '');
        const hasDate = !!(this.tanggalDijadwalkan && String(this.tanggalDijadwalkan).trim() !== '');
        const hasStart = !!(this.startTime && String(this.startTime).trim() !== '');
        if (hasCounselor && hasDate && hasStart) {
            this.bookingStatus = 'terjadwal_gocal';
        } else if (hasCounselor || hasDate) {
            this.bookingStatus = 'waiting_list';
        } else {
            this.bookingStatus = 'data_masuk';
        }
    },

    get computedStageLabel() {
        if (this.bookingStatus === 'batal') return 'Dibatalkan';
        if (this.serviceType !== 'konseling') {
            return this.bookingStatus === 'selesai' ? 'Selesai / Terkirim' : 'Berjalan';
        }
        const hasCounselor = !!(this.counselorId && String(this.counselorId).trim() !== '');
        const hasDate = !!(this.tanggalDijadwalkan && String(this.tanggalDijadwalkan).trim() !== '');
        const hasStart = !!(this.startTime && String(this.startTime).trim() !== '');
        const hasEnd = !!(this.endTime && String(this.endTime).trim() !== '');
        if (!hasCounselor || !hasDate || !hasStart) {
            return 'Menunggu Jadwal';
        }
        const now = new Date();
        const startDt = new Date(this.tanggalDijadwalkan + 'T' + this.startTime.substring(0, 5) + ':00');
        let endDt = null;
        if (hasEnd) {
            endDt = new Date(this.tanggalDijadwalkan + 'T' + this.endTime.substring(0, 5) + ':00');
            if (endDt < startDt) endDt.setDate(endDt.getDate() + 1);
        }
        const endedByTime = endDt !== null && now > endDt;
        if (endedByTime || ['selesai', 'perlu_bayar_overtime', 'perlu_sesi_lanjutan'].includes(this.bookingStatus)) {
            return this.bookingStatus === 'perlu_sesi_lanjutan' ? 'Sesi Selesai (Perlu Lanjutan)' : 'Sesi Selesai';
        }
        if (now >= startDt) return 'Sedang Berjalan';
        return 'Terbooking';
    },

    async ensureModalData() {
        if (this.modalDataLoaded) return;
        if (this.modalDataPromise) return this.modalDataPromise;

        this.modalDataLoading = true;
        this.modalDataPromise = fetch('{{ route('bookings.modal-data') }}', {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(data => {
            const list = Array.isArray(data.clients) ? data.clients : [];
            this.clientsList = list;
            const byId = {};
            for (const c of list) { byId[c.id] = c; }
            this.clientsData = byId;
            this.counselorsList = Array.isArray(data.counselors) ? data.counselors : [];
            this.staffsList = Array.isArray(data.staffs) ? data.staffs : [];
            this.companiesList = Array.isArray(data.companies) ? data.companies : [];
            this.modalDataLoaded = true;
        })
        .catch(() => {})
        .finally(() => {
            this.modalDataLoading = false;
            this.modalDataPromise = null;
        });

        return this.modalDataPromise;
    },

    init() {
        const now = new Date();
        const year = now.getFullYear();
        const month = String(now.getMonth() + 1).padStart(2, '0');
        const day = String(now.getDate()).padStart(2, '0');
        this.today = `${year}-${month}-${day}`;

        @if(request()->routeIs('bookings.counseling'))
            this.lockCategory = 'konseling';
            this.serviceType = 'konseling';
        @elseif(request()->routeIs('bookings.psychotest'))
            this.lockCategory = 'psikotes';
            this.serviceType = 'psikotes';
        @endif

        @if(isset($errors) && $errors->any() && old('from_modal'))
            @if(old('editing_booking_id'))
                this.openDetailModal({ id: {{ (int) old('editing_booking_id') }} });
            @else
                this.bookingModalOpen = true;
                this.ensureModalData().then(() => {
                    if (this.clientId && this.clientsData[this.clientId]) {
                        this.selectClient(this.clientsData[this.clientId], false);
                    }
                });
            @endif
        @else
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('open_booking') === '1') {
                const preselectClientId = urlParams.get('client_id') ? Number(urlParams.get('client_id')) : null;
                urlParams.delete('open_booking');
                urlParams.delete('client_id');
                const cleanQs = urlParams.toString();
                window.history.replaceState({}, '', window.location.pathname + (cleanQs ? '?' + cleanQs : ''));
                this.openModal({ client_id: preselectClientId, category: this.lockCategory || 'konseling' });
            } else if (urlParams.get('open_detail')) {
                const detailId = Number(urlParams.get('open_detail'));
                urlParams.delete('open_detail');
                const cleanQs = urlParams.toString();
                window.history.replaceState({}, '', window.location.pathname + (cleanQs ? '?' + cleanQs : ''));
                if (detailId) {
                    this.openDetailModal({ id: detailId });
                }
            }
        @endif
    },

    resetEditState() {
        this.editingBookingId = null;
        this.editingUpdateUrl = '';
        this.editingDeleteUrl = '';
        this.editingClientUrl = '';
        this.editingRawPackageName = '';
        this.editingRawPrice = '';
        this.editingRawOvertimePrice = '';
        this.canEditBooking = true;
        this.canDeleteBooking = false;
        this.isBookingPaid = false;
        this.isFinancialLocked = false;
        this.loadingBookingDetail = false;
        this.bookingDetailError = '';
        this.deleteBookingModalOpen = false;
        this.deleteAuditReason = '';
        this.counselorId = '';
        this.tanggalBookingDibuat = '';
        this.tanggalDijadwalkan = '';
        this.originalTanggalDijadwalkan = '';
        this.startTime = '';
        this.originalStartTime = '';
        this.endTime = '';
        this.location = '';
        this.bookingStatus = this.serviceType === 'psikotes' ? 'baru' : 'data_masuk';
        this.originalBookingStatus = this.bookingStatus;
        this.bookingNotes = '';
        this.rescheduledBy = 'client';
        this.billingScheme = 'v';
        this.originalBillingScheme = 'v';
        this.paymentWorkflowStatus = 'menunggu_sesi_selesai';
        this.originalPaymentWorkflowStatus = 'menunggu_sesi_selesai';
        this.finalPrice = '';
        this.originalFinalPrice = '';
        this.vaNumber = '';
        this.originalVaNumber = '';
        this.financeInvoiceNumber = '';
        this.originalFinanceInvoiceNumber = '';
        this.paymentProofNotes = '';
        this.isOvertime = false;
        this.overtimeMinutes = 0;
        this.overtimeUnits = 0;
        this.overtimePaymentStatus = 'tidak_ada';
        this.originalOvertimePaymentStatus = 'tidak_ada';
        this.overtimeVaNumber = '';
        this.overtimeFinalPrice = '';
        this.isPaymentForfeited = false;
        this.forfeitedReason = '';
        this.paidAtLabel = '';
        this.auditReason = '';
    },

    async openModal(detail = null) {
        this.resetEditState();
        this.counselingJenis = '';
        this.counselingMetode = '';
        this.counselingKlien = '';
        this.counselingKategori = '';
        this.sessionType = '';
        this.companyId = '';
        this.picName = '';
        this.requiresOutgoingLetter = false;
        this.isKilat = false;
        const initialClientId = (typeof detail === 'object' && detail !== null) ? detail.client_id : detail;
        const requestedCategory = (typeof detail === 'object' && detail !== null) ? detail.category : null;
        const requestedDate = (typeof detail === 'object' && detail !== null) ? detail.date : null;

        if (requestedCategory) {
            this.lockCategory = requestedCategory;
            this.serviceType = requestedCategory;
        } else if (this.lockCategory) {
            this.serviceType = this.lockCategory;
        }
        this.bookingStatus = this.serviceType === 'psikotes' ? 'baru' : 'data_masuk';
        this.originalBookingStatus = this.bookingStatus;
        if (requestedDate) {
            this.tanggalDijadwalkan = requestedDate;
        }

        if (initialClientId && !this.modalDataLoaded) {
            await this.ensureModalData();
        }

        if (initialClientId && this.clientsData[initialClientId]) {
            this.showClientSelector = false;
            this.selectClient(this.clientsData[initialClientId], false);
        } else if (!initialClientId) {
            this.bookingModalOpen = true;
            await this.ensureModalData();
            if (!this.clientId) {
                this.showClientSelector = true;
                this.clearClient();
            } else {
                this.showClientSelector = false;
            }
        } else {
            this.showClientSelector = true;
            this.clearClient();
        }

        this.bookingModalOpen = true;
        this.unsavedBookingModalOpen = false;
        this.$nextTick(() => {
            this.bookingInitialSnapshot = this.getBookingFormState();
        });
    },

    async openDetailModal(detail = null) {
        const bookingId = (typeof detail === 'object' && detail !== null) ? detail.id : detail;
        if (!bookingId) return;

        this.resetEditState();
        this.loadingBookingDetail = true;
        this.bookingDetailError = '';
        this.bookingInitialSnapshot = null;
        this.unsavedBookingModalOpen = false;
        this.bookingModalOpen = true;

        try {
            const detailUrl = '{{ url('api/booking-detail') }}/' + encodeURIComponent(bookingId);
            const [res] = await Promise.all([
                fetch(detailUrl, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } }),
                this.ensureModalData(),
            ]);

            if (!res.ok) {
                this.bookingDetailError = res.status === 403
                    ? 'Anda tidak memiliki akses untuk melihat detail booking ini.'
                    : 'Data booking konseling tidak ditemukan atau gagal dimuat.';
                this.loadingBookingDetail = false;
                return;
            }

            const payload = await res.json();
            const b = payload.booking || {};
            const c = payload.client || null;
            const perms = payload.permissions || {};
            const urls = payload.urls || {};

            this.editingBookingId = b.id || bookingId;
            this.editingUpdateUrl = urls.update_url || '';
            this.editingDeleteUrl = urls.delete_url || '';
            this.editingClientUrl = urls.client_url || '';
            this.canEditBooking = !!perms.can_update;
            this.canDeleteBooking = !!perms.can_delete;
            this.canViewBilling = !!perms.can_view_billing;
            this.isFinancialLocked = !!perms.is_financial_locked;
            this.isBookingPaid = !!b.is_paid;

            this.serviceType = b.kategori || 'konseling';
            this.lockCategory = 'konseling';
            this.selectedClient = c;
            this.clientId = b.client_id || (c ? c.id : '');
            this.showClientSelector = false;
            this.jenis = (c && (c.jenis === 'industri' || c.jenis === 'company')) ? 'industri' : 'individu';

            this.editingRawPackageName = b.service_package_name || '';
            this.editingRawPrice = b.price !== null && b.price !== undefined ? String(b.price) : '';
            this.editingRawOvertimePrice = b.overtime_price !== null && b.overtime_price !== undefined ? String(b.overtime_price) : '';
            this.counselingJenis = b.counseling_jenis || '';
            this.counselingMetode = b.counseling_metode || '';
            this.counselingKlien = b.counseling_klien || '';
            this.counselingKategori = b.counseling_kategori || '';

            this.counselorId = b.counselor_id ? String(b.counselor_id) : '';
            this.tanggalBookingDibuat = b.tanggal_booking_dibuat || '';
            this.tanggalFormulirMasukLabel = b.tanggal_formulir_masuk_label || (c && c.latest_form_date) || this.formatIndoDate(b.tanggal_booking_dibuat);
            this.tanggalDijadwalkan = b.tanggal_dijadwalkan || '';
            this.originalTanggalDijadwalkan = this.tanggalDijadwalkan;
            this.startTime = b.start_time || '';
            this.originalStartTime = this.startTime;
            this.endTime = b.end_time || '';
            this.sessionType = b.session_type || '';
            this.location = b.location || '';
            this.bookingStatus = b.status || 'data_masuk';
            this.originalBookingStatus = this.bookingStatus;
            this.bookingNotes = b.notes || '';
            this.rescheduledBy = b.rescheduled_by || 'client';

            this.billingScheme = b.billing_scheme || 'v';
            this.originalBillingScheme = this.billingScheme;
            this.paymentWorkflowStatus = b.payment_workflow_status || 'menunggu_sesi_selesai';
            this.originalPaymentWorkflowStatus = this.paymentWorkflowStatus;
            this.finalPrice = b.final_price !== null && b.final_price !== undefined && b.final_price !== '' ? String(b.final_price) : '';
            this.originalFinalPrice = this.finalPrice;
            this.vaNumber = b.va_number || '';
            this.originalVaNumber = this.vaNumber;
            this.financeInvoiceNumber = b.finance_invoice_number || '';
            this.originalFinanceInvoiceNumber = this.financeInvoiceNumber;
            this.paymentProofNotes = b.payment_proof_notes || '';
            this.isOvertime = !!b.is_overtime;
            this.overtimeMinutes = Number(b.overtime_minutes || 0);
            this.overtimeUnits = Number(b.overtime_units || 0);
            this.overtimePaymentStatus = b.overtime_payment_status || 'tidak_ada';
            this.originalOvertimePaymentStatus = this.overtimePaymentStatus;
            this.overtimeVaNumber = b.overtime_va_number || '';
            this.overtimeFinalPrice = b.overtime_final_price !== null && b.overtime_final_price !== undefined && b.overtime_final_price !== '' ? String(b.overtime_final_price) : '';
            this.isPaymentForfeited = !!b.is_payment_forfeited;
            this.forfeitedReason = b.forfeited_reason || '';
            this.paidAtLabel = b.paid_at_label || '';
            this.auditReason = '';
        } catch (err) {
            this.bookingDetailError = 'Terjadi kesalahan saat memuat detail booking konseling.';
        } finally {
            this.loadingBookingDetail = false;
            this.$nextTick(() => {
                this.$nextTick(() => {
                    this.bookingInitialSnapshot = this.getBookingFormState();
                });
            });
        }
    },

    getBookingFormState() {
        const form = this.$refs.bookingForm;
        const domFields = {};
        if (form) {
            form.querySelectorAll('input, select, textarea').forEach((el, idx) => {
                if (el.type === 'hidden' || el.name === '_token' || el.name === '_method') return;
                const key = (el.name || ('f_' + idx)) + '#' + idx;
                domFields[key] = (el.type === 'checkbox' || el.type === 'radio') ? el.checked : (el.value || '');
            });
        }
        return JSON.stringify({
            editingBookingId: this.editingBookingId || null,
            clientId: this.clientId || '',
            serviceType: this.serviceType || '',
            jenis: this.jenis || '',
            counselingJenis: this.counselingJenis || '',
            counselingMetode: this.counselingMetode || '',
            counselingKlien: this.counselingKlien || '',
            counselingKategori: this.counselingKategori || '',
            counselorId: this.counselorId || '',
            tanggalBookingDibuat: this.tanggalBookingDibuat || '',
            tanggalDijadwalkan: this.tanggalDijadwalkan || '',
            startTime: this.startTime || '',
            endTime: this.endTime || '',
            sessionType: this.sessionType || '',
            location: this.location || '',
            bookingStatus: this.bookingStatus || '',
            bookingNotes: this.bookingNotes || '',
            rescheduledBy: this.rescheduledBy || '',
            billingScheme: this.billingScheme || '',
            paymentWorkflowStatus: this.paymentWorkflowStatus || '',
            finalPrice: this.finalPrice || '',
            vaNumber: this.vaNumber || '',
            financeInvoiceNumber: this.financeInvoiceNumber || '',
            paymentProofNotes: this.paymentProofNotes || '',
            overtimePaymentStatus: this.overtimePaymentStatus || '',
            overtimeVaNumber: this.overtimeVaNumber || '',
            overtimeFinalPrice: this.overtimeFinalPrice || '',
            auditReason: this.auditReason || '',
            companyId: this.companyId || '',
            picName: this.picName || '',
            requiresOutgoingLetter: !!this.requiresOutgoingLetter,
            isKilat: !!this.isKilat,
            psikotesTier: this.psikotesTier || '',
            psikotesPackageKey: this.psikotesPackageKey || '',
            participants: this.participants || [''],
            domFields,
        });
    },

    isBookingFormDirty() {
        if (!this.bookingModalOpen || !this.bookingInitialSnapshot) return false;
        if (this.editingBookingId && !this.canEditBooking) return false;
        return this.getBookingFormState() !== this.bookingInitialSnapshot;
    },

    requestCloseBookingModal() {
        if (this.isBookingFormDirty()) {
            this.unsavedBookingModalOpen = true;
            return;
        }
        this.bookingModalOpen = false;
        this.deleteBookingModalOpen = false;
        this.bookingInitialSnapshot = null;
    },

    confirmDiscardBookingModal() {
        this.unsavedBookingModalOpen = false;
        this.deleteBookingModalOpen = false;
        this.bookingModalOpen = false;
        this.bookingInitialSnapshot = null;
        if (this.$refs.bookingForm) {
            this.$refs.bookingForm.reset();
        }
        this.resetEditState();
        this.clearClient();
    },

    get filteredClients() {
        const query = (this.searchQuery || '').toLowerCase().trim();
        const list = Array.isArray(this.clientsList) ? this.clientsList : Object.values(this.clientsData);
        if (!query) return list;
        return list.filter(c => {
            const name = (c.name || '').toLowerCase();
            const phone = (c.phone || '').toLowerCase();
            const jenis = (c.jenis || '').toLowerCase();
            const email = (c.email || '').toLowerCase();
            return name.includes(query) || phone.includes(query) || jenis.includes(query) || email.includes(query);
        });
    },

    toggleClient(client) {
        if (this.clientId === client.id) {
            this.clearClient();
            return;
        }
        this.selectClient(client);
    },

    selectClient(client, applyDefaults = true) {
        this.selectedClient = client;
        this.clientId = client.id;
        this.showClientSelector = false;
        if (client.jenis) {
            this.jenis = (client.jenis === 'industri' || client.jenis === 'company') ? 'industri' : 'individu';
        } else {
            this.jenis = 'individu';
        }

        if (applyDefaults) {
            this.psikotesTier = this.jenis === 'industri' ? 'industri' : 'non_industri_bakat_minat';
            this.onPsikotesTierChange();
            if (client.pic_name && !this.picName) {
                this.picName = client.pic_name;
            }
            const cName = (client.company_name || client.name || '').toLowerCase();
            const matchedCompany = (this.companiesList || []).find(co => (co.name || '').toLowerCase() === cName);
            if (matchedCompany) {
                this.companyId = String(matchedCompany.id);
                if (!this.picName && matchedCompany.pic_name) {
                    this.picName = matchedCompany.pic_name;
                }
            }
        }

        if (this.lockCategory) {
            this.serviceType = this.lockCategory;
            return;
        }

        if (client.latest_form_raw_type === 'industri') {
            this.jenis = 'industri';
            this.serviceType = 'psikotes';
        } else if (client.latest_form_raw_type === 'non_industri' || client.latest_form_raw_type === 'biography_en') {
            this.serviceType = 'psikotes';
        } else if (['anak', 'dewasa', 'pra_nikah', 'pernikahan'].includes(client.latest_form_raw_type)) {
            this.serviceType = 'konseling';
        } else {
            if (this.jenis === 'industri') {
                this.serviceType = 'psikotes';
            } else if (!this.serviceType) {
                this.serviceType = 'konseling';
            }
        }
    },

    onCompanyModalChange() {
        const matched = (this.companiesList || []).find(c => String(c.id) === String(this.companyId));
        if (matched && matched.pic_name && !this.picName) {
            this.picName = matched.pic_name;
        }
    },

    clearClient() {
        this.selectedClient = null;
        this.clientId = '';
        this.searchQuery = '';
        this.jenis = 'individu';
        this.companyId = '';
        this.picName = '';
        this.requiresOutgoingLetter = false;
        this.isKilat = false;
        this.showClientSelector = true;
        this.counselingJenis = '';
        this.counselingMetode = '';
        this.counselingKlien = '';
        this.counselingKategori = '';
        this.sessionType = '';
        if (this.lockCategory) {
            this.serviceType = this.lockCategory;
        }
    },

    addParticipant() { this.participants.push('') },
    removeParticipant(i) {
        if (this.participants.length > 1) {
            this.participants.splice(i, 1);
        } else {
            this.participants = [''];
        }
    }
}"
@open-booking-modal.window="openModal($event.detail)"
@open-booking-detail.window="openDetailModal($event.detail)"
@keydown.escape.window="if (deleteBookingModalOpen) { deleteBookingModalOpen = false; } else if (unsavedBookingModalOpen) { unsavedBookingModalOpen = false; } else if (bookingModalOpen) { requestCloseBookingModal(); }"
class="relative z-[110]"
aria-labelledby="modal-booking-title" role="dialog" aria-modal="true" x-cloak>

    {{-- Backdrop Overlay (Full Viewport) --}}
    <div x-show="bookingModalOpen"
         x-transition:enter="ease-out duration-150"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-100"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 bg-[#160B29]/65 transition-opacity"></div>

    {{-- Dialog Wrapper --}}
    <div x-show="bookingModalOpen" class="fixed inset-0 z-10 overflow-y-auto">
        <div class="min-h-full flex items-center justify-center p-3 sm:p-5 text-left">
            <div x-show="bookingModalOpen"
                 x-transition:enter="ease-out duration-150"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100"
                 x-transition:leave="ease-in duration-100"
                 x-transition:leave-start="opacity-100 scale-100"
                 x-transition:leave-end="opacity-0 scale-95"
                 class="relative glass-modal rounded-2xl w-full max-w-6xl max-h-[94vh] lg:max-h-[calc(90vh/0.765)] flex flex-col overflow-hidden">

                {{-- Modal Header (Skala Desain & Komponen Persis Seperti Modal Formulir) --}}
                <div class="px-7 py-5 bg-purple-deep/95 text-white flex items-center justify-between gap-4 shrink-0">
                    <div>
                        <h3 class="text-xl sm:text-2xl font-bold text-white tracking-tight" id="modal-booking-title"
                            x-text="modalTitle">
                            Buat Booking / Jadwal Sesi
                        </h3>
                    </div>

                    <div class="flex items-center gap-2.5 sm:gap-3 shrink-0">
                        <template x-if="editingBookingId && editingClientUrl">
                            <a :href="editingClientUrl"
                               class="h-10 px-4 rounded-lg bg-white/15 hover:bg-white/25 text-white text-sm font-semibold transition inline-flex items-center gap-2 whitespace-nowrap">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                <span>Profil Klien</span>
                            </a>
                        </template>
                        {{-- Tombol Tutup (X) Bulat Semi-Transparan Persis Seperti Modal Formulir --}}
                        <button type="button" @click="requestCloseBookingModal()" 
                                class="w-10 h-10 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition cursor-pointer shrink-0 text-xl font-bold"
                                title="Tutup">
                            &times;
                        </button>
                    </div>
                </div>

                {{-- Modal Body (Scrollable Konten Form - Penataan Field Vertikal Penuh) --}}
                <div class="p-6 sm:p-8 overflow-y-auto space-y-6 text-black bg-white flex-1 custom-scrollbar">

                    {{-- LOADING STATE SAAT MEMUAT DETAIL BOOKING --}}
                    <div x-show="loadingBookingDetail" x-cloak class="py-16 text-center space-y-3">
                        <div class="w-9 h-9 mx-auto rounded-full border-3 border-purple-deep/20 border-t-purple-deep animate-spin"></div>
                        <p class="text-sm font-medium text-slate-500">Memuat detail booking konseling...</p>
                    </div>

                    {{-- ERROR STATE SAAT GAGAL MEMUAT DETAIL BOOKING --}}
                    <div x-show="!loadingBookingDetail && bookingDetailError" x-cloak class="bg-red-50 border border-red-200 rounded-xl p-5 flex items-center justify-between gap-4">
                        <p class="text-sm font-medium text-red-700" x-text="bookingDetailError"></p>
                        <button type="button" @click="requestCloseBookingModal()"
                                class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs cursor-pointer shrink-0">
                            Tutup
                        </button>
                    </div>

                    {{-- ERROR SUMMARY ALERT --}}
                    @if($errors->any() && (old('from_modal') || session('booking_modal_error')))
                    <div class="bg-red-50 border border-red-200 rounded-xl p-4.5 shadow-xs mb-2">
                        <div class="flex items-start gap-3">
                            <div class="w-8 h-8 rounded-lg bg-red-500 text-white flex items-center justify-center flex-shrink-0 mt-0.5 shadow-xs">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                            </div>
                            <div class="flex-1">
                                <h4 class="text-sm font-bold text-red-800 mb-1">Mohon perbaiki isian berikut:</h4>
                                <ul class="list-disc list-inside text-xs text-red-700 space-y-1">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                    @endif

                    <form x-show="!loadingBookingDetail && !bookingDetailError" x-ref="bookingForm" :action="editingBookingId ? editingUpdateUrl : '{{ route('bookings.store') }}'" method="POST" id="form-booking-modal" class="space-y-6">
                        @csrf
                        <template x-if="editingBookingId">
                            <input type="hidden" name="_method" value="PUT">
                        </template>
                        <input type="hidden" name="from_modal" value="1">
                        <input type="hidden" name="editing_booking_id" :value="editingBookingId || ''">
                        <input type="hidden" name="kategori" :value="serviceType">
                        <input type="hidden" name="jenis" :value="jenis">
                        <input type="hidden" name="client_id" :value="clientId">

                        {{-- ========================================================= --}}
                        {{-- CARD: FORMULIR TERAKHIR YANG DIISI                        --}}
                        {{-- ========================================================= --}}
                        <template x-if="selectedClient">
                            <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                    <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                        <span>Formulir Terakhir yang Diisi</span>
                                    </h4>
                                </div>
                                <div class="p-5 sm:p-6">
                                    <div class="bg-slate-50 border border-slate-100 rounded-lg p-4 flex items-center justify-between gap-4">
                                        <template x-if="selectedClient.latest_form_type_label">
                                            <div class="flex items-center justify-between gap-4 w-full">
                                                <p class="text-sm font-medium text-black" x-text="selectedClient.latest_form_type_label"></p>
                                                <p class="text-sm font-medium text-black shrink-0" x-text="'Waktu Pengisian: ' + (selectedClient.latest_form_date || '-')"></p>
                                            </div>
                                        </template>
                                        <template x-if="!selectedClient.latest_form_type_label">
                                            <p class="text-sm text-slate-400 italic">Belum ada riwayat pengisian formulir pendaftaran online.</p>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </template>

                        {{-- ========================================================= --}}
                        {{-- CARD 1: INFORMASI KLIEN TERDAFTAR (PENATAAN VERTIKAL)      --}}
                        {{-- ========================================================= --}}
                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                    <span>Klien Terdaftar</span>
                                </h4>
                            </div>

                            <div class="p-5 sm:p-6 space-y-4">
                                {{-- 1. Penataan Informasi Klien (Grid 3x3 untuk 9 Data Pertama & Alamat Memanjang di Bawah) --}}
                                <template x-if="selectedClient">
                                    <div class="space-y-4">
                                        {{-- Grid 3x3: Dari Nama Lengkap hingga ke Pendidikan Terakhir & Agama --}}
                                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                                            {{-- 1. Nama Lengkap --}}
                                            <div>
                                                <span class="text-xs font-medium text-slate-500 block mb-1">Nama Lengkap</span>
                                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center">
                                                    <span class="text-sm font-medium text-black" x-text="selectedClient.name || '-'"></span>
                                                </div>
                                            </div>

                                            {{-- 2. Nama Perusahaan --}}
                                            <div>
                                                <span class="text-xs font-medium text-slate-500 block mb-1">Nama Perusahaan</span>
                                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center">
                                                    <span class="text-sm font-medium text-black" x-text="selectedClient.company_name_display || selectedClient.company_name || '-'"></span>
                                                </div>
                                            </div>

                                            {{-- 3. Pekerjaan / Jabatan Saat Ini --}}
                                            <div>
                                                <span class="text-xs font-medium text-slate-500 block mb-1">Pekerjaan / Jabatan Saat Ini</span>
                                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center">
                                                    <span class="text-sm font-medium text-black" x-text="selectedClient.occupation_display || selectedClient.occupation || '-'"></span>
                                                </div>
                                            </div>

                                            {{-- 4. Jenis Kelamin --}}
                                            <div>
                                                <span class="text-xs font-medium text-slate-500 block mb-1">Jenis Kelamin</span>
                                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center">
                                                    <span class="text-sm font-medium text-black" x-text="selectedClient.gender_display || selectedClient.gender_label || '-'"></span>
                                                </div>
                                            </div>

                                            {{-- 5. Tempat, Tanggal Lahir --}}
                                            <div>
                                                <span class="text-xs font-medium text-slate-500 block mb-1">Tempat, Tanggal Lahir</span>
                                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center">
                                                    <span class="text-sm font-medium text-black" x-text="selectedClient.formatted_dob || '-'"></span>
                                                </div>
                                            </div>

                                            {{-- 6. No. Telepon --}}
                                            <div>
                                                <span class="text-xs font-medium text-slate-500 block mb-1">No. Telepon</span>
                                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center">
                                                    <span class="text-sm font-medium text-black" x-text="selectedClient.phone || '-'"></span>
                                                </div>
                                            </div>

                                            {{-- 7. Alamat Email --}}
                                            <div>
                                                <span class="text-xs font-medium text-slate-500 block mb-1">Alamat Email</span>
                                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center">
                                                    <span class="text-sm font-medium text-black break-all" x-text="selectedClient.email || '-'"></span>
                                                </div>
                                            </div>

                                            {{-- 8. Pendidikan Terakhir --}}
                                            <div>
                                                <span class="text-xs font-medium text-slate-500 block mb-1">Pendidikan Terakhir</span>
                                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center">
                                                    <span class="text-sm font-medium text-black" x-text="selectedClient.education_display || selectedClient.education_label || selectedClient.education || '-'"></span>
                                                </div>
                                            </div>

                                            {{-- 9. Agama / Kepercayaan --}}
                                            <div>
                                                <span class="text-xs font-medium text-slate-500 block mb-1">Agama / Kepercayaan</span>
                                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center">
                                                    <span class="text-sm font-medium text-black" x-text="selectedClient.religion_display || selectedClient.religion || '-'"></span>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- 10. Alamat Lengkap (Memanjang di Bawah Grid) --}}
                                        <div class="sm:col-span-2 lg:col-span-3">
                                            <span class="text-xs font-medium text-slate-500 block mb-1">Alamat</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center">
                                                <span class="text-sm font-medium text-black leading-relaxed" x-text="selectedClient.address_display || selectedClient.address || '-'"></span>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                {{-- 2. Daftar Klien (Hanya Tampil Jika Belum Ada Klien Terpilih) --}}
                                <div x-show="!selectedClient" class="space-y-3 pt-2">
                                    {{-- Kolom Filter / Pencarian Klien --}}
                                    <div class="relative flex items-center">
                                        <div class="absolute left-3.5 text-[#827299] pointer-events-none">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                                        </div>
                                        <input type="text"
                                            x-model="searchQuery"
                                            placeholder="Ketik untuk memfilter nama klien, no. telepon, atau perusahaan..."
                                            class="w-full pl-10 pr-10 py-2.5 border border-[#D9C2F0] rounded-lg text-base focus:outline-none focus:ring-2 focus:ring-purple-deep bg-white @error('client_id') border-red-300 @enderror">
                                        
                                        <div class="absolute right-2.5 flex items-center" x-show="searchQuery">
                                            <button type="button" @click="searchQuery = ''"
                                                class="p-1 text-[#827299] hover:text-red-500 rounded-lg hover:bg-gray-100 transition cursor-pointer" title="Reset filter">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                            </button>
                                        </div>
                                    </div>
                                    @error('client_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror

                                    {{-- Tabel Pemilihan Klien Scrollable --}}
                                    <div class="bg-white border border-[#EDE1FA] rounded-lg shadow-xs overflow-hidden">
                                        <div class="max-h-[220px] overflow-y-auto custom-scrollbar overflow-x-auto">
                                            <table class="w-full text-left border-collapse text-xs">
                                                <thead class="sticky top-0 z-10 bg-white select-none font-semibold">
                                                    <tr class="bg-purple-deep/95 text-white border-b border-purple-900/30">
                                                        <th class="py-2.5 px-4">Nama Klien</th>
                                                        <th class="py-2.5 px-3">Kategori</th>
                                                        <th class="py-2.5 px-3">No. Telepon</th>
                                                        <th class="py-2.5 px-4">Email</th>
                                                        <th class="py-2.5 px-3 text-center w-16">Pilih</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-[#EDE1FA]/70">
                                                    <template x-for="c in filteredClients" :key="c.id">
                                                        <tr @click="toggleClient(c)"
                                                            :class="clientId === c.id ? 'bg-purple-50 text-purple-deep' : 'table-row-clickable hover:bg-slate-100 text-black'"
                                                            class="cursor-pointer transition duration-150 h-[44px]">
                                                            <td class="py-2 px-4 font-medium text-black truncate max-w-[190px]">
                                                                <span x-text="c.name"></span>
                                                            </td>
                                                            <td class="py-2 px-3 whitespace-nowrap text-black font-medium">
                                                                <span x-text="(c.jenis === 'industri' || c.jenis === 'company') ? 'Industri' : 'Individu'"></span>
                                                            </td>
                                                            <td class="py-2 px-3 whitespace-nowrap text-black font-medium">
                                                                <span x-text="c.phone || '-'"></span>
                                                            </td>
                                                            <td class="py-2 px-4 whitespace-nowrap text-black font-medium">
                                                                <span class="truncate block max-w-[200px]" x-text="c.email || '-'"></span>
                                                            </td>
                                                            <td class="py-2 px-3 text-center whitespace-nowrap">
                                                                <template x-if="clientId === c.id">
                                                                    <span class="w-6 h-6 mx-auto rounded-full bg-purple-deep text-white flex items-center justify-center shadow-xs">
                                                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
                                                                    </span>
                                                                </template>
                                                                <template x-if="clientId !== c.id">
                                                                    <span class="text-xs text-purple-deep font-semibold hover:underline">Pilih</span>
                                                                </template>
                                                            </td>
                                                        </tr>
                                                    </template>
                                                    <tr x-show="modalDataLoading">
                                                        <td colspan="5" class="py-6 text-center text-xs text-slate-500 font-medium">
                                                            Memuat daftar klien...
                                                        </td>
                                                    </tr>
                                                    <tr x-show="!modalDataLoading && filteredClients.length === 0">
                                                        <td colspan="5" class="py-6 text-center text-xs text-gray-400 font-medium">
                                                            Tidak ada data klien yang cocok dengan kata kunci pencarian.
                                                        </td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- CONTAINER FORM DETAIL BOOKING (TAMPIL JIKA KLIEN TELAH TERPILIH) --}}
                        <div x-show="selectedClient" class="space-y-6">

                            {{-- ========================================================= --}}
                            {{-- CARD 2: PAKET LAYANAN (PENATAAN VERTIKAL)                 --}}
                            {{-- ========================================================= --}}
                            <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA]">
                                    <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                        PAKET LAYANAN
                                    </h4>
                                </div>

                                <div class="p-5 sm:p-6 space-y-4">
                                    {{-- Subcard 1: Format / Nama Layanan --}}
                                    <div>
                                        <label class="block text-xs font-medium text-slate-500 mb-1">Layanan</label>
                                        <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black" x-text="serviceType === 'psikotes' ? 'Psikotes' : 'Konseling'">Konseling</div>
                                    </div>

                                    {{-- KONDISI 1: FORMULASI DROPDOWN BERJENJANG KHUSUS KONSELING --}}
                                    <template x-if="serviceType === 'konseling'">
                                        <div class="space-y-4">
                                            <div>
                                                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3.5">
                                                    {{-- Dropdown 1: Jenis (Pro / Reguler) --}}
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Jenis <span x-show="!editingBookingId" class="text-red-500">*</span></label>
                                                        <select x-model="counselingJenis" :required="serviceType === 'konseling' && !editingBookingId" :disabled="editingBookingId && !canEditBooking"
                                                            :class="(editingBookingId && !canEditBooking) ? 'bg-slate-50 border-slate-100 cursor-default' : 'bg-white border-[#D9C2F0]'"
                                                            class="w-full px-3.5 py-2.5 border rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                                                            <option value="">Pilih Jenis...</option>
                                                            <option value="Pro">Pro</option>
                                                            <option value="Reguler">Reguler</option>
                                                        </select>
                                                    </div>

                                                    {{-- Dropdown 2: Metode (Offline / Online) --}}
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Metode <span x-show="!editingBookingId" class="text-red-500">*</span></label>
                                                        <select x-model="counselingMetode" :required="serviceType === 'konseling' && !editingBookingId" :disabled="editingBookingId && !canEditBooking" @change="sessionType = (counselingMetode === 'Offline' ? 'tatap_muka' : (counselingMetode === 'Online' ? 'online' : ''))"
                                                            :class="(editingBookingId && !canEditBooking) ? 'bg-slate-50 border-slate-100 cursor-default' : 'bg-white border-[#D9C2F0]'"
                                                            class="w-full px-3.5 py-2.5 border rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                                                            <option value="">Pilih Metode...</option>
                                                            <option value="Offline">Offline</option>
                                                            <option value="Online">Online</option>
                                                        </select>
                                                    </div>

                                                    {{-- Dropdown 3: Klien (WNI / WNA) --}}
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Klien <span x-show="!editingBookingId" class="text-red-500">*</span></label>
                                                        <select x-model="counselingKlien" :required="serviceType === 'konseling' && !editingBookingId" :disabled="editingBookingId && !canEditBooking"
                                                            :class="(editingBookingId && !canEditBooking) ? 'bg-slate-50 border-slate-100 cursor-default' : 'bg-white border-[#D9C2F0]'"
                                                            class="w-full px-3.5 py-2.5 border rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                                                            <option value="">Pilih Klien...</option>
                                                            <option value="WNI">WNI</option>
                                                            <option value="WNA">WNA</option>
                                                        </select>
                                                    </div>

                                                    {{-- Dropdown 4: Kategori (Umum / Kerja Sama) --}}
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Kategori <span x-show="!editingBookingId" class="text-red-500">*</span></label>
                                                        <select x-model="counselingKategori" :required="serviceType === 'konseling' && !editingBookingId" :disabled="editingBookingId && !canEditBooking"
                                                            :class="(editingBookingId && !canEditBooking) ? 'bg-slate-50 border-slate-100 cursor-default' : 'bg-white border-[#D9C2F0]'"
                                                            class="w-full px-3.5 py-2.5 border rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                                                            <option value="">Pilih Kategori...</option>
                                                            <option value="Umum">Umum</option>
                                                            <option value="Kerja Sama">Kerja Sama (Civitas UC Aktif: Mahasiswa / Karyawan)</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <p class="text-[11px] font-medium text-slate-500 mt-1.5">Tarif Kerja Sama konseling berlaku untuk civitas UC aktif (mahasiswa/karyawan); pembayaran personal ditagih H-1, sedangkan yang ditanggung unit/HCM masuk Rekap Bulanan (I).</p>
                                            </div>

                                            {{-- Field Akhir: Layanan Lengkap yang Dipilih --}}
                                            <div>
                                                <label class="block text-xs font-medium text-slate-500 mb-1">Layanan Lengkap yang Dipilih</label>
                                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black" x-text="fullCounselingTitle"></div>
                                            </div>

                                            {{-- Tarif / Sesi (Khusus Admin) --}}
                                            <div x-show="canViewBilling">
                                                <label class="block text-xs font-medium text-slate-500 mb-1">Tarif / Sesi</label>
                                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black" x-text="formatRupiah(isCounselingConfigured ? counselingPrice : editingRawPrice)"></div>
                                            </div>

                                            {{-- Overtime (Khusus Admin) --}}
                                            <div x-show="canViewBilling">
                                                <label class="block text-xs font-medium text-slate-500 mb-1">Overtime</label>
                                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black" x-text="formatRupiah(isCounselingConfigured ? counselingOvertime : editingRawOvertimePrice)"></div>
                                            </div>

                                            <input type="hidden" name="counseling_type" :value="isCounselingConfigured ? fullCounselingTitle : editingRawPackageName">
                                            <input type="hidden" name="price" :value="isCounselingConfigured ? counselingPrice : editingRawPrice">
                                            <input type="hidden" name="overtime_price" :value="isCounselingConfigured ? counselingOvertime : editingRawOvertimePrice">
                                        </div>
                                    </template>

                                    {{-- KONDISI 2: JIKA KATEGORI PSIKOTES --}}
                                    <template x-if="serviceType === 'psikotes'">
                                        <div class="space-y-4">
                                            <div class="bg-slate-50 border border-slate-100 rounded-lg p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                                <p class="text-xs font-medium text-slate-600">
                                                    Untuk batch multi-kandidat, multi-paket, dan penugasan 5 peran lengkap, gunakan halaman Buat Booking Psikotes.
                                                </p>
                                                <a href="{{ route('psychotest-bookings.create') }}" class="px-3.5 py-2 rounded-lg bg-purple-deep text-white text-xs font-semibold hover:bg-purple-deep/90 whitespace-nowrap text-center">
                                                    Buka Form Psikotes Batch →
                                                </a>
                                            </div>

                                            <div>
                                                <label class="block text-xs font-medium text-slate-500 mb-1">Klasifikasi Psikotes</label>
                                                <select name="service_tier" x-model="psikotesTier" @change="onPsikotesTierChange()"
                                                    class="w-full px-3.5 py-2.5 border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep bg-white">
                                                    <option value="industri">Psikotes Industri</option>
                                                    <option value="non_industri_bakat_minat">Psikotes Non-Industri Bakat Minat Biasa</option>
                                                    <option value="non_industri_khusus">Psikotes Non-Industri Khusus</option>
                                                </select>
                                            </div>

                                            <div>
                                                <label class="block text-xs font-medium text-slate-500 mb-1">Paket &amp; Tarif Resmi</label>
                                                <select name="service_package_key" x-model="psikotesPackageKey"
                                                    class="w-full px-3.5 py-2.5 border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep bg-white">
                                                    <template x-for="(pkg, pKey) in psikotesPackagesForTier" :key="pKey">
                                                        <option :value="pKey" x-text="pkg.label"></option>
                                                    </template>
                                                </select>
                                            </div>

                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4" x-show="jenis === 'industri' || jenis === 'company'">
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Perusahaan</label>
                                                    <select name="company_id" x-model="companyId" @change="onCompanyModalChange()" class="w-full px-3.5 py-2.5 border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] bg-white">
                                                        <option value="">-- Pilih Perusahaan --</option>
                                                        <template x-for="co in companiesList" :key="co.id">
                                                            <option :value="String(co.id)" x-text="co.name + ' (' + (co.category === 'kerja_sama' ? 'Kerja Sama' : 'Umum') + ')'"></option>
                                                        </template>
                                                    </select>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Nama PIC Perusahaan</label>
                                                    <input type="text" name="pic_name" x-model="picName" placeholder="Nama kontak PIC..." class="w-full px-3.5 py-2.5 border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] bg-white">
                                                </div>
                                            </div>

                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Skema Penagihan</label>
                                                    <select name="billing_scheme" class="w-full px-3.5 py-2.5 border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] bg-white">
                                                        <option value="v">Reguler / Invoice (v)</option>
                                                        <option value="I">Rekap Internal UCS (I)</option>
                                                        <option value="R">Rekap Perusahaan (R)</option>
                                                        <option value="-">Gratis / Deal Khusus (-)</option>
                                                    </select>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Pengiriman Hasil</label>
                                                    <select name="delivery_mode" class="w-full px-3.5 py-2.5 border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] bg-white">
                                                        <option value="softcopy">Softcopy</option>
                                                        <option value="hardcopy">Hardcopy</option>
                                                        <option value="both">Softcopy &amp; Hardcopy</option>
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                                <label class="bg-slate-50 border border-slate-100 rounded-lg p-3.5 flex items-center gap-2.5 cursor-pointer">
                                                    <input type="checkbox" name="requires_outgoing_letter" value="1" x-model="requiresOutgoingLetter" class="w-4 h-4 rounded border-slate-300 text-purple-deep">
                                                    <span class="text-sm font-medium text-black">Perlu Surat Keluar?</span>
                                                </label>
                                                <label class="bg-slate-50 border border-slate-100 rounded-lg p-3.5 flex items-center gap-2.5 cursor-pointer">
                                                    <input type="checkbox" name="is_kilat" value="1" x-model="isKilat" class="w-4 h-4 rounded border-slate-300 text-purple-deep">
                                                    <span class="text-sm font-medium text-black">Prioritas KILAT (Maks 1/Psikolog/Hari)</span>
                                                </label>
                                            </div>

                                            <div>
                                                <label class="block text-xs font-medium text-slate-500 mb-1">Tarif Dasar / Peserta (Sebelum PPN &amp; PPh)</label>
                                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black" x-text="formatRupiah(psikotesUnitPrice)"></div>
                                            </div>

                                            <input type="hidden" name="counseling_type" :value="psikotesSelectedPackage?.label || ''">
                                        </div>
                                    </template>
                                </div>
                            </div>

                            {{-- ========================================================= --}}
                            {{-- CARD 3: PENUGASAN PELAKSANA (PENATAAN VERTIKAL)           --}}
                            {{-- ========================================================= --}}
                            <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA]">
                                    <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                        <span x-text="serviceType === 'konseling' ? 'Penugasan Psikolog Bertugas' : 'Penugasan Tim Penguji & Skoring'"></span>
                                    </h4>
                                </div>

                                <div class="p-5 sm:p-6 space-y-4">
                                    {{-- Penugasan Psikolog (Konseling & Psikotes Non-Khusus) --}}
                                    <div x-show="serviceType === 'konseling' || (serviceType === 'psikotes' && psikotesTier !== 'non_industri_khusus')" class="space-y-4">
                                        <div>
                                            <label class="block text-xs font-medium text-slate-500 mb-1">
                                                Pilih Psikolog Bertugas
                                            </label>
                                            <select name="counselor_id" x-model="counselorId" @change="syncCounselingAutoStatus()" :disabled="(serviceType === 'psikotes' && psikotesTier === 'non_industri_khusus') || (editingBookingId && !canEditBooking)"
                                                :class="(editingBookingId && !canEditBooking) ? 'bg-slate-50 border-slate-100 cursor-default' : 'bg-white border-[#D9C2F0]'"
                                                class="w-full px-3.5 py-2.5 border rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                                                <option value="">-- Pilih Psikolog --</option>
                                                <template x-for="c in counselorsList" :key="c.id">
                                                    <option :value="String(c.id)" x-text="c.name"></option>
                                                </template>
                                            </select>
                                        </div>
                                    </div>

                                    {{-- Penugasan Psikotes (Vertikal Penuh) --}}
                                    <div x-show="serviceType === 'psikotes'" class="space-y-4">
                                        <div x-show="psikotesTier !== 'non_industri_khusus'">
                                            <label class="block text-xs font-medium text-slate-500 mb-1">Tester (Staff)</label>
                                            <select name="staff_penguji_id" :disabled="psikotesTier === 'non_industri_khusus'"
                                                class="w-full px-3.5 py-2.5 border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep bg-white">
                                                <option value="">-- Pilih Tester --</option>
                                                <template x-for="s in staffsList" :key="'t-' + s.id">
                                                    <option :value="String(s.id)" :selected="oldStaffPengujiId == String(s.id)" x-text="s.name"></option>
                                                </template>
                                            </select>
                                        </div>

                                        <div>
                                            <label class="block text-xs font-medium text-slate-500 mb-1">Skorer Manual (Staff)</label>
                                            <select name="staff_koreksi_id"
                                                class="w-full px-3.5 py-2.5 border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep bg-white">
                                                <option value="">-- Pilih Skorer Manual --</option>
                                                <template x-for="s in staffsList" :key="'km-' + s.id">
                                                    <option :value="String(s.id)" :selected="oldStaffKoreksiId == String(s.id)" x-text="s.name"></option>
                                                </template>
                                            </select>
                                        </div>

                                        <div>
                                            <label class="block text-xs font-medium text-slate-500 mb-1">Skorer Software (Staff)</label>
                                            <select name="staff_koreksi_software_id"
                                                class="w-full px-3.5 py-2.5 border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep bg-white">
                                                <option value="">-- Pilih Skorer Software --</option>
                                                <template x-for="s in staffsList" :key="'ks-' + s.id">
                                                    <option :value="String(s.id)" :selected="oldStaffKoreksiSoftwareId == String(s.id)" x-text="s.name"></option>
                                                </template>
                                            </select>
                                        </div>

                                        <div>
                                            <label class="block text-xs font-medium text-slate-500 mb-1">Editor Laporan (Staff)</label>
                                            <select name="staff_pelapor_id"
                                                class="w-full px-3.5 py-2.5 border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep bg-white">
                                                <option value="">-- Pilih Editor --</option>
                                                <template x-for="s in staffsList" :key="'ed-' + s.id">
                                                    <option :value="String(s.id)" :selected="oldStaffPelaporId == String(s.id)" x-text="s.name"></option>
                                                </template>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- ========================================================= --}}
                            {{-- CARD 4: JADWAL, WAKTU & LOKASI SESI (PENATAAN VERTIKAL)   --}}
                            {{-- ========================================================= --}}
                            <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA]">
                                    <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                        <span>Jadwal, Waktu &amp; Lokasi Sesi</span>
                                    </h4>
                                </div>

                                <div class="p-5 sm:p-6 space-y-4">
                                    {{-- Field 1: Tanggal Formulir Masuk (Terkunci / Read-Only dari Rekam Formulir) --}}
                                    <div>
                                        <span class="block text-xs font-medium text-slate-500 mb-1">
                                            Tanggal Formulir Masuk
                                        </span>
                                        <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black"
                                             x-text="editingBookingId ? (tanggalFormulirMasukLabel || '-') : ((selectedClient && selectedClient.latest_form_date) ? selectedClient.latest_form_date : formatIndoDate(today))">
                                        </div>
                                    </div>

                                    {{-- Field 2: Tanggal Sesi Dijadwalkan --}}
                                    <div>
                                        <label class="block text-xs font-medium text-slate-500 mb-1">
                                            Tanggal Sesi Dijadwalkan
                                        </label>
                                        <input type="date" name="tanggal_dijadwalkan" x-model="tanggalDijadwalkan" @change="syncCounselingAutoStatus()" :min="editingBookingId ? null : today" :disabled="editingBookingId && !canEditBooking"
                                            :class="(editingBookingId && !canEditBooking) ? 'bg-slate-50 border-slate-100 cursor-default' : 'bg-white border-[#D9C2F0]'"
                                            class="w-full px-3.5 py-2.5 border rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                                    </div>

                                    {{-- Field 3: Jam Mulai Sesi --}}
                                    <div>
                                        <label class="block text-xs font-medium text-slate-500 mb-1">
                                            Jam Mulai Sesi
                                        </label>
                                        <input type="time" name="start_time" x-model="startTime" @change="syncCounselingAutoStatus()" :disabled="editingBookingId && !canEditBooking"
                                            :class="(editingBookingId && !canEditBooking) ? 'bg-slate-50 border-slate-100 cursor-default' : 'bg-white border-[#D9C2F0]'"
                                            class="w-full px-3.5 py-2.5 border rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                                    </div>

                                    {{-- Field 4: Jam Selesai Sesi --}}
                                    <div>
                                        <label class="block text-xs font-medium text-slate-500 mb-1">
                                            Jam Selesai Sesi
                                        </label>
                                        <input type="time" name="end_time" x-model="endTime" :disabled="editingBookingId && !canEditBooking"
                                            :class="(editingBookingId && !canEditBooking) ? 'bg-slate-50 border-slate-100 cursor-default' : 'bg-white border-[#D9C2F0]'"
                                            class="w-full px-3.5 py-2.5 border rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                                    </div>

                                    {{-- Reschedule Initiator (Hanya muncul saat Admin mengubah tanggal/jam sesi konseling yang sudah ada) --}}
                                    <div x-show="editingBookingId && canEditBooking && isScheduleModifiedInEdit" x-cloak class="bg-slate-50 border border-slate-100 rounded-lg p-4 space-y-2">
                                        <label class="block text-xs font-medium text-slate-500">
                                            Perubahan Jadwal (Reschedule) Diajukan Oleh
                                        </label>
                                        <select name="rescheduled_by" x-model="rescheduledBy" :disabled="!(editingBookingId && canEditBooking && isScheduleModifiedInEdit)"
                                            class="w-full px-3.5 py-2.5 border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep bg-white">
                                            <option value="client">Permintaan Klien (&lt; 24 jam dari sesi Lunas = pembayaran hangus)</option>
                                            <option value="psychologist">Permintaan Psikolog / UC PSC (pembayaran klien tetap aman)</option>
                                        </select>
                                    </div>

                                    {{-- Field 5: Metode Pertemuan / Sesi --}}
                                    <div>
                                        <label class="block text-xs font-medium text-slate-500 mb-1">
                                            Metode Pertemuan / Sesi
                                        </label>
                                        <select name="session_type" x-model="sessionType" :disabled="editingBookingId && !canEditBooking"
                                            :class="(editingBookingId && !canEditBooking) ? 'bg-slate-50 border-slate-100 cursor-default' : 'bg-white border-[#D9C2F0]'"
                                            class="w-full px-3.5 py-2.5 border rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                                            <option value="">-- Pilih Metode Pertemuan --</option>
                                            <option value="tatap_muka">Offline (di Ruang PSC)</option>
                                            <option value="online">Online (Google Meet / Zoom)</option>
                                            <option value="whatsapp">Konsultasi WhatsApp</option>
                                        </select>
                                    </div>

                                    {{-- Field 6: Ruangan / Lokasi / Link Meeting --}}
                                    <div>
                                        <label class="block text-xs font-medium text-slate-500 mb-1">
                                            Ruangan / Lokasi / Link Meeting
                                        </label>
                                        <input type="text" name="location" x-model="location" :disabled="editingBookingId && !canEditBooking"
                                            :placeholder="sessionType === 'online' ? 'https://meet.google.com/xxx-xxxx-xxx' : 'Contoh: Ruang 2133 (atau ruang tentatif Lt. 21)'"
                                            :class="(editingBookingId && !canEditBooking) ? 'bg-slate-50 border-slate-100 cursor-default' : 'bg-white border-[#D9C2F0]'"
                                            class="w-full px-3.5 py-2.5 border rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                                    </div>
                                </div>
                            </div>

                            {{-- ========================================================= --}}
                            {{-- CARD 4B: PEMBAYARAN, SKEMA & OVERTIME (MODE EDIT ADMIN)   --}}
                            {{-- ========================================================= --}}
                            <template x-if="editingBookingId && serviceType === 'konseling' && canViewBilling">
                                <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                    <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between gap-3">
                                        <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                            <span>Pembayaran, Skema Penagihan &amp; Overtime</span>
                                        </h4>
                                        <span x-show="paidAtLabel" class="text-xs font-medium text-white/90" x-text="'Lunas: ' + paidAtLabel"></span>
                                    </div>

                                    <div class="p-5 sm:p-6 space-y-4">
                                        <div x-show="isPaymentForfeited" x-cloak class="bg-slate-50 border border-slate-200 rounded-lg p-3.5">
                                            <span class="block text-xs font-medium text-slate-500 mb-1">Catatan Pembayaran Sebelumnya Hangus</span>
                                            <p class="text-sm font-medium text-black" x-text="forfeitedReason || 'Reschedule mendadak oleh klien (< 24 jam sebelum sesi).'"></p>
                                        </div>

                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                            <div>
                                                <label class="block text-xs font-medium text-slate-500 mb-1">Sumber Pembayaran / Skema Penagihan</label>
                                                <select name="billing_scheme" x-model="billingScheme" :disabled="!canEditBooking"
                                                    class="w-full px-3.5 py-2.5 border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep bg-white">
                                                    <option value="v">Pribadi (Tagihan H-1)</option>
                                                    <option value="I">Internal UC / HCM (Rekap Bulanan — I)</option>
                                                    <option value="-">Gratis / Deal Khusus (-)</option>
                                                </select>
                                            </div>

                                            <div>
                                                <label class="block text-xs font-medium text-slate-500 mb-1">Pembayaran Konseling</label>
                                                <select name="payment_workflow_status" x-model="paymentWorkflowStatus" :disabled="!canEditBooking"
                                                    class="w-full px-3.5 py-2.5 border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep bg-white">
                                                    <option value="menunggu_sesi_selesai">Belum Ada Tagihan</option>
                                                    <option value="draft_ke_finance">Pengajuan Nota (Email ke Finance)</option>
                                                    <option value="menunggu_bayar">Menunggu Pembayaran (Invoice + VA)</option>
                                                    <option value="lunas">Lunas</option>
                                                    <option value="lunas_overtime">Lunas (Overtime)</option>
                                                </select>
                                            </div>
                                        </div>

                                        <div x-show="paymentWorkflowStatus !== 'menunggu_sesi_selesai' || finalPrice !== '' || financeInvoiceNumber !== '' || vaNumber !== '' || paymentProofNotes !== ''" x-cloak class="space-y-4 pt-3 border-t border-[#EDE1FA]">
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Nominal Final UC Finance (Rp)</label>
                                                    <input type="hidden" name="final_price" :value="finalPrice">
                                                    <input type="text" inputmode="numeric" autocomplete="off"
                                                        :value="window.ucpscRupiah ? window.ucpscRupiah.format(finalPrice) : finalPrice"
                                                        @keydown="window.ucpscRupiah && window.ucpscRupiah.handleKeydown($event)"
                                                        @input="finalPrice = window.ucpscRupiah ? window.ucpscRupiah.handleInput($event.target) : $event.target.value.replace(/\D+/g, '')"
                                                        :disabled="!canEditBooking" placeholder="Harga final + pajak (jika ada)"
                                                        class="w-full px-3.5 py-2.5 border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep bg-white">
                                                </div>

                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Nomor Invoice Finance</label>
                                                    <input type="text" name="finance_invoice_number" x-model="financeInvoiceNumber" :disabled="!canEditBooking" placeholder="No. Invoice UC Finance"
                                                        class="w-full px-3.5 py-2.5 border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep bg-white">
                                                </div>
                                            </div>

                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Nomor VA / Referensi Invoice</label>
                                                    <input type="text" name="va_number" x-model="vaNumber" :disabled="!canEditBooking" placeholder="Contoh: 988001234567"
                                                        class="w-full px-3.5 py-2.5 border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep bg-white">
                                                </div>

                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Catatan Bukti Transfer</label>
                                                    <input type="text" name="payment_proof_notes" x-model="paymentProofNotes" :disabled="!canEditBooking" placeholder="Contoh: Bukti diterima & diteruskan via email"
                                                        class="w-full px-3.5 py-2.5 border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep bg-white">
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Overtime Sub-section --}}
                                        <div x-show="isOvertime || bookingStatus === 'perlu_bayar_overtime' || (isRealizedOvertimeEligible && computedDurationMinutes > 90)" x-cloak class="pt-3 border-t border-[#EDE1FA] space-y-3">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-xs font-medium text-slate-500">Tagihan Overtime (Terpisah)</span>
                                                <span x-show="overtimeMinutes > 0" class="text-xs font-medium text-black" x-text="'Overtime +' + overtimeMinutes + ' menit (' + overtimeUnits + ' blok)'"></span>
                                            </div>
                                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Pembayaran Overtime</label>
                                                    <select name="overtime_payment_status" x-model="overtimePaymentStatus" :disabled="!canEditBooking"
                                                        class="w-full px-3.5 py-2.5 border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep bg-white">
                                                        <option value="tidak_ada">Tidak Ada Overtime</option>
                                                        <option value="menunggu_nota">Pengajuan Nota Overtime</option>
                                                        <option value="menunggu_bayar">Menunggu Bayar (VA)</option>
                                                        <option value="lunas">Overtime Lunas</option>
                                                    </select>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Nominal Final Overtime (Rp)</label>
                                                    <input type="hidden" name="overtime_final_price" :value="overtimeFinalPrice">
                                                    <input type="text" inputmode="numeric" autocomplete="off"
                                                        :value="window.ucpscRupiah ? window.ucpscRupiah.format(overtimeFinalPrice) : overtimeFinalPrice"
                                                        @keydown="window.ucpscRupiah && window.ucpscRupiah.handleKeydown($event)"
                                                        @input="overtimeFinalPrice = window.ucpscRupiah ? window.ucpscRupiah.handleInput($event.target) : $event.target.value.replace(/\D+/g, '')"
                                                        :disabled="!canEditBooking" placeholder="Nominal Final OT"
                                                        class="w-full px-3.5 py-2.5 border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep bg-white">
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Nomor VA Overtime</label>
                                                    <input type="text" name="overtime_va_number" x-model="overtimeVaNumber" :disabled="!canEditBooking" placeholder="No. VA Overtime"
                                                        class="w-full px-3.5 py-2.5 border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep bg-white">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            {{-- ========================================================= --}}
                            {{-- CARD 5: TAHAP OTOMATIS & CATATAN SESI                     --}}
                            {{-- ========================================================= --}}
                            <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA]">
                                    <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                        <span x-text="editingBookingId ? 'Tahap & Catatan Sesi' : 'Catatan Sesi'">Catatan Sesi</span>
                                    </h4>
                                </div>

                                <div class="p-5 sm:p-6 space-y-4">
                                    <input type="hidden" name="status" :value="bookingStatus">

                                    {{-- Tahap Otomatis + Tindakan Khusus (Hanya saat Edit / Detail Booking) --}}
                                    <div x-show="editingBookingId" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-xs font-medium text-slate-500 mb-1">Tahap Sesi Saat Ini</label>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black" x-text="computedStageLabel"></div>
                                        </div>

                                        <div>
                                            <label class="block text-xs font-medium text-slate-500 mb-1">Tindakan Khusus</label>
                                            <select :value="currentManualStageAction" @change="applyManualStageAction($event.target.value)" :disabled="!canEditBooking"
                                                :class="!canEditBooking ? 'bg-slate-50 border-slate-100 cursor-default' : 'bg-white border-[#D9C2F0]'"
                                                class="w-full px-3.5 py-2.5 border rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                                                <option value="otomatis">Tidak Ada (Otomatis)</option>
                                                <option value="perlu_sesi_lanjutan" x-show="serviceType === 'konseling'">Perlu Sesi Lanjutan</option>
                                                <option value="batal">Batalkan Booking</option>
                                            </select>
                                        </div>
                                    </div>

                                    {{-- Catatan Khusus Sesi --}}
                                    <div>
                                        <label class="block text-xs font-medium text-slate-500 mb-1">
                                            Catatan Khusus Sesi
                                        </label>
                                        <textarea name="notes" x-model="bookingNotes" :disabled="editingBookingId && !canEditBooking" rows="3" placeholder="Informasi kebutuhan khusus klien, paket yang diambil, atau instruksi ruangan..."
                                            :class="(editingBookingId && !canEditBooking) ? 'bg-slate-50 border-slate-100 cursor-default' : 'bg-white border-[#D9C2F0]'"
                                            class="w-full px-3.5 py-2.5 border rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep"></textarea>
                                    </div>

                                    {{-- Field 3: Alasan Audit (Muncul otomatis saat aksi sensitif: Batal / Turunkan Tarif / Ubah Lunas) --}}
                                    <div x-show="editingBookingId && canEditBooking && needsAuditReason" x-cloak class="bg-slate-50 border border-slate-200 rounded-lg p-4 space-y-1.5">
                                        <label class="block text-xs font-medium text-slate-500">
                                            Alasan Perubahan / Audit <span class="text-red-500">*</span> (Minimal 5 karakter — wajib untuk pembatalan, penurunan tarif/gratis, atau perubahan transaksi Lunas)
                                        </label>
                                        <input type="text" name="audit_reason" x-model="auditReason" :required="editingBookingId && canEditBooking && needsAuditReason" :disabled="!(editingBookingId && canEditBooking && needsAuditReason)"
                                            placeholder="Tuliskan alasan singkat yang dapat dipertanggungjawabkan..."
                                            class="w-full px-3.5 py-2.5 border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep bg-white">
                                    </div>
                                </div>
                            </div>

                            {{-- ========================================================= --}}
                            {{-- CARD 6: DAFTAR PESERTA ASESMEN (KHUSUS INDUSTRI)          --}}
                            {{-- ========================================================= --}}
                            <div x-show="jenis === 'industri' || jenis === 'company'" class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                    <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                        <span>Daftar Karyawan / Peserta Asesmen</span>
                                    </h4>
                                    <button type="button" @click="addParticipant()" 
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold transition cursor-pointer">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                                        <span>Tambah Peserta</span>
                                    </button>
                                </div>

                                <div class="p-5 sm:p-6 space-y-3">
                                    <template x-for="(p, i) in participants" :key="i">
                                        <div class="bg-slate-50 border border-slate-100 rounded-xl p-3 sm:p-4 flex items-center gap-3">
                                            <span class="text-sm font-medium text-slate-500 w-6" x-text="(i + 1) + '.'"></span>
                                            <input type="text" :name="'participants[' + i + ']'" x-model="participants[i]"
                                                :disabled="jenis !== 'industri' && jenis !== 'company'"
                                                placeholder="Nama lengkap karyawan / kandidat..."
                                                class="flex-1 px-4 py-2 border border-[#D9C2F0] rounded-lg text-base focus:outline-none focus:ring-2 focus:ring-purple-deep bg-white font-medium text-black">
                                            <button type="button" @click="removeParticipant(i)" x-show="participants.length > 1"
                                                class="p-2 text-rose-500 hover:text-rose-700 transition rounded-lg hover:bg-rose-50 cursor-pointer" title="Hapus">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                            </button>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>

                        {{-- ========================================================= --}}
                        {{-- MODAL FOOTER (TOMBOL AKSI KELUAR, HAPUS & SUBMIT)         --}}
                        {{-- ========================================================= --}}
                        <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-[#EDE1FA]">
                            <div>
                                <template x-if="editingBookingId && canDeleteBooking">
                                    <button type="button" @click="deleteAuditReason = ''; deleteBookingModalOpen = true"
                                            class="px-4 py-2.5 rounded-lg bg-red-500 hover:bg-red-600 text-white font-semibold text-sm shadow-xs transition inline-flex items-center gap-2 cursor-pointer">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                                        <span>Hapus Booking</span>
                                    </button>
                                </template>
                            </div>
                            <div class="flex items-center justify-end gap-3 ml-auto">
                                <button type="button" @click="requestCloseBookingModal()" 
                                        class="px-5 py-2.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-sm shadow-xs transition cursor-pointer"
                                        x-text="(editingBookingId && !canEditBooking) ? 'Tutup' : 'Batal'">
                                    Batal
                                </button>
                                <button type="submit" x-show="!editingBookingId || canEditBooking"
                                        class="px-6 py-2.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-sm transition shadow-xs flex items-center gap-2 cursor-pointer">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                                    <span x-text="editingBookingId ? 'Simpan Perubahan' : 'Simpan Jadwal Booking'">Simpan Jadwal Booking</span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL KONFIRMASI HAPUS BOOKING (STRICT: NO BACKDROP CLOSE, NO WHITE BORDER) --}}
    <div x-show="deleteBookingModalOpen" x-cloak class="fixed inset-0 z-[130] overflow-y-auto" role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-[#160B29]/65 transition-opacity"></div>
        <div class="min-h-full flex items-center justify-center p-4 relative z-10">
            <div class="bg-white rounded-2xl w-full max-w-md overflow-hidden shadow-[0_30px_70px_rgba(74,35,128,0.2)]">
                <div class="px-6 py-4 bg-purple-deep/95 text-white flex items-center justify-between">
                    <h4 class="text-base font-bold text-white tracking-tight">Hapus Booking Konseling</h4>
                    <button type="button" @click="deleteBookingModalOpen = false"
                            class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition cursor-pointer text-lg font-bold"
                            title="Tutup">
                        &times;
                    </button>
                </div>
                <form :action="editingDeleteUrl" method="POST" class="p-6 space-y-4">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="from_modal" value="1">
                    <p class="text-sm font-medium text-black leading-relaxed">
                        Yakin ingin menghapus data booking konseling ini? Formulir pendaftaran klien akan dikembalikan ke status <span>Belum Dibooking</span>.
                    </p>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">
                            Alasan Penghapusan <span class="text-red-500">*</span> (Minimal 5 karakter)
                        </label>
                        <input type="text" name="audit_reason" x-model="deleteAuditReason" required minlength="5" maxlength="500"
                               placeholder="Contoh: Duplikasi jadwal booking klien"
                               class="w-full px-3.5 py-2.5 border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep bg-white">
                    </div>
                    <div class="flex items-center justify-end gap-3 pt-2">
                        <button type="button" @click="deleteBookingModalOpen = false"
                                class="px-4 py-2.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-sm shadow-xs transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="deleteAuditReason.trim().length < 5"
                                :class="deleteAuditReason.trim().length < 5 ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer'"
                                class="px-4 py-2.5 rounded-lg bg-red-500 hover:bg-red-600 text-white font-semibold text-sm shadow-xs transition inline-flex items-center gap-2">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                            <span>Hapus Booking</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <x-ui.unsaved-changes-modal
        show="unsavedBookingModalOpen"
        cancel="unsavedBookingModalOpen = false"
        confirm="confirmDiscardBookingModal()"
        z-index="z-[130]"
    />
</div>