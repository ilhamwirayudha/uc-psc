@extends('layouts.dashboard')

@section('title', 'Detail Booking #' . $booking->id . ' - UC PSC')
@section('page-title', 'Detail Booking #' . $booking->id)
@section('breadcrumbs')
    <x-ui.breadcrumbs :items="[
        ['label' => 'Layanan & Jadwal'],
        [
            'label' => $booking->kategori === 'psikotes' ? 'Layanan Psikotes' : ($booking->kategori === 'pending' ? 'Pending Klasifikasi' : 'Layanan Konseling'),
            'url' => $booking->kategori === 'psikotes' ? route('bookings.psychotest') : ($booking->kategori === 'pending' ? route('dashboard') : route('bookings.counseling')),
        ],
        ['label' => 'Booking #' . $booking->id],
    ]" />
@endsection

@section('content')
@php
    $client = $booking->client;
    $clientJobTitle = $client ? $client->occupation : null;
    if ($clientJobTitle && str_contains($clientJobTitle, ' - ')) {
        $parts = explode(' - ', $clientJobTitle);
        $clientJobTitle = trim($parts[0]);
    }
    $latestForm = $client ? $client->clientForms->first() : null;

    // Inisialisasi Paket Layanan
    $isPackageConfigured = !empty($booking->service_package_name)
        || ($client && !empty($client->counseling_type) && (str_contains(strtolower($client->counseling_type), 'reguler') || str_contains(strtolower($client->counseling_type), 'pro')));
    $pkgName = $booking->service_package_name ?: ($client ? $client->counseling_type : '');
    $initJenis = str_contains(strtolower($pkgName), 'reguler') ? 'Reguler' : 'Pro';
    $initMetode = (str_contains(strtolower($pkgName), 'online') || $booking->session_type === 'online') ? 'Online' : 'Offline';
    $initKlien = str_contains(strtoupper($pkgName), 'WNA') ? 'WNA' : 'WNI';
    $initKategori = str_contains(strtolower($pkgName), 'kerja sama') ? 'Kerja Sama' : 'Umum';

    $tanggalBookingVal = $booking->tanggal_booking_dibuat ? $booking->tanggal_booking_dibuat->format('Y-m-d') : '';
    $tanggalDijadwalkanVal = $booking->tanggal_dijadwalkan ? $booking->tanggal_dijadwalkan->format('Y-m-d') : '';
    $startTime = $booking->session_start ? substr($booking->session_start, 0, 5) : '';
    $endTime = $booking->session_end ? substr($booking->session_end, 0, 5) : '';
    $currentStatus = ($booking->status && $booking->status !== 'belum_assign') ? $booking->status : 'data_masuk';
    $currentPaymentStatus = $booking->payment_workflow_status ?: 'menunggu_sesi_selesai';
    $currentVa = $booking->va_number ?: '';

    // Step awal wizard konseling (selalu mulai dari Langkah 1, kecuali baru saja menyimpan sub-card tertentu)
    $initialStep = 1;
    if (session('updated_card')) {
        $cardToStep = [
            'step-1' => 1,
            'card-paket-layanan' => 1,
            'step-2' => 2,
            'card-penugasan-pelaksana' => 2,
            'card-jadwal-sesi' => 2,
            'step-3' => 3,
            'card-status-pembayaran' => 3,
            'step-4' => 4,
            'card-status-layanan' => 4,
        ];
        if (isset($cardToStep[session('updated_card')])) {
            $initialStep = $cardToStep[session('updated_card')];
        }
    }
@endphp

<div x-data="{
    // Current Active Tab / Step (1: Klien & Paket, 2: Penjadwalan, 3: Pembayaran & Biaya, 4: Status Sesi & Catatan)
    activeStep: {{ $initialStep }},
    stepsCount: 4,

    // Edit modes per card / section
    editPaket: false,
    editKonselor: false,
    editJadwal: false,
    editPembayaran: false,
    editStatus: false,
    discardModalOpen: false,
    pendingDiscardCard: null,
    cardSnapshots: {},

    getCardSnapshot(card) {
        if (card === 'editPaket') {
            return JSON.stringify({
                counselingJenis: this.counselingJenis,
                counselingMetode: this.counselingMetode,
                counselingKlien: this.counselingKlien,
                counselingKategori: this.counselingKategori,
            });
        }
        if (card === 'editKonselor') {
            return JSON.stringify({ counselorIdVal: this.counselorIdVal });
        }
        if (card === 'editJadwal') {
            const form = document.getElementById('form-booking-detail');
            return JSON.stringify({
                tanggal_booking_dibuat: form?.querySelector('[name=tanggal_booking_dibuat]')?.value ?? '',
                tanggalDijadwalkanVal: this.tanggalDijadwalkanVal,
                startTimeVal: this.startTimeVal,
                endTimeVal: this.endTimeVal,
                sessionType: this.sessionType,
                rescheduledByVal: this.rescheduledByVal,
                location: form?.querySelector('[name=location]')?.value ?? '',
            });
        }
        if (card === 'editPembayaran') {
            const form = document.getElementById('form-booking-detail');
            return JSON.stringify({
                paymentStatusVal: this.paymentStatusVal,
                billingSchemeVal: form?.querySelector('[name=billing_scheme]')?.value ?? '',
                vaNumberVal: this.vaNumberVal,
                final_price: form?.querySelector('[name=final_price]')?.value ?? '',
                finance_invoice_number: form?.querySelector('[name=finance_invoice_number]')?.value ?? '',
                payment_proof_notes: form?.querySelector('[name=payment_proof_notes]')?.value ?? '',
                overtime_payment_status: form?.querySelector('[name=overtime_payment_status]')?.value ?? '',
                overtime_final_price: form?.querySelector('[name=overtime_final_price]')?.value ?? '',
                overtime_va_number: form?.querySelector('[name=overtime_va_number]')?.value ?? '',
            });
        }
        if (card === 'editStatus') {
            const form = document.getElementById('form-booking-detail');
            return JSON.stringify({
                statusVal: this.statusVal,
                notes: form?.querySelector('[name=notes]')?.value ?? '',
            });
        }
        return '{}';
    },

    enterEditCard(card) {
        this.cardSnapshots[card] = this.getCardSnapshot(card);
        this[card] = true;
    },

    requestCancelCard(card) {
        if (this.cardSnapshots[card] !== undefined && this.getCardSnapshot(card) !== this.cardSnapshots[card]) {
            this.pendingDiscardCard = card;
            this.discardModalOpen = true;
            return;
        }
        this[card] = false;
    },

    confirmDiscardAction() {
        if (this.pendingDiscardCard) {
            const card = this.pendingDiscardCard;
            try {
                const snap = JSON.parse(this.cardSnapshots[card] || '{}');
                const form = document.getElementById('form-booking-detail');
                if (card === 'editPaket') {
                    this.counselingJenis = snap.counselingJenis;
                    this.counselingMetode = snap.counselingMetode;
                    this.counselingKlien = snap.counselingKlien;
                    this.counselingKategori = snap.counselingKategori;
                } else if (card === 'editKonselor') {
                    this.counselorIdVal = snap.counselorIdVal;
                    this.syncStatusWithSchedule();
                } else if (card === 'editJadwal') {
                    this.tanggalDijadwalkanVal = snap.tanggalDijadwalkanVal;
                    this.startTimeVal = snap.startTimeVal;
                    this.endTimeVal = snap.endTimeVal;
                    this.sessionType = snap.sessionType;
                    if (snap.rescheduledByVal !== undefined) this.rescheduledByVal = snap.rescheduledByVal;
                    if (form?.querySelector('[name=tanggal_booking_dibuat]')) form.querySelector('[name=tanggal_booking_dibuat]').value = snap.tanggal_booking_dibuat;
                    if (form?.querySelector('[name=location]')) form.querySelector('[name=location]').value = snap.location;
                } else if (card === 'editPembayaran') {
                    this.paymentStatusVal = snap.paymentStatusVal;
                    this.vaNumberVal = snap.vaNumberVal;
                    const bsEl = form?.querySelector('[name=billing_scheme]');
                    if (bsEl && snap.billingSchemeVal !== undefined) bsEl.value = snap.billingSchemeVal;
                    ['final_price', 'finance_invoice_number', 'payment_proof_notes', 'overtime_payment_status', 'overtime_final_price', 'overtime_va_number'].forEach(k => {
                        const el = form?.querySelector(`[name=${k}]`);
                        if (el) el.value = snap[k] ?? '';
                    });
                } else if (card === 'editStatus') {
                    this.statusVal = snap.statusVal;
                    const notesEl = form?.querySelector('[name=notes]');
                    if (notesEl) notesEl.value = snap.notes ?? '';
                }
            } catch (e) {}
            this[card] = false;
            this.pendingDiscardCard = null;
            this.discardModalOpen = false;
            return;
        }
        this.closeDirectly();
    },

    get isAnyEditing() {
        return this.editPaket || this.editKonselor || this.editJadwal || this.editPembayaran || this.editStatus;
    },

    attemptClose() {
        if (this.isAnyEditing) {
            this.pendingDiscardCard = null;
            this.discardModalOpen = true;
            return;
        }
        this.closeDirectly();
    },

    closeDirectly() {
        if (window.history.length > 1) {
            window.history.back();
        } else {
            window.location.href = '{{ $client ? route('clients.show', $client) : route('bookings.index') }}';
        }
    },

    setStep(stepNum) {
        this.activeStep = stepNum;
        const hiddenCardInput = document.getElementById('submitted_card_input');
        if (hiddenCardInput) {
            hiddenCardInput.value = 'step-' + stepNum;
        }
    },

    prepareSubmit(stepName) {
        const hiddenCardInput = document.getElementById('submitted_card_input');
        if (hiddenCardInput) {
            hiddenCardInput.value = stepName;
        }
    },

    serviceType: '{{ $booking->kategori }}',
    psychotestCatalog: @js(config('service_catalog.psikotes', [])),
    psychotestTier: 'non_industri_bakat_minat',
    psychotestPackageKey: 'short_umum',
    get psychotestPackagesForTier() {
        const tierObj = this.psychotestCatalog[this.psychotestTier] || {};
        return tierObj.packages || {};
    },
    syncPsychotestPackage() {
        const keys = Object.keys(this.psychotestPackagesForTier);
        if (!keys.includes(this.psychotestPackageKey)) {
            this.psychotestPackageKey = keys[0] || '';
        }
    },
    jenis: '{{ in_array($client->jenis ?? '', ['industri', 'company', 'perusahaan']) ? 'industri' : 'individu' }}',
    isPackageConfigured: {{ $isPackageConfigured ? 'true' : 'false' }},

    // Dropdown bertingkat Konseling
    counselingJenis: '{{ $initJenis }}',
    counselingMetode: '{{ $initMetode }}',
    counselingKlien: '{{ $initKlien }}',
    counselingKategori: '{{ $initKategori }}',

    sessionType: '{{ $sessionType }}',
    rescheduledByVal: '{{ old('rescheduled_by', $booking->rescheduled_by ?: 'client') }}',
    counselorIdVal: '{{ old('counselor_id', $booking->counselor_id ?? '') }}',
    tanggalDijadwalkanVal: '{{ old('tanggal_dijadwalkan', $tanggalDijadwalkanVal) }}',
    startTimeVal: '{{ $startTime }}',
    endTimeVal: '{{ $endTime }}',
    statusVal: '{{ old('status', $currentStatus) }}',
    paymentStatusVal: '{{ $currentPaymentStatus }}',
    vaNumberVal: '{{ $currentVa }}',
    followUpOpen: false,

    // Helper teks label status booking
    getStatusLabel(statusKey) {
        const labels = {
            'data_masuk': 'Data Masuk',
            'waiting_list': 'Waiting List (Cari Psikolog/Jadwal)',
            'menunggu_konfirmasi': 'Terjadwal (Belum Konfirmasi)',
            'terjadwal_gocal': 'Terjadwal & Konfirmasi (GCal)',
            'reminder_h1': 'Reminder & Tagihan H-1',
            'perlu_bayar_overtime': 'Sesi Selesai (Perlu Overtime)',
            'perlu_sesi_lanjutan': 'Sesi Selesai (Perlu Lanjutan)',
            'selesai': 'Sesi Selesai (Tuntas)',
            'batal': 'Dibatalkan'
        };
        return labels[statusKey] || statusKey || 'Data Masuk';
    },

    // Deteksi tingkat milestone progres aktual (1 sampai 4)
    get highestCompletedStep() {
        if (this.statusVal === 'selesai' || this.paymentStatusVal === 'lunas' || this.paymentStatusVal === 'lunas_overtime') {
            return 4;
        }
        if (this.calculatedDurationMinutes > 0 || this.statusVal === 'perlu_bayar_overtime' || this.paymentStatusVal === 'menunggu_bayar' || this.paymentStatusVal === 'draft_ke_finance') {
            return 3;
        }
        if ((this.counselorIdVal && String(this.counselorIdVal).trim() !== '') || (this.tanggalDijadwalkanVal && String(this.tanggalDijadwalkanVal).trim() !== '')) {
            return 2;
        }
        return 1;
    },

    // Sinkronisasi cerdas status dengan field psikolog, jadwal, dan durasi
    syncStatusWithSchedule() {
        if (this.serviceType !== 'konseling') return;

        const hasCounselor = !!(this.counselorIdVal && String(this.counselorIdVal).trim() !== '');
        const hasDate = !!(this.tanggalDijadwalkanVal && String(this.tanggalDijadwalkanVal).trim() !== '');

        if (!hasCounselor && !hasDate) {
            this.statusVal = 'data_masuk';
        } else if ((hasCounselor && !hasDate) || (!hasCounselor && hasDate)) {
            this.statusVal = 'waiting_list';
        } else if (hasCounselor && hasDate) {
            if (this.statusVal === 'data_masuk' || this.statusVal === 'waiting_list') {
                this.statusVal = 'menunggu_konfirmasi';
            }
        }
    },

    // Sinkronisasi status saat durasi/jam selesai diisi atau overtime terdeteksi
    syncStatusWithDuration() {
        if (this.serviceType !== 'konseling') return;
        const realizedStatuses = ['perlu_bayar_overtime', 'perlu_sesi_lanjutan', 'selesai'];
        if (!realizedStatuses.includes(this.statusVal)) return;
        if (this.isOvertime) {
            if (this.paymentStatusVal !== 'lunas_overtime' && this.statusVal !== 'batal') {
                this.statusVal = 'perlu_bayar_overtime';
            }
        } else {
            if (this.statusVal === 'perlu_bayar_overtime') {
                this.statusVal = 'selesai';
            }
        }
    },

    // Sinkronisasi status saat status pembayaran berubah
    onPaymentStatusChange() {
        if (this.serviceType !== 'konseling') return;
        if (this.paymentStatusVal === 'lunas_overtime' && this.statusVal === 'perlu_bayar_overtime') {
            this.statusVal = 'selesai';
        }
    },

    get calculatedDurationMinutes() {
        if (!this.startTimeVal || !this.endTimeVal) return 0;
        let partsS = this.startTimeVal.split(':');
        let partsE = this.endTimeVal.split(':');
        if (partsS.length < 2 || partsE.length < 2) return 0;
        let total = ((parseInt(partsE[0], 10) * 60) + parseInt(partsE[1], 10)) - ((parseInt(partsS[0], 10) * 60) + parseInt(partsS[1], 10));
        return total > 0 ? total : 0;
    },

    get durationFormatted() {
        let mins = this.calculatedDurationMinutes;
        if (mins === 0) return '-';
        let h = Math.floor(mins / 60);
        let m = mins % 60;
        if (h > 0 && m > 0) return `${h} Jam ${m} Menit`;
        if (h > 0) return `${h} Jam`;
        return `${m} Menit`;
    },

    get isRealizedOvertimeEligible() {
        return this.serviceType === 'konseling'
            && ['perlu_bayar_overtime', 'perlu_sesi_lanjutan', 'selesai'].includes(this.statusVal);
    },

    get isOvertime() {
        return this.isRealizedOvertimeEligible && this.calculatedDurationMinutes > 90;
    },

    get overtimeUnits() {
        if (!this.isOvertime) return 0;
        return Math.ceil(Math.max(0, this.calculatedDurationMinutes - 60) / 60);
    },

    get overtimeAmount() {
        return this.isOvertime ? (this.counselingOvertime * this.overtimeUnits) : 0;
    },

    get totalBillAmount() {
        return this.counselingPrice + this.overtimeAmount;
    },

    get counselingPrice() {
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
    get fullCounselingTitle() {
        return `Konseling ${this.counselingJenis} - ${this.counselingMetode} - ${this.counselingKlien} - ${this.counselingKategori}`;
    },
    formatRupiah(val) {
        return 'Rp ' + Number(val).toLocaleString('id-ID');
    }
}" class="relative">

    {{-- Backdrop Overlay (TIDAK menutup modal saat backdrop diklik sesuai aturan modal-behavior) --}}
    <div class="fixed inset-0 z-40 bg-[#160B29]/75 backdrop-blur-md transition-opacity"></div>

    {{-- Dialog Wrapper (Centered Modal Container - Landscape Lebar Proporsional Opsi 1) --}}
    <div class="fixed inset-0 z-50 overflow-y-auto">
        <div class="min-h-full flex items-center justify-center p-3 sm:p-5 lg:p-6 text-left">
            <div class="relative bg-purple-deep rounded-2xl w-full max-w-4xl h-[calc(92vh/0.765)] max-h-[calc(92vh/0.765)] flex flex-col shadow-2xl overflow-hidden">

                {{-- ========================================================= --}}
                {{-- 1. MODAL HEADER & PROGRESS STEPPER BAR LANDSCAPE          --}}
                {{-- ========================================================= --}}
                <div class="px-6 sm:px-8 pt-5 pb-4 bg-purple-deep text-white shrink-0 shadow-xs border-b border-purple-800/40 rounded-t-2xl">
                    <div class="flex items-center justify-between gap-4">
                        <div class="flex items-center gap-3">
                            <h3 class="text-lg sm:text-xl font-bold text-white tracking-tight" id="modal-booking-detail-title">
                                Detail Booking {{ $booking->kategori === 'konseling' ? 'Jadwal Konseling' : ($booking->kategori === 'pending' ? '(Pending Klasifikasi)' : 'Jadwal Psikotes') }}
                            </h3>
                        </div>

                        {{-- Quick Info Badge & Tombol Close X --}}
                        <div class="flex items-center gap-3 shrink-0">
                            <span class="hidden md:inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-white/10 border border-white/15 text-xs text-purple-100 font-medium">
                                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                                <span x-text="getStatusLabel(statusVal)"></span>
                            </span>

                            <button type="button" 
                                    @click="attemptClose()"
                                    class="w-9 h-9 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition cursor-pointer shrink-0 text-xl font-bold leading-none"
                                    title="Tutup Modal (Esc / Klik X)">
                                &times;
                            </button>
                        </div>
                    </div>

                    {{-- Horizontal Progress Bar with Dots and Line (Sesuai Referensi Opsi 1) --}}
                    <div class="mt-4 pt-3 border-t border-white/15">
                        <div class="flex items-center justify-between max-w-3xl mx-auto px-4 sm:px-8">
                            
                            {{-- Step 1 Dot --}}
                            <div class="flex flex-col items-center cursor-pointer group z-10" @click="setStep(1)">
                                <div class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-sm transition-all duration-200 border-2"
                                     :class="{
                                         'bg-emerald-500 border-white text-white shadow-lg ring-4 ring-emerald-300/40 scale-105 font-extrabold': activeStep === 1,
                                         'bg-emerald-600 border-emerald-400 text-white': activeStep > 1,
                                         'bg-white/20 border-white/40 text-purple-200 group-hover:bg-white/30': activeStep < 1
                                     }">
                                    <template x-if="activeStep > 1">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
                                    </template>
                                    <template x-if="activeStep <= 1">
                                        <span>1</span>
                                    </template>
                                </div>
                                <span class="text-xs font-semibold mt-1.5 transition whitespace-nowrap"
                                      :class="activeStep === 1 ? 'text-white font-bold' : (activeStep > 1 ? 'text-emerald-300 font-medium' : 'text-purple-200 group-hover:text-white')">
                                    Klien & Paket
                                </span>
                            </div>

                            {{-- Segment Connector 1-2 --}}
                            <div class="flex-1 h-1 mx-2 sm:mx-4 -mt-5 rounded-full transition-all duration-300 z-0"
                                 :class="activeStep > 1 ? 'bg-emerald-400' : 'bg-white/20'"></div>

                            {{-- Step 2 Dot --}}
                            <div class="flex flex-col items-center cursor-pointer group z-10" @click="setStep(2)">
                                <div class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-sm transition-all duration-200 border-2"
                                     :class="{
                                         'bg-emerald-500 border-white text-white shadow-lg ring-4 ring-emerald-300/40 scale-105 font-extrabold': activeStep === 2,
                                         'bg-emerald-600 border-emerald-400 text-white': activeStep > 2,
                                         'bg-white/20 border-white/40 text-purple-200 group-hover:bg-white/30': activeStep < 2
                                     }">
                                    <template x-if="activeStep > 2">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
                                    </template>
                                    <template x-if="activeStep <= 2">
                                        <span>2</span>
                                    </template>
                                </div>
                                <span class="text-xs font-semibold mt-1.5 transition whitespace-nowrap"
                                      :class="activeStep === 2 ? 'text-white font-bold' : (activeStep > 2 ? 'text-emerald-300 font-medium' : 'text-purple-200 group-hover:text-white')">
                                    Penjadwalan Sesi
                                </span>
                            </div>

                            {{-- Segment Connector 2-3 --}}
                            <div class="flex-1 h-1 mx-2 sm:mx-4 -mt-5 rounded-full transition-all duration-300 z-0"
                                 :class="activeStep > 2 ? 'bg-emerald-400' : 'bg-white/20'"></div>

                            {{-- Step 3 Dot --}}
                            <div class="flex flex-col items-center cursor-pointer group z-10" @click="setStep(3)">
                                <div class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-sm transition-all duration-200 border-2"
                                     :class="{
                                         'bg-emerald-500 border-white text-white shadow-lg ring-4 ring-emerald-300/40 scale-105 font-extrabold': activeStep === 3,
                                         'bg-emerald-600 border-emerald-400 text-white': activeStep > 3,
                                         'bg-white/20 border-white/40 text-purple-200 group-hover:bg-white/30': activeStep < 3
                                     }">
                                    <template x-if="activeStep > 3">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
                                    </template>
                                    <template x-if="activeStep <= 3">
                                        <span>3</span>
                                    </template>
                                </div>
                                <span class="text-xs font-semibold mt-1.5 transition whitespace-nowrap"
                                      :class="activeStep === 3 ? 'text-white font-bold' : (activeStep > 3 ? 'text-emerald-300 font-medium' : 'text-purple-200 group-hover:text-white')">
                                    Tagihan & Finansial
                                </span>
                            </div>

                            {{-- Segment Connector 3-4 --}}
                            <div class="flex-1 h-1 mx-2 sm:mx-4 -mt-5 rounded-full transition-all duration-300 z-0"
                                 :class="activeStep > 3 ? 'bg-emerald-400' : 'bg-white/20'"></div>

                            {{-- Step 4 Dot --}}
                            <div class="flex flex-col items-center cursor-pointer group z-10" @click="setStep(4)">
                                <div class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-sm transition-all duration-200 border-2"
                                     :class="{
                                         'bg-emerald-500 border-white text-white shadow-lg ring-4 ring-emerald-300/40 scale-105 font-extrabold': activeStep === 4,
                                         'bg-emerald-600 border-emerald-400 text-white': highestCompletedStep >= 4,
                                         'bg-white/20 border-white/40 text-purple-200 group-hover:bg-white/30': activeStep < 4
                                     }">
                                    <template x-if="highestCompletedStep >= 4 && activeStep !== 4">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
                                    </template>
                                    <template x-if="highestCompletedStep < 4 || activeStep === 4">
                                        <span>4</span>
                                    </template>
                                </div>
                                <span class="text-xs font-semibold mt-1.5 transition whitespace-nowrap"
                                      :class="activeStep === 4 ? 'text-white font-bold' : (highestCompletedStep >= 4 ? 'text-emerald-300 font-medium' : 'text-purple-200 group-hover:text-white')">
                                    Status & Catatan
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ========================================================= --}}
                {{-- 2. MODAL BODY (LANDSCAPE COMPACT VIEWPORT)                --}}
                {{-- ========================================================= --}}
                <div class="p-5 sm:p-6 lg:p-7 text-black bg-[#FAF9FD] flex-1 overflow-y-auto custom-scrollbar">

                    {{-- Global Alert Success / Error (Tunggal & Bersih) --}}
                    @if(session('success'))
                    <div x-data="{ show: true }" x-show="show" x-transition.opacity.duration.300ms class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl p-4 text-sm font-medium flex items-center justify-between gap-2.5 shadow-xs mb-4">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <svg class="w-5 h-5 text-emerald-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                            <span>{{ session('success') }}</span>
                        </div>
                        <button @click="show = false" type="button" class="text-emerald-700 hover:text-emerald-900 p-1 rounded-lg hover:bg-emerald-100 transition cursor-pointer shrink-0" title="Tutup">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        </button>
                    </div>
                    @endif

                    @if($errors->any())
                    <div class="bg-red-50 border border-red-200 rounded-xl p-4 shadow-xs mb-4">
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

                    <form action="{{ route('bookings.update', $booking) }}" method="POST" id="form-booking-detail" class="h-full">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="client_id" value="{{ $booking->client_id }}">
                        @if($booking->kategori !== 'pending' || !auth()->user()->isAdmin())
                            <input type="hidden" name="kategori" value="{{ $booking->kategori }}">
                        @endif
                        <input type="hidden" name="status" :value="statusVal">
                        <input type="hidden" name="submitted_card" id="submitted_card_input" value="step-{{ $initialStep }}">

                        {{-- ========================================================= --}}
                        {{-- STEP 1: INFORMASI KLIEN & PAKET LAYANAN                   --}}
                        {{-- ========================================================= --}}
                        <div x-show="activeStep === 1" x-cloak class="space-y-4">
                            @if($booking->kategori === 'pending' && auth()->user()->isAdmin())
                                <div class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                    <div class="px-5 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                        <h4 class="font-bold text-white text-xs sm:text-sm uppercase tracking-wider">
                                            Klasifikasi Layanan (Biography Form EN)
                                        </h4>
                                    </div>
                                    <div class="p-4 space-y-3">
                                        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                                            <div class="flex-1">
                                                <label class="block text-xs font-medium text-slate-500 mb-1">Tentukan Kategori Layanan *</label>
                                                <select name="kategori" x-model="serviceType" @change="if(serviceType === 'psikotes') syncPsychotestPackage()" required
                                                        class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black min-h-[42px]">
                                                    <option value="pending" disabled>-- Pilih Kategori Layanan --</option>
                                                    <option value="konseling">Layanan Konseling</option>
                                                    <option value="psikotes">Layanan Psikotes</option>
                                                </select>
                                            </div>
                                            <button type="submit" form="form-booking-detail" @click="prepareSubmit('step-1')"
                                                    :disabled="serviceType === 'pending'"
                                                    class="px-5 py-2.5 min-h-[42px] rounded-lg bg-purple-deep hover:bg-purple-deep/90 disabled:opacity-50 text-white text-sm font-semibold shadow-xs cursor-pointer inline-flex items-center gap-2 shrink-0">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                                                <span>Simpan Klasifikasi</span>
                                            </button>
                                        </div>

                                        <div x-show="serviceType === 'psikotes'" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-slate-100">
                                            <div>
                                                <label class="block text-xs font-medium text-slate-500 mb-1">Jenis / Tier Psikotes *</label>
                                                <select :name="serviceType === 'psikotes' ? 'service_tier' : null" x-model="psychotestTier" @change="syncPsychotestPackage()"
                                                        class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black min-h-[42px]">
                                                    <option value="non_industri_bakat_minat">Non-Industri Bakat Minat</option>
                                                    <option value="non_industri_khusus">Non-Industri Khusus</option>
                                                    <option value="industri">Psikotes Industri</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-xs font-medium text-slate-500 mb-1">Paket Layanan Psikotes *</label>
                                                <select :name="serviceType === 'psikotes' ? 'service_package_key' : null" x-model="psychotestPackageKey"
                                                        class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black min-h-[42px]">
                                                    <template x-for="(pkg, key) in psychotestPackagesForTier" :key="key">
                                                        <option :value="key" x-text="pkg.label"></option>
                                                    </template>
                                                </select>
                                            </div>
                                            <div x-show="psychotestTier === 'industri'" x-cloak class="sm:col-span-2">
                                                <label class="block text-xs font-medium text-slate-500 mb-1">Perusahaan (Opsional — dari Daftar Perusahaan)</label>
                                                <select :name="(serviceType === 'psikotes' && psychotestTier === 'industri') ? 'company_id' : null"
                                                        class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black min-h-[42px]">
                                                    <option value="">-- Tanpa Perusahaan / Umum --</option>
                                                    @foreach(($companies ?? collect()) as $comp)
                                                        <option value="{{ $comp->id }}">{{ $comp->name }} ({{ $comp->category === 'kerja_sama' ? 'Kerja Sama' : 'Umum' }})</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            <div class="grid grid-cols-1 gap-5 items-start">
                                
                                {{-- Card: Formulir Terakhir & Informasi Klien Terdaftar --}}
                                <div class="space-y-4">
                                    {{-- Formulir Terakhir --}}
                                    <div class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                        <div class="px-5 py-5 bg-purple-deep border-b border-[#EDE1FA] flex items-center justify-between">
                                            <h4 class="font-bold text-white text-xs sm:text-sm uppercase tracking-wider">
                                                Formulir Terakhir yang Diisi
                                            </h4>
                                        </div>
                                        <div class="p-4 bg-white">
                                            <div class="bg-slate-50 border border-slate-100 rounded-lg p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                                @if($latestForm)
                                                <div>
                                                    <span class="text-xs font-medium text-slate-500 block">Formulir Terakhir:</span>
                                                    <span class="text-sm font-medium text-black block mt-0.5">{{ $latestForm->form_type_label }}</span>
                                                </div>
                                                <div class="sm:text-right">
                                                    <span class="text-xs font-medium text-slate-500 block">Waktu Pengisian:</span>
                                                    <span class="text-sm font-medium text-black block mt-0.5">{{ $latestForm->created_at ? $latestForm->created_at->locale('id')->isoFormat('D MMMM Y, HH:mm') : '-' }}</span>
                                                </div>
                                                @else
                                                <span class="text-sm font-medium text-slate-400 italic">Belum ada riwayat pengisian formulir pendaftaran online.</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Informasi Klien Terdaftar (10 Field Sesuai Biodata Klien) --}}
                                    <div class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                        <div class="px-5 py-5 bg-purple-deep border-b border-[#EDE1FA] flex items-center justify-between">
                                            <h4 class="font-bold text-white text-xs sm:text-sm uppercase tracking-wider">
                                                Informasi Klien Terdaftar
                                            </h4>
                                        </div>
                                        <div class="p-4 bg-white">
                                            @if($client)
                                            <div class="grid grid-cols-1 gap-4">
                                                {{-- 1. Nama Lengkap --}}
                                                <div>
                                                    <span class="text-xs font-medium text-slate-500 block mb-1">Nama Lengkap</span>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center">
                                                        <span class="text-sm font-medium text-black">{{ $booking->display_client_name ?: ($client->name ?? '-') }}</span>
                                                    </div>
                                                </div>

                                                {{-- 2. Nama Perusahaan --}}
                                                <div>
                                                    <span class="text-xs font-medium text-slate-500 block mb-1">Nama Perusahaan</span>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center">
                                                        <span class="text-sm font-medium text-black">{{ $client->company_name ?? ($client->pic_name ?? '-') }}</span>
                                                    </div>
                                                </div>

                                                {{-- 3. Pekerjaan / Jabatan Saat Ini --}}
                                                <div>
                                                    <span class="text-xs font-medium text-slate-500 block mb-1">Pekerjaan / Jabatan Saat Ini</span>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center">
                                                        <span class="text-sm font-medium text-black">{{ $clientJobTitle ?: '-' }}</span>
                                                    </div>
                                                </div>

                                                {{-- 4. Jenis Kelamin --}}
                                                <div>
                                                    <span class="text-xs font-medium text-slate-500 block mb-1">Jenis Kelamin</span>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center">
                                                        <span class="text-sm font-medium text-black">{{ $client->gender_label ?: '-' }}</span>
                                                    </div>
                                                </div>

                                                {{-- 5 & 6. Tempat, Tanggal Lahir --}}
                                                <div>
                                                    <div class="grid grid-cols-2 gap-2">
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">Tempat Lahir</label>
                                                            <div class="px-3 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                                {{ $client->birth_place ?? '-' }}
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">Tanggal Lahir</label>
                                                            <div class="px-2.5 sm:px-3 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                                {{ $client->dob ? $client->dob->locale('id')->isoFormat('D MMMM Y') : '-' }}
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                {{-- 6. No. Telepon --}}
                                                <div>
                                                    <span class="text-xs font-medium text-slate-500 block mb-1">No. Telepon</span>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center">
                                                        <span class="text-sm font-medium text-black">{{ $client->phone ?? '-' }}</span>
                                                    </div>
                                                </div>

                                                {{-- 7. Alamat Email --}}
                                                <div>
                                                    <span class="text-xs font-medium text-slate-500 block mb-1">Alamat Email</span>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center">
                                                        <span class="text-sm font-medium text-black break-all">{{ $client->email ?? '-' }}</span>
                                                    </div>
                                                </div>

                                                {{-- 8. Pendidikan Terakhir --}}
                                                <div>
                                                    <span class="text-xs font-medium text-slate-500 block mb-1">Pendidikan Terakhir</span>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center">
                                                        <span class="text-sm font-medium text-black">{{ $client->education_label ?? $client->education ?? '-' }}</span>
                                                    </div>
                                                </div>

                                                {{-- 9. Agama / Kepercayaan --}}
                                                <div>
                                                    <span class="text-xs font-medium text-slate-500 block mb-1">Agama / Kepercayaan</span>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center">
                                                        <span class="text-sm font-medium text-black">{{ $client->religion_label ?: '-' }}</span>
                                                    </div>
                                                </div>

                                                {{-- 10. Alamat Lengkap --}}
                                                <div>
                                                    <span class="text-xs font-medium text-slate-500 block mb-1">Alamat</span>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center">
                                                        <span class="text-sm font-medium text-black leading-relaxed">{{ $client->address ?? '-' }}</span>
                                                    </div>
                                                </div>
                                            </div>
                                            @else
                                            <p class="text-xs text-slate-400 italic py-3 text-center">Data klien tidak ditemukan.</p>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                {{-- Card: Paket Layanan & Tarif --}}
                                <div class="space-y-4">
                                    <div class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                        <div class="px-5 py-5 bg-purple-deep border-b border-[#EDE1FA] flex items-center justify-between">
                                            <h4 class="font-bold text-white text-xs sm:text-sm uppercase tracking-wider">
                                                Paket Layanan
                                            </h4>
                                            @if(auth()->user()->isAdmin())
                                            <div class="flex items-center gap-2">
                                                <button type="button" x-show="!editPaket" @click="enterEditCard('editPaket')"
                                                        class="inline-flex items-center justify-center p-2 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white transition cursor-pointer"
                                                        title="Ubah Paket Layanan">
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                </button>
                                                <div x-show="editPaket" x-cloak class="flex items-center gap-2">
                                                    <button type="button" @click="requestCancelCard('editPaket')"
                                                            class="text-xs font-semibold px-2.5 py-1 rounded-lg bg-white hover:bg-purple-50 text-purple-deep border border-[#D9C2F0] transition cursor-pointer flex items-center gap-1 shadow-xs"
                                                            title="Batalkan perubahan">
                                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                                        <span>Batal</span>
                                                    </button>
                                                    <button type="submit" form="form-booking-detail" @click="prepareSubmit('step-1')"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-purple-deep hover:bg-purple-900 border border-white/40 text-white text-xs font-semibold transition cursor-pointer shadow-xs">
                                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                                                        <span>Simpan</span>
                                                    </button>
                                                </div>
                                            </div>
                                            @endif
                                        </div>

                                        <div class="p-4 space-y-3">
                                            {{-- View Mode Paket --}}
                                            <div x-show="!editPaket" class="space-y-2.5">
                                                {{-- 4 Field Rincian: Jenis, Metode, Klien, Kategori --}}
                                                <div class="space-y-2.5">
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Jenis</label>
                                                        <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black" x-text="isPackageConfigured ? counselingJenis : '-'"></div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Metode</label>
                                                        <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black" x-text="isPackageConfigured ? counselingMetode : '-'"></div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Klien</label>
                                                        <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black" x-text="isPackageConfigured ? counselingKlien : '-'"></div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Kategori</label>
                                                        <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black" x-text="isPackageConfigured ? counselingKategori : '-'"></div>
                                                    </div>
                                                </div>

                                                {{-- Card Paket Terpilih --}}
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Paket Terpilih</label>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black" x-text="isPackageConfigured ? fullCounselingTitle : 'Belum ditentukan'"></div>
                                                </div>

                                                {{-- Card Total Harga per Sesi --}}
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Harga per Sesi</label>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center justify-between text-sm font-medium text-black">
                                                        <span x-text="isPackageConfigured ? formatRupiah(counselingPrice) : '-'"></span>
                                                        <span class="text-xs font-medium text-slate-400">*sebelum PPN & PPh</span>
                                                    </div>
                                                </div>
                                            </div>

                                            {{-- Edit Mode Paket --}}
                                            <div x-show="editPaket" x-cloak class="space-y-2.5">
                                                <div class="space-y-2.5">
                                                    <div class="bg-slate-50 border border-slate-100 rounded-lg p-3 space-y-1">
                                                        <label class="block text-xs font-medium text-slate-500">Jenis</label>
                                                        <select x-model="counselingJenis" class="w-full px-3 py-2 border border-transparent rounded-lg text-xs bg-white font-medium text-black focus:outline-none focus:ring-0">
                                                            <option value="Reguler">Reguler</option>
                                                            <option value="Pro">Pro</option>
                                                        </select>
                                                    </div>
                                                    <div class="bg-slate-50 border border-slate-100 rounded-lg p-3 space-y-1">
                                                        <label class="block text-xs font-medium text-slate-500">Metode</label>
                                                        <select x-model="counselingMetode" class="w-full px-3 py-2 border border-transparent rounded-lg text-xs bg-white font-medium text-black focus:outline-none focus:ring-0">
                                                            <option value="Offline">Offline</option>
                                                            <option value="Online">Online</option>
                                                        </select>
                                                    </div>
                                                    <div class="bg-slate-50 border border-slate-100 rounded-lg p-3 space-y-1">
                                                        <label class="block text-xs font-medium text-slate-500">Klien</label>
                                                        <select x-model="counselingKlien" class="w-full px-3 py-2 border border-transparent rounded-lg text-xs bg-white font-medium text-black focus:outline-none focus:ring-0">
                                                            <option value="WNI">WNI</option>
                                                            <option value="WNA">WNA</option>
                                                        </select>
                                                    </div>
                                                    <div class="bg-slate-50 border border-slate-100 rounded-lg p-3 space-y-1">
                                                        <label class="block text-xs font-medium text-slate-500">Kategori</label>
                                                        <select x-model="counselingKategori" class="w-full px-3 py-2 border border-transparent rounded-lg text-xs bg-white font-medium text-black focus:outline-none focus:ring-0">
                                                            <option value="Umum">Umum</option>
                                                            <option value="Kerja Sama">Kerja Sama (Civitas UC Aktif: Mahasiswa / Karyawan)</option>
                                                        </select>
                                                        <p class="text-[11px] font-medium text-slate-500 pt-1">Tarif Kerja Sama konseling berlaku untuk civitas UC aktif (mahasiswa/karyawan); pembayaran personal ditagih H-1, sedangkan yang ditanggung unit/HCM masuk Rekap Bulanan (I).</p>
                                                    </div>
                                                </div>

                                                {{-- Card Paket Terpilih (Sinkron dengan View) --}}
                                                <div class="bg-slate-50 border border-slate-100 rounded-lg p-3.5 space-y-1">
                                                    <span class="text-xs font-medium text-slate-500 block">Paket Terpilih:</span>
                                                    <span class="text-sm font-medium text-black block mt-0.5" x-text="fullCounselingTitle"></span>
                                                </div>

                                                {{-- Card Live Estimasi Harga per Sesi (Sinkron dengan View) --}}
                                                <div class="bg-slate-50 border border-slate-100 rounded-lg p-3.5 space-y-1">
                                                    <span class="text-xs font-medium text-slate-500 block">Harga per Sesi:</span>
                                                    <div class="flex items-baseline gap-2 mt-0.5">
                                                        <span class="text-sm font-medium text-black" x-text="formatRupiah(counselingPrice)"></span>
                                                        <span class="text-xs font-medium text-slate-400">*sebelum PPN & PPh</span>
                                                    </div>
                                                </div>

                                                <input type="hidden" name="counseling_type" :value="fullCounselingTitle" :disabled="!editPaket">
                                                <input type="hidden" name="price" :value="counselingPrice" :disabled="!editPaket">
                                                <input type="hidden" name="overtime_price" :value="counselingOvertime" :disabled="!editPaket">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- ========================================================= --}}
                        {{-- STEP 2: PENJADWALAN, PSIKOLOG & LOKASI SESI               --}}
                        {{-- ========================================================= --}}
                        <div x-show="activeStep === 2" x-cloak class="space-y-4">

                            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                                
                                {{-- Kolom Kiri (5/12): Penugasan Psikolog --}}
                                <div class="lg:col-span-5 space-y-4">
                                    <div class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                        <div class="px-5 py-5 bg-purple-deep border-b border-[#EDE1FA] flex items-center justify-between">
                                            <h4 class="font-bold text-white text-xs sm:text-sm uppercase tracking-wider">
                                                {{ $booking->kategori === 'konseling' ? 'Penugasan Psikolog' : 'Tim Penguji' }}
                                            </h4>
                                            @if(auth()->user()->isAdmin())
                                            <div class="flex items-center gap-2">
                                                <button type="button" x-show="!editKonselor" @click="enterEditCard('editKonselor')"
                                                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold transition cursor-pointer">
                                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                    <span>Ubah</span>
                                                </button>
                                                <div x-show="editKonselor" x-cloak class="flex items-center gap-2">
                                                    <button type="button" @click="requestCancelCard('editKonselor')"
                                                            class="text-xs font-semibold px-2.5 py-1 rounded-lg bg-white hover:bg-purple-50 text-purple-deep border border-[#D9C2F0] transition cursor-pointer flex items-center gap-1 shadow-xs"
                                                            title="Batalkan perubahan">
                                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                                        <span>Batal</span>
                                                    </button>
                                                    <button type="submit" form="form-booking-detail" @click="prepareSubmit('step-2')"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-purple-deep hover:bg-purple-900 border border-white/40 text-white text-xs font-semibold transition cursor-pointer shadow-xs">
                                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                                                        <span>Simpan</span>
                                                    </button>
                                                </div>
                                            </div>
                                            @endif
                                        </div>

                                        <div class="p-4 space-y-3">
                                            @if($booking->kategori === 'konseling')
                                            <div x-show="!editKonselor">
                                                <label class="block text-xs font-medium text-slate-500 mb-1">Psikolog Bertugas</label>
                                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                    {{ $booking->counselor ? $booking->counselor->name : 'Belum Ditugaskan' }}
                                                </div>
                                            </div>

                                            <div x-show="editKonselor" x-cloak class="bg-slate-50 border border-slate-100 rounded-lg p-4 space-y-2">
                                                <label class="block text-xs font-medium text-slate-500">Pilih Psikolog Bertugas:</label>
                                                <select name="counselor_id" x-model="counselorIdVal" :disabled="!editKonselor" @change="syncStatusWithSchedule()"
                                                    class="w-full px-3 py-2 border border-transparent rounded-lg text-sm focus:outline-none focus:ring-0 bg-white font-medium text-black">
                                                    <option value="">-- Belum Ditugaskan --</option>
                                                    @foreach($counselors as $counselor)
                                                    <option value="{{ $counselor->id }}" {{ old('counselor_id', $booking->counselor_id) == $counselor->id ? 'selected' : '' }}>
                                                        {{ $counselor->name }}
                                                    </option>
                                                    @endforeach
                                                </select>
                                                <p class="text-[11px] text-slate-500 italic">*Status sesi otomatis tersinkronisasi saat psikolog dipilih.</p>
                                            </div>
                                            @else
                                            <div class="space-y-2.5">
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Staff Penguji</label>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                        {{ $booking->staffPenguji->name ?? '-' }}
                                                    </div>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Staff Koreksi</label>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                        {{ $booking->staffKoreksi->name ?? '-' }}
                                                    </div>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Staff Pelapor</label>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                        {{ $booking->staffPelapor->name ?? '-' }}
                                                    </div>
                                                </div>
                                            </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                {{-- Kolom Kanan (7/12): Jadwal, Waktu, Durasi & Lokasi --}}
                                <div class="lg:col-span-7 space-y-4">
                                    <div class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                        <div class="px-5 py-5 bg-purple-deep border-b border-[#EDE1FA] flex items-center justify-between">
                                            <h4 class="font-bold text-white text-xs sm:text-sm uppercase tracking-wider">
                                                Jadwal, Waktu & Lokasi Pertemuan
                                            </h4>
                                            @if(auth()->user()->isAdmin())
                                            <div class="flex items-center gap-2">
                                                <button type="button" x-show="!editJadwal" @click="enterEditCard('editJadwal')"
                                                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold transition cursor-pointer">
                                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                    <span>Ubah</span>
                                                </button>
                                                <div x-show="editJadwal" x-cloak class="flex items-center gap-2">
                                                    <button type="button" @click="requestCancelCard('editJadwal')"
                                                            class="text-xs font-semibold px-2.5 py-1 rounded-lg bg-white hover:bg-purple-50 text-purple-deep border border-[#D9C2F0] transition cursor-pointer flex items-center gap-1 shadow-xs"
                                                            title="Batalkan perubahan">
                                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                                        <span>Batal</span>
                                                    </button>
                                                    <button type="submit" form="form-booking-detail" @click="prepareSubmit('step-2')"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-purple-deep hover:bg-purple-900 border border-white/40 text-white text-xs font-semibold transition cursor-pointer shadow-xs">
                                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                                                        <span>Simpan</span>
                                                    </button>
                                                </div>
                                            </div>
                                            @endif
                                        </div>

                                        <div class="p-4 space-y-3">
                                            {{-- View Mode Jadwal --}}
                                            <div x-show="!editJadwal" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Tanggal Permintaan Booking</label>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                        {{ $booking->tanggal_booking_dibuat ? $booking->tanggal_booking_dibuat->locale('id')->isoFormat('D MMMM Y') : '-' }}
                                                    </div>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Tanggal Sesi Dijadwalkan</label>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                        {{ $booking->tanggal_dijadwalkan ? $booking->tanggal_dijadwalkan->locale('id')->isoFormat('D MMMM Y') : 'Belum Dijadwalkan' }}
                                                    </div>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Jam Mulai Sesi</label>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black" x-text="startTimeVal ? startTimeVal + ' WIB' : '-' "></div>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Jam Selesai Sesi</label>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black" x-text="endTimeVal ? endTimeVal + ' WIB' : '-' "></div>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Durasi Sesi Riil</label>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black" x-text="durationFormatted"></div>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Status Overtime (&gt;90 mnt)</label>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black" x-text="calculatedDurationMinutes === 0 ? '-' : (isOvertime ? `Overtime (${overtimeUnits}x)` : 'Tidak')"></div>
                                                </div>
                                                <div class="sm:col-span-2">
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Metode & Ruangan</label>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                        {{ match($sessionType) {
                                                            'online' => 'Online (Google Meet / Zoom)',
                                                            'whatsapp' => 'Konsultasi WhatsApp',
                                                            default => 'Tatap Muka (Offline di Ruang PSC)',
                                                        } }}
                                                        {{ $location ? ' - ' . $location : '' }}
                                                    </div>
                                                </div>
                                                @if($booking->rescheduled_at)
                                                <div class="sm:col-span-2">
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Riwayat Reschedule Terakhir</label>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                        {{ $booking->rescheduled_at->locale('id')->isoFormat('D MMMM Y, HH:mm') }} —
                                                        {{ $booking->rescheduled_by === 'psychologist' ? 'Permintaan Psikolog / UC PSC (Pembayaran Aman)' : 'Permintaan Klien' }}
                                                    </div>
                                                </div>
                                                @endif
                                                <div class="sm:col-span-2">
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Sinkronisasi Google Calendar Pribadi</label>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex flex-wrap items-center justify-between gap-2 text-sm font-medium text-black">
                                                        <span>
                                                            @if($booking->gcal_sync_status === 'synced')
                                                                Tersinkron ke Google Calendar ({{ $booking->last_gcal_synced_at ? $booking->last_gcal_synced_at->locale('id')->isoFormat('D MMMM Y, HH:mm') : '-' }})
                                                            @elseif($booking->gcal_sync_status === 'pending_auth' || $booking->gcal_sync_status === 'failed')
                                                                GCal belum sinkron (pastikan OAuth Google Calendar terhubung di Profil Saya)
                                                            @else
                                                                Otomatis disinkronkan saat status Terjadwal &amp; Konfirmasi (GCal)
                                                            @endif
                                                        </span>
                                                        @if($booking->tanggal_dijadwalkan)
                                                            <button type="submit" form="form-sync-gcal" class="px-3 py-1 rounded-lg bg-white border border-[#D9C2F0] text-purple-deep hover:bg-purple-50 text-xs font-semibold cursor-pointer">
                                                                Sync ke GCal
                                                            </button>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>

                                            {{-- Edit Mode Jadwal --}}
                                            <div x-show="editJadwal" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                <div class="bg-slate-50 border border-slate-100 rounded-lg p-3 space-y-1">
                                                    <label class="block text-xs font-medium text-slate-500">Tanggal Booking Dibuat</label>
                                                    <input type="date" name="tanggal_booking_dibuat" :disabled="!editJadwal" value="{{ old('tanggal_booking_dibuat', $tanggalBookingVal) }}"
                                                        class="w-full px-3 py-1.5 border border-[#D9C2F0] rounded-lg text-xs bg-white font-medium text-black">
                                                </div>
                                                <div class="bg-slate-50 border border-slate-100 rounded-lg p-3 space-y-1">
                                                    <label class="block text-xs font-medium text-slate-500">Tanggal Sesi Dijadwalkan</label>
                                                    <input type="date" name="tanggal_dijadwalkan" :disabled="!editJadwal" x-model="tanggalDijadwalkanVal" @change="syncStatusWithSchedule()" @input="syncStatusWithSchedule()"
                                                        class="w-full px-3 py-1.5 border border-[#D9C2F0] rounded-lg text-xs bg-white font-medium text-black">
                                                </div>
                                                <div class="bg-slate-50 border border-slate-100 rounded-lg p-3 space-y-1">
                                                    <label class="block text-xs font-medium text-slate-500">Jam Mulai Sesi</label>
                                                    <input type="time" name="start_time" :disabled="!editJadwal" x-model="startTimeVal"
                                                        @change="syncStatusWithDuration()" @input="syncStatusWithDuration()"
                                                        class="w-full px-3 py-1.5 border border-[#D9C2F0] rounded-lg text-xs bg-white font-medium text-black">
                                                </div>
                                                <div class="bg-slate-50 border border-slate-100 rounded-lg p-3 space-y-1">
                                                    <label class="block text-xs font-medium text-slate-500">Jam Selesai Sesi</label>
                                                    <input type="time" name="end_time" :disabled="!editJadwal" x-model="endTimeVal" @change="syncStatusWithDuration()" @input="syncStatusWithDuration()"
                                                        class="w-full px-3 py-1.5 border border-[#D9C2F0] rounded-lg text-xs bg-white font-medium text-black">
                                                </div>
                                                <div class="bg-slate-50 border border-slate-100 rounded-lg p-3 space-y-1">
                                                    <label class="block text-xs font-medium text-slate-500">Metode Sesi</label>
                                                    <select name="session_type" :disabled="!editJadwal" x-model="sessionType"
                                                        class="w-full px-3 py-1.5 border border-transparent rounded-lg text-xs bg-white font-medium text-black focus:outline-none focus:ring-0">
                                                        <option value="tatap_muka">Tatap Muka (Offline di Ruang PSC)</option>
                                                        <option value="online">Online (Google Meet / Zoom)</option>
                                                        <option value="whatsapp">Konsultasi WhatsApp</option>
                                                    </select>
                                                </div>
                                                <div class="bg-slate-50 border border-slate-100 rounded-lg p-3 space-y-1">
                                                    <label class="block text-xs font-medium text-slate-500">Ruangan / Link Meet</label>
                                                    <input type="text" name="location" :disabled="!editJadwal" value="{{ old('location', $location) }}"
                                                        :placeholder="sessionType === 'online' ? 'https://meet.google.com/...' : 'Ruang 2133 (atau ruang tentatif Lt. 21)'"
                                                        class="w-full px-3 py-1.5 border border-[#D9C2F0] rounded-lg text-xs bg-white font-medium text-black">
                                                </div>
                                                @if($booking->kategori === 'konseling')
                                                <div class="sm:col-span-2 bg-slate-50 border border-slate-100 rounded-lg p-3 space-y-1">
                                                    <label class="block text-xs font-medium text-slate-500">Pihak Pemohon Reschedule (Jika Jadwal Berubah)</label>
                                                    <select name="rescheduled_by" :disabled="!editJadwal" x-model="rescheduledByVal"
                                                        class="w-full px-3 py-1.5 border border-[#D9C2F0] rounded-lg text-xs bg-white font-medium text-black focus:outline-none focus:ring-0">
                                                        <option value="client">Permintaan Klien (&lt; 24 jam pembayaran hangus)</option>
                                                        <option value="psychologist">Permintaan Psikolog / UC PSC (&lt; 24 jam pembayaran tetap aman)</option>
                                                    </select>
                                                </div>
                                                @endif
                                                <div class="sm:col-span-2 bg-slate-50 border border-slate-100 rounded-lg p-3">
                                                    <p class="text-xs font-medium text-slate-500">
                                                        Catatan Kebijakan Reschedule: Jika jadwal diubah atas permintaan klien kurang dari 24 jam sebelum sesi dimulai (atau saat sesi berlangsung) dan pembayaran H-1 sudah lunas, pembayaran sebelumnya dinyatakan hangus. Jika reschedule berasal dari pihak psikolog/UC PSC, pembayaran klien tetap aman.
                                                    </p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- ========================================================= --}}
                        {{-- STEP 3: TAGIHAN, OVERTIME & STATUS PEMBAYARAN FINANCE     --}}
                        {{-- ========================================================= --}}
                        <div x-show="activeStep === 3" x-cloak class="space-y-4">

                            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                                
                                {{-- Kolom Kiri (6/12): Rincian Biaya Pokok & Overtime --}}
                                <div class="lg:col-span-6 space-y-4">
                                    <div class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                        <div class="px-5 py-5 bg-purple-deep border-b border-[#EDE1FA] flex items-center justify-between">
                                            <h4 class="font-bold text-white text-xs sm:text-sm uppercase tracking-wider">
                                                Kalkulasi Biaya Sesi & Overtime
                                            </h4>
                                        </div>
                                        <div class="p-4 space-y-3">
                                            <div class="bg-slate-50 border border-slate-100 rounded-lg p-3.5 flex items-center justify-between">
                                                <span class="text-xs font-medium text-slate-500">Tarif Pokok (1 Sesi / 60 Menit):</span>
                                                <span class="text-sm font-medium text-black" x-text="formatRupiah(counselingPrice)"></span>
                                            </div>

                                            <div class="bg-slate-50 border border-slate-100 rounded-lg p-3.5 flex items-center justify-between">
                                                <div>
                                                    <span class="text-xs font-medium text-slate-500 block">Biaya Overtime:</span>
                                                    <span class="text-[11px] text-slate-400" x-text="isOvertime ? `Terhitung (${overtimeUnits}x × ${formatRupiah(counselingOvertime)})` : 'Tidak Ada Overtime'"></span>
                                                </div>
                                                <span class="text-sm font-medium text-black" x-text="formatRupiah(overtimeAmount)"></span>
                                            </div>

                                            <div class="bg-slate-50 border border-slate-100 rounded-lg p-3.5 flex items-center justify-between">
                                                <div>
                                                    <span class="text-xs font-medium text-slate-500 block">Total Tagihan Sesi:</span>
                                                    <span class="text-[11px] text-slate-400 italic">*Belum termasuk PPh dan PPN</span>
                                                </div>
                                                <span class="text-sm font-medium text-black" x-text="formatRupiah(totalBillAmount)"></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Kolom Kanan (6/12): Alur Nota & Pembayaran UC Finance --}}
                                <div class="lg:col-span-6 space-y-4">
                                    <div class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                        <div class="px-5 py-5 bg-purple-deep border-b border-[#EDE1FA] flex items-center justify-between">
                                            <h4 class="font-bold text-white text-xs sm:text-sm uppercase tracking-wider">
                                                Status Pembayaran UC Finance
                                            </h4>
                                            @if(auth()->user()->isAdmin())
                                            <div class="flex items-center gap-2">
                                                <button type="button" x-show="!editPembayaran" @click="enterEditCard('editPembayaran')"
                                                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold transition cursor-pointer">
                                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                    <span>Ubah</span>
                                                </button>
                                                <div x-show="editPembayaran" x-cloak class="flex items-center gap-2">
                                                    <button type="button" @click="requestCancelCard('editPembayaran')"
                                                            class="text-xs font-semibold px-2.5 py-1 rounded-lg bg-white hover:bg-purple-50 text-purple-deep border border-[#D9C2F0] transition cursor-pointer flex items-center gap-1 shadow-xs"
                                                            title="Batalkan perubahan">
                                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                                        <span>Batal</span>
                                                    </button>
                                                    <button type="submit" form="form-booking-detail" @click="prepareSubmit('step-3')"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-purple-deep hover:bg-purple-900 border border-white/40 text-white text-xs font-semibold transition cursor-pointer shadow-xs">
                                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                                                        <span>Simpan</span>
                                                    </button>
                                                </div>
                                            </div>
                                            @endif
                                        </div>

                                        <div class="p-4 space-y-3">
                                            {{-- View Mode Pembayaran --}}
                                            <div x-show="!editPembayaran" class="space-y-3">
                                                @if($booking->is_payment_forfeited)
                                                    <div class="bg-slate-50 border border-slate-100 rounded-lg p-3.5 space-y-1">
                                                        <span class="text-xs font-medium text-slate-500 block">Status Pembayaran Sebelumnya:</span>
                                                        <span class="text-sm font-medium text-black block mt-0.5">
                                                            Hangus (Rp {{ number_format((float) ($booking->forfeited_amount ?? 0), 0, ',', '.') }}) — {{ $booking->forfeited_reason ?: 'Reschedule mendadak < 24 jam' }}
                                                        </span>
                                                    </div>
                                                @endif

                                                <div class="bg-slate-50 border border-slate-100 rounded-lg p-3.5 space-y-1">
                                                    <span class="text-xs font-medium text-slate-500 block">Sumber Pembayaran / Skema Penagihan:</span>
                                                    <span class="text-sm font-medium text-black block mt-0.5">
                                                        {{ $booking->billing_scheme === 'I' ? 'Internal UC / HCM (Rekap Bulanan — I)' : 'Pribadi (Tagihan H-1)' }}
                                                    </span>
                                                </div>

                                                <div class="bg-slate-50 border border-slate-100 rounded-lg p-3.5 space-y-1">
                                                    <span class="text-xs font-medium text-slate-500 block">Status Pembayaran Saat Ini:</span>
                                                    <span class="text-sm font-medium text-black block mt-0.5">
                                                        {{ match($booking->payment_workflow_status) {
                                                            'draft_ke_finance' => 'Pengajuan Nota (Finance)',
                                                            'menunggu_bayar' => 'Menunggu Pembayaran (VA)',
                                                            'lunas' => 'Lunas',
                                                            'lunas_overtime' => 'Lunas (Overtime)',
                                                            default => 'Belum Ada Tagihan',
                                                        } }}
                                                    </span>
                                                </div>

                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                    <div class="bg-slate-50 border border-slate-100 rounded-lg p-3.5 space-y-1">
                                                        <span class="text-xs font-medium text-slate-500 block">Nominal Final UC Finance:</span>
                                                        <span class="text-sm font-medium text-black block mt-0.5">
                                                            {{ $booking->final_price ? 'Rp ' . number_format((float) $booking->final_price, 0, ',', '.') : 'Belum diinput' }}
                                                        </span>
                                                    </div>
                                                    <div class="bg-slate-50 border border-slate-100 rounded-lg p-3.5 space-y-1">
                                                        <span class="text-xs font-medium text-slate-500 block">Nomor VA / Invoice Finance:</span>
                                                        <span class="text-sm font-medium text-black block mt-0.5">
                                                            {{ trim(($booking->finance_invoice_number ?: '') . ($booking->va_number ? ' · VA: ' . $booking->va_number : ''), ' ·') ?: '-' }}
                                                        </span>
                                                    </div>
                                                </div>

                                                <div class="bg-slate-50 border border-slate-100 rounded-lg p-3.5 space-y-1">
                                                    <span class="text-xs font-medium text-slate-500 block">Catatan Bukti Transfer (Diteruskan ke UC Finance):</span>
                                                    <span class="text-sm font-medium text-black block mt-0.5">{{ $booking->payment_proof_notes ?: '-' }}</span>
                                                </div>

                                                @if($booking->is_overtime)
                                                    <div class="bg-slate-50 border border-slate-100 rounded-lg p-3.5 space-y-1">
                                                        <span class="text-xs font-medium text-slate-500 block">Tagihan Nota Overtime Terpisah:</span>
                                                        <span class="text-sm font-medium text-black block mt-0.5">
                                                            Status: {{ match($booking->overtime_payment_status) {
                                                                'menunggu_nota' => 'Perlu Pengajuan Nota Overtime ke Finance',
                                                                'menunggu_bayar' => 'Menunggu Bayar Overtime (VA: ' . ($booking->overtime_va_number ?: '-') . ')',
                                                                'lunas' => 'Overtime Lunas',
                                                                default => 'Belum Diproses',
                                                            } }}
                                                            @if($booking->overtime_final_price)
                                                                · Nominal Final: Rp {{ number_format((float) $booking->overtime_final_price, 0, ',', '.') }}
                                                            @endif
                                                        </span>
                                                    </div>
                                                @endif
                                            </div>

                                            {{-- Edit Mode Pembayaran --}}
                                            <div x-show="editPembayaran" x-cloak class="space-y-3">
                                                <div class="bg-slate-50 border border-slate-100 rounded-lg p-3 space-y-1.5">
                                                    <label class="block text-xs font-medium text-slate-500">Sumber Pembayaran / Skema Penagihan</label>
                                                    <select name="billing_scheme" :disabled="!editPembayaran"
                                                        class="w-full px-3 py-2 border border-[#D9C2F0] rounded-lg text-xs bg-white font-medium text-black">
                                                        <option value="v" {{ $booking->billing_scheme !== 'I' ? 'selected' : '' }}>Pribadi (Tagihan H-1)</option>
                                                        <option value="I" {{ $booking->billing_scheme === 'I' ? 'selected' : '' }}>Internal UC / HCM (Rekap Bulanan — I)</option>
                                                    </select>
                                                </div>

                                                <div class="bg-slate-50 border border-slate-100 rounded-lg p-3 space-y-1.5">
                                                    <label class="block text-xs font-medium text-slate-500">Pilih Status Pembayaran</label>
                                                    <select name="payment_workflow_status" :disabled="!editPembayaran" x-model="paymentStatusVal" @change="onPaymentStatusChange()"
                                                        class="w-full px-3 py-2 border border-[#D9C2F0] rounded-lg text-xs bg-white font-medium text-black">
                                                        <option value="menunggu_sesi_selesai">Belum Ada Tagihan</option>
                                                        <option value="draft_ke_finance">Pengajuan Nota (Email ke Finance)</option>
                                                        <option value="menunggu_bayar">Menunggu Pembayaran (Invoice + VA)</option>
                                                        <option value="lunas">Lunas</option>
                                                        <option value="lunas_overtime">Lunas (Overtime)</option>
                                                    </select>
                                                </div>

                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                    <div class="bg-slate-50 border border-slate-100 rounded-lg p-3 space-y-1.5">
                                                        <label class="block text-xs font-medium text-slate-500">Nominal Final UC Finance (Rp)</label>
                                                        <input type="number" name="final_price" :disabled="!editPembayaran" value="{{ old('final_price', $booking->final_price) }}" placeholder="Harga final + pajak"
                                                            class="w-full px-3 py-2 border border-[#D9C2F0] rounded-lg text-xs bg-white font-medium text-black">
                                                    </div>
                                                    <div class="bg-slate-50 border border-slate-100 rounded-lg p-3 space-y-1.5">
                                                        <label class="block text-xs font-medium text-slate-500">Nomor Invoice Finance</label>
                                                        <input type="text" name="finance_invoice_number" :disabled="!editPembayaran" value="{{ old('finance_invoice_number', $booking->finance_invoice_number) }}" placeholder="No. Invoice UC Finance"
                                                            class="w-full px-3 py-2 border border-[#D9C2F0] rounded-lg text-xs bg-white font-medium text-black">
                                                    </div>
                                                </div>

                                                <div class="bg-slate-50 border border-slate-100 rounded-lg p-3 space-y-1.5">
                                                    <label class="block text-xs font-medium text-slate-500">Nomor VA / Referensi Invoice</label>
                                                    <input type="text" name="va_number" :disabled="!editPembayaran" x-model="vaNumberVal" placeholder="Contoh: 988001234567"
                                                        class="w-full px-3 py-2 border border-[#D9C2F0] rounded-lg text-xs bg-white font-medium text-black">
                                                </div>

                                                <div class="bg-slate-50 border border-slate-100 rounded-lg p-3 space-y-1.5">
                                                    <label class="block text-xs font-medium text-slate-500">Catatan Bukti Transfer (Dikirim ke Finance)</label>
                                                    <input type="text" name="payment_proof_notes" :disabled="!editPembayaran" value="{{ old('payment_proof_notes', $booking->payment_proof_notes) }}" placeholder="Contoh: Bukti diterima & diteruskan via email"
                                                        class="w-full px-3 py-2 border border-[#D9C2F0] rounded-lg text-xs bg-white font-medium text-black">
                                                </div>

                                                @if($booking->is_overtime)
                                                    <div class="bg-slate-50 border border-slate-100 rounded-lg p-3 space-y-2.5">
                                                        <label class="block text-xs font-medium text-slate-500">Nota &amp; Pembayaran Overtime (Terpisah)</label>
                                                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                                            <select name="overtime_payment_status" :disabled="!editPembayaran" class="w-full px-3 py-2 border border-[#D9C2F0] rounded-lg text-xs bg-white font-medium text-black">
                                                                <option value="menunggu_nota" {{ $booking->overtime_payment_status === 'menunggu_nota' ? 'selected' : '' }}>Pengajuan Nota Overtime</option>
                                                                <option value="menunggu_bayar" {{ $booking->overtime_payment_status === 'menunggu_bayar' ? 'selected' : '' }}>Menunggu Bayar (VA)</option>
                                                                <option value="lunas" {{ $booking->overtime_payment_status === 'lunas' ? 'selected' : '' }}>Overtime Lunas</option>
                                                            </select>
                                                            <input type="number" name="overtime_final_price" :disabled="!editPembayaran" value="{{ old('overtime_final_price', $booking->overtime_final_price) }}" placeholder="Nominal Final OT"
                                                                class="w-full px-3 py-2 border border-[#D9C2F0] rounded-lg text-xs bg-white font-medium text-black">
                                                            <input type="text" name="overtime_va_number" :disabled="!editPembayaran" value="{{ old('overtime_va_number', $booking->overtime_va_number) }}" placeholder="No. VA Overtime"
                                                                class="w-full px-3 py-2 border border-[#D9C2F0] rounded-lg text-xs bg-white font-medium text-black">
                                                        </div>
                                                    </div>
                                                @endif

                                                <div class="bg-slate-50 border border-slate-100 rounded-lg p-3 space-y-1.5">
                                                    <label class="block text-xs font-medium text-slate-500">
                                                        Alasan Perubahan Tarif / Status Pembayaran
                                                        @if($booking->isPaid())
                                                            (Wajib diisi — transaksi sudah berstatus Lunas)
                                                        @else
                                                            (Wajib jika menurunkan tarif atau memilih Gratis)
                                                        @endif
                                                    </label>
                                                    <textarea name="audit_reason" rows="2" :disabled="!editPembayaran" placeholder="Tulis alasan singkat untuk catatan audit (minimal 5 karakter)..."
                                                        class="w-full px-3 py-2 border border-[#D9C2F0] rounded-lg text-xs bg-white font-medium text-black focus:ring-2 focus:ring-purple-deep focus:outline-none">{{ old('audit_reason') }}</textarea>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- ========================================================= --}}
                        {{-- STEP 4: STATUS LAYANAN & CATATAN KHUSUS SESI              --}}
                        {{-- ========================================================= --}}
                        <div x-show="activeStep === 4" x-cloak class="space-y-4">

                            <div class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                <div class="px-5 py-5 bg-purple-deep border-b border-[#EDE1FA] flex items-center justify-between">
                                    <h4 class="font-bold text-white text-xs sm:text-sm uppercase tracking-wider">
                                        Status Layanan & Catatan Sesi
                                    </h4>
                                    @if(auth()->user()->isAdmin())
                                    <div class="flex items-center gap-2">
                                        <button type="button" x-show="!editStatus" @click="enterEditCard('editStatus')"
                                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold transition cursor-pointer">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                            <span>Ubah</span>
                                        </button>
                                        <div x-show="editStatus" x-cloak class="flex items-center gap-2">
                                            <button type="button" @click="requestCancelCard('editStatus')"
                                                    class="text-xs font-semibold px-2.5 py-1 rounded-lg bg-white hover:bg-purple-50 text-purple-deep border border-[#D9C2F0] transition cursor-pointer flex items-center gap-1 shadow-xs"
                                                    title="Batalkan perubahan">
                                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                                <span>Batal</span>
                                            </button>
                                            <button type="submit" form="form-booking-detail" @click="prepareSubmit('step-4')"
                                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-purple-deep hover:bg-purple-900 border border-white/40 text-white text-xs font-semibold transition cursor-pointer shadow-xs">
                                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                                                <span>Simpan</span>
                                            </button>
                                        </div>
                                    </div>
                                    @endif
                                </div>

                                <div class="p-5 space-y-4">
                                    {{-- Field Status Sesi Booking --}}
                                    <div class="bg-slate-50 border border-slate-100 rounded-lg p-4 space-y-2">
                                        <label class="block text-xs font-medium text-slate-500">Status Sesi Booking (Bisa Diatur Otomatis / Manual):</label>
                                        <div x-show="!editStatus">
                                            <p class="text-sm font-medium text-black mt-0.5" x-text="getStatusLabel(statusVal)"></p>
                                        </div>
                                        <div x-show="editStatus" x-cloak>
                                            <select x-model="statusVal" :disabled="!editStatus"
                                                class="w-full px-3.5 py-2 border border-transparent rounded-lg text-sm focus:outline-none focus:ring-0 bg-white font-medium text-black">
                                                <option value="data_masuk" {{ old('status', $booking->status) === 'data_masuk' ? 'selected' : '' }}>Data Masuk</option>
                                                <option value="waiting_list" {{ old('status', $booking->status) === 'waiting_list' ? 'selected' : '' }}>Waiting List (Cari Psikolog/Jadwal)</option>
                                                <option value="menunggu_konfirmasi" {{ old('status', $booking->status) === 'menunggu_konfirmasi' ? 'selected' : '' }}>Terjadwal (Belum Konfirmasi)</option>
                                                <option value="terjadwal_gocal" {{ old('status', $booking->status) === 'terjadwal_gocal' ? 'selected' : '' }}>Terjadwal & Konfirmasi (GCal)</option>
                                                <option value="reminder_h1" {{ old('status', $booking->status) === 'reminder_h1' ? 'selected' : '' }}>Reminder & Tagihan H-1</option>
                                                <option value="perlu_bayar_overtime" {{ old('status', $booking->status) === 'perlu_bayar_overtime' ? 'selected' : '' }}>Sesi Selesai (Perlu Overtime)</option>
                                                <option value="perlu_sesi_lanjutan" {{ old('status', $booking->status) === 'perlu_sesi_lanjutan' ? 'selected' : '' }}>Sesi Selesai (Perlu Lanjutan)</option>
                                                <option value="selesai" {{ old('status', $booking->status) === 'selesai' ? 'selected' : '' }}>Sesi Selesai (Tuntas)</option>
                                                <option value="batal" {{ old('status', $booking->status) === 'batal' ? 'selected' : '' }}>Dibatalkan</option>
                                            </select>
                                        </div>
                                    </div>

                                    {{-- Field Alasan Pembatalan (Wajib bila status diubah ke Dibatalkan) --}}
                                    <div x-show="editStatus && statusVal === 'batal'" x-cloak class="bg-slate-50 border border-slate-100 rounded-lg p-4 space-y-2">
                                        <label class="block text-xs font-medium text-slate-500">Alasan Pembatalan Booking (Wajib untuk Audit) *</label>
                                        <textarea name="audit_reason" rows="2" :disabled="!editStatus || statusVal !== 'batal'" :required="editStatus && statusVal === 'batal'" minlength="5"
                                            placeholder="Jelaskan alasan pembatalan booking ini (minimal 5 karakter)..."
                                            class="w-full px-3.5 py-2.5 border border-[#D9C2F0] rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-purple-deep bg-white font-medium text-black">{{ old('audit_reason') }}</textarea>
                                    </div>

                                    {{-- Field Catatan Khusus Sesi --}}
                                    <div class="bg-slate-50 border border-slate-100 rounded-lg p-4 space-y-2">
                                        <label class="block text-xs font-medium text-slate-500">Catatan Khusus Sesi / Instruksi Ruangan:</label>
                                        <div x-show="!editStatus">
                                            <p class="text-sm font-medium text-black mt-0.5 whitespace-pre-line leading-relaxed">{{ $booking->notes ?: '-' }}</p>
                                        </div>
                                        <div x-show="editStatus" x-cloak>
                                            <textarea name="notes" rows="4" :disabled="!editStatus" placeholder="Informasi kebutuhan khusus klien, paket yang diambil, atau instruksi ruangan..."
                                                class="w-full px-3.5 py-2.5 border border-[#D9C2F0] rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-purple-deep bg-white font-medium text-black">{{ old('notes', $booking->notes) }}</textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>

                    {{-- Card Sesi Lanjutan (Follow-Up) di Step 4 --}}
                    <div x-show="activeStep === 4" x-cloak class="mt-4 bg-white rounded-xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                        <div class="px-5 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                            <h4 class="font-bold text-white text-xs sm:text-sm uppercase tracking-wider">
                                Rantai Sesi Lanjutan (Follow-Up)
                            </h4>
                            @if(auth()->user()->isAdmin() && $booking->kategori === 'konseling')
                                <button type="button" @click="followUpOpen = !followUpOpen"
                                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold transition cursor-pointer">
                                    <span>+ Buat Sesi Lanjutan</span>
                                </button>
                            @endif
                        </div>
                        <div class="p-5 space-y-3">
                            @if($booking->followUpOf)
                                <div class="bg-slate-50 border border-slate-100 rounded-lg p-3.5 flex items-center justify-between gap-3">
                                    <span class="text-xs font-medium text-slate-500">Sesi ini merupakan lanjutan dari:</span>
                                    <a href="{{ route('bookings.show', $booking->followUpOf) }}" class="text-xs font-semibold text-purple-deep hover:underline">
                                        Booking #{{ $booking->followUpOf->id }} ({{ $booking->followUpOf->tanggal_dijadwalkan ? $booking->followUpOf->tanggal_dijadwalkan->locale('id')->isoFormat('D MMMM Y') : 'Belum dijadwalkan' }})
                                    </a>
                                </div>
                            @endif

                            @if($booking->followUps->isNotEmpty())
                                <div class="space-y-2">
                                    <span class="text-xs font-medium text-slate-500 block">Daftar Sesi Lanjutan Terdaftar:</span>
                                    @foreach($booking->followUps as $fu)
                                        <a href="{{ route('bookings.show', $fu) }}" class="block bg-slate-50 hover:bg-slate-100 border border-slate-100 rounded-lg p-3 flex items-center justify-between transition">
                                            <span class="text-sm font-medium text-black">Booking #{{ $fu->id }} — {{ $fu->tanggal_dijadwalkan ? $fu->tanggal_dijadwalkan->locale('id')->isoFormat('D MMMM Y') : 'Belum Dijadwalkan' }}</span>
                                            <span class="text-xs font-medium text-purple-deep">Buka Detail →</span>
                                        </a>
                                    @endforeach
                                </div>
                            @elseif(!$booking->followUpOf)
                                <p class="text-xs font-medium text-slate-500" x-show="!followUpOpen">Belum ada sesi lanjutan untuk booking ini.</p>
                            @endif

                            @if(auth()->user()->isAdmin() && $booking->kategori === 'konseling')
                                <form x-show="followUpOpen" x-cloak method="POST" action="{{ route('bookings.follow-up', $booking) }}" class="bg-slate-50 border border-slate-100 rounded-lg p-4 space-y-3">
                                    @csrf
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-xs font-medium text-slate-500 mb-1">Tanggal Sesi Lanjutan (Opsional)</label>
                                            <input type="date" name="tanggal_dijadwalkan" class="w-full px-3.5 py-2 rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black min-h-[42px]">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-500 mb-1">Catatan Sesi Lanjutan</label>
                                            <input type="text" name="notes" placeholder="Catatan agenda tindak lanjut..." class="w-full px-3.5 py-2 rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black min-h-[42px]">
                                        </div>
                                    </div>
                                    <div class="flex items-center justify-end gap-2">
                                        <button type="button" @click="followUpOpen = false" class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs cursor-pointer">Batal</button>
                                        <button type="submit" class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs shadow-xs cursor-pointer inline-flex items-center gap-1.5">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                                            <span>Simpan Sesi Lanjutan</span>
                                        </button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    </div>

                    <form id="form-sync-gcal" method="POST" action="{{ route('bookings.sync-gcal', $booking) }}" class="hidden">@csrf</form>
                </div>

                {{-- ========================================================= --}}
                {{-- 3. MODAL FOOTER DENGAN STEPPER NAVIGATION                 --}}
                {{-- ========================================================= --}}
                <div class="px-6 sm:px-8 py-4 bg-white border-t border-[#EDE1FA] flex items-center justify-between shrink-0 rounded-b-2xl">
                    <button type="button" 
                            x-show="activeStep > 1" 
                            @click="setStep(activeStep - 1)" 
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-[#D9C2F0] text-purple-deep hover:bg-purple-50 text-sm font-semibold transition cursor-pointer">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"/></svg>
                        <span>Sebelumnya</span>
                    </button>
                    <div x-show="activeStep === 1"></div>

                    <div class="flex items-center gap-3">
                        <button type="button" 
                                x-show="activeStep < stepsCount" 
                                @click="setStep(activeStep + 1)" 
                                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-purple-deep hover:bg-purple-800 text-white text-sm font-bold transition shadow-xs cursor-pointer">
                            <span>Langkah Berikutnya</span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"/></svg>
                        </button>

                        <button type="button" 
                                x-show="activeStep === stepsCount" 
                                @click="attemptClose()" 
                                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-purple-deep hover:bg-purple-800 text-white text-sm font-bold transition shadow-xs cursor-pointer">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                            <span>Selesai & Tutup</span>
                        </button>
                    </div>
                </div>

            </div>
        </div>
    </div>

    {{-- ========================================================================= --}}
    {{-- SUB-MODAL: KONFIRMASI BUANG PERUBAHAN MODE EDIT AKTIF                       --}}
    {{-- ========================================================================= --}}
    <div x-cloak x-show="discardModalOpen" class="fixed inset-0 z-[60] flex items-center justify-center p-4">
        {{-- Backdrop (Tidak menutup modal saat luar diklik) --}}
        <div x-show="discardModalOpen" 
            x-transition:enter="ease-out duration-200" 
            x-transition:enter-start="opacity-0" 
            x-transition:enter-end="opacity-100" 
            x-transition:leave="ease-in duration-150" 
            x-transition:leave-start="opacity-100" 
            x-transition:leave-end="opacity-0" 
            class="fixed inset-0 bg-black/60 backdrop-blur-xs"></div>
        
        {{-- Dialog Container --}}
        <div x-show="discardModalOpen" 
            x-transition:enter="ease-out duration-200" 
            x-transition:enter-start="opacity-0 scale-95" 
            x-transition:enter-end="opacity-100 scale-100" 
            x-transition:leave="ease-in duration-150" 
            x-transition:leave-start="opacity-100 scale-100" 
            x-transition:leave-end="opacity-0 scale-95" 
            class="relative bg-white rounded-2xl shadow-[0_30px_70px_rgba(74,35,128,0.2)] max-w-md w-full p-7 z-10 space-y-5"
            @click.stop>
            
            <div class="w-14 h-14 rounded-xl bg-amber-500/10 border border-amber-500/20 text-amber-600 flex items-center justify-center mx-auto shadow-xs">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/>
                    <line x1="12" y1="9" x2="12" y2="13"/>
                    <line x1="12" y1="17" x2="12.01" y2="17"/>
                </svg>
            </div>
            
            <div class="text-center space-y-2">
                <h3 class="text-lg font-bold text-purple-deep">Perubahan Belum Disimpan</h3>
                <p class="text-sm text-[#6B5B85] leading-relaxed">
                    Anda telah mengubah data pada form ini. Jika keluar atau membatalkan sekarang, perubahan yang belum disimpan akan hilang.
                </p>
            </div>

            <div class="flex items-center justify-center gap-3 pt-2">
                <button type="button" @click="discardModalOpen = false" class="flex-1 px-5 py-3 rounded-lg text-sm font-semibold bg-white hover:bg-purple-50 text-purple-deep border border-[#D9C2F0] transition shadow-xs cursor-pointer">
                    Batal
                </button>
                <button type="button" @click="confirmDiscardAction()" class="flex-1 px-5 py-3 rounded-lg text-sm font-semibold bg-red-500 hover:bg-red-600 text-white transition shadow-xs cursor-pointer">
                    Ya, Tinggalkan
                </button>
            </div>
        </div>
    </div>
</div>
@endsection
