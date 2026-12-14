@php
    $formatBirthPlaceDate = function($place, $date, $fallback = null) {
        $p = trim((string)($place ?? ''));
        $d = trim((string)($date ?? ''));
        if (empty($p) && empty($d) && !empty($fallback)) {
            $fb = trim((string)$fallback);
            if (str_contains($fb, ',')) {
                $parts = explode(',', $fb, 2);
                $p = trim($parts[0]);
                $d = trim($parts[1]);
            } else {
                return $fb;
            }
        }

        $formattedDate = '';
        if (!empty($d)) {
            try {
                $carbon = \Carbon\Carbon::parse($d);
                $formattedDate = $carbon->locale('id')->isoFormat('D MMMM Y');
            } catch (\Exception $e) {
                $formattedDate = $d;
            }
        }

        if (!empty($p) && !empty($formattedDate)) {
            return "{$p}, {$formattedDate}";
        } elseif (!empty($p)) {
            return $p;
        } elseif (!empty($formattedDate)) {
            return $formattedDate;
        }
        return '-';
    };
@endphp
@extends('layouts.dashboard')

@section('title', 'Hasil Respon Formulir Klien â€” UC PSC')
@section('page-title', 'Hasil Respon Formulir Klien')
@section('page-subtitle', 'Lembar kerja spreadsheet hasil pengisian formulir pendaftaran mandiri')
@section('lock_viewport', '1')

@section('content')
<div class="space-y-6 lg:flex-1 lg:flex lg:flex-col lg:space-y-0 lg:min-h-0" x-data="{
    copiedKey: null,
    selectedForm: null,
    showDossierModal: false,
    isPrintingPdf: false,
    canEditClientDossier: false,
    editingFormCard: null,
    editFormAnswers: {},
    isSavingFormCard: false,
    startEditFormCard() {},
    cancelEditFormCard() {},
    saveFormCard() {},
    formatFormSubmissionDate(dateStr) {
        if (!dateStr) return '-';
        const d = new Date(String(dateStr).replace(' ', 'T'));
        if (isNaN(d.getTime())) return dateStr;
        const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        const day = d.getDate();
        return `${day} ${months[d.getMonth()]} ${d.getFullYear()}`;
    },
    formatFormSubmissionTime(dateStr) {
        if (!dateStr) return '';
        const d = new Date(String(dateStr).replace(' ', 'T'));
        if (isNaN(d.getTime())) return '';
        const h = String(d.getHours()).padStart(2, '0');
        const m = String(d.getMinutes()).padStart(2, '0');
        return `${h}:${m}`;
    },
    getWhatsappUrl(form) {
        const raw = form?.client_phone || form?.answers?.phone || form?.answers?.no_telepon || '';
        let digits = String(raw).replace(/\D+/g, '');
        if (!digits) return null;
        if (digits.startsWith('08')) digits = '62' + digits.slice(1);
        return 'https://wa.me/' + digits;
    },
    getBookingUrl(form) {
        if (!form || !form.booking_id) return null;
        return form.booking?.kategori === 'psikotes'
            ? `/layanan-psikotes/${form.booking_id}`
            : `/layanan/${form.booking_id}`;
    },

        formatBirthPlaceDate(place, date, fallback) {
        let p = (place || '').trim();
        let d = (date || '').trim();

        if (fallback && !p && !d) {
            let fb = (fallback || '').trim();
            if (!fb) return '-';
            if (fb.includes(',')) {
                let parts = fb.split(',');
                p = parts[0].trim();
                d = parts.slice(1).join(',').trim();
            } else {
                return fb;
            }
        }

        let formattedDate = '';
        if (d) {
            let dateObj = new Date(d.replace(' ', 'T'));
            if (!isNaN(dateObj.getTime())) {
                const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                formattedDate = `${dateObj.getDate()} ${months[dateObj.getMonth()]} ${dateObj.getFullYear()}`;
            } else {
                formattedDate = d;
            }
        }

        if (p && formattedDate) {
            return `${p}, ${formattedDate}`;
        } else if (p) {
            return p;
        } else if (formattedDate) {
            return formattedDate;
        }
        return '-';
    },
    formatDateTimeId(isoStr) {
        if (!isoStr) return '-';
        const d = new Date(isoStr);
        if (isNaN(d.getTime())) return isoStr;
        const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        const hh = String(d.getHours()).padStart(2, '0');
        const mm = String(d.getMinutes()).padStart(2, '0');
        return `${d.getDate()} ${months[d.getMonth()]} ${d.getFullYear()}, ${hh}:${mm}`;
    },
    copyToClipboard(url, key) {
        try {
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(url).catch(() => this.fallbackCopy(url));
            } else {
                this.fallbackCopy(url);
            }
        } catch (e) {
            this.fallbackCopy(url);
        }
        this.copiedKey = key;
        setTimeout(() => this.copiedKey = null, 2500);
    },
    fallbackCopy(text) {
        try {
            const el = document.createElement('textarea');
            el.value = text;
            el.setAttribute('readonly', '');
            el.style.position = 'fixed';
            el.style.top = '-9999px';
            document.body.appendChild(el);
            el.select();
            document.execCommand('copy');
            document.body.removeChild(el);
        } catch (e) {}
    },

    openDossier(form) {
        this.selectedForm = form;
        this.showDossierModal = true;
    },

    getFormTitle(form) {
        if (!form) return 'Detail Formulir';
        if (form.form_type_label) return form.form_type_label;
        const map = {
            'anak': 'Konseling Anak',
            'dewasa': 'Konseling Dewasa',
            'pra_nikah': 'Konseling Pra-Nikah',
            'pernikahan': 'Konseling Pernikahan',
            'industri': 'Layanan Industri',
            'non_industri': 'Layanan Non-Industri',
            'biography_en': 'Biography Form (English)'
        };
        return map[form.form_type] || (form.form_type ? form.form_type.charAt(0).toUpperCase() + form.form_type.slice(1).replace(/_/g, ' ') : 'Detail Formulir');
    },

    printPdf(formOrId) {
        const formId = typeof formOrId === 'object' && formOrId !== null ? formOrId.id : (formOrId || (this.selectedForm ? this.selectedForm.id : null));
        if (!formId) return;
        this.isPrintingPdf = true;

        const formObj = typeof formOrId === 'object' && formOrId !== null ? formOrId : this.selectedForm;
        const targetFilename = (formObj && formObj.pdf_filename) ? formObj.pdf_filename : null;

        const existingFrame = document.getElementById('pdf-print-iframe');
        if (existingFrame) {
            existingFrame.remove();
        }

        const frame = document.createElement('iframe');
        frame.id = 'pdf-print-iframe';
        frame.style.position = 'fixed';
        frame.style.right = '0';
        frame.style.bottom = '0';
        frame.style.width = '0';
        frame.style.height = '0';
        frame.style.border = '0';
        frame.style.visibility = 'hidden';
        document.body.appendChild(frame);

        frame.onload = () => {
            setTimeout(() => {
                const originalTitle = document.title;
                try {
                    const finalTitle = (frame.contentDocument && frame.contentDocument.title) 
                        ? frame.contentDocument.title 
                        : (targetFilename || originalTitle);

                    document.title = finalTitle;
                    if (frame.contentDocument) {
                        frame.contentDocument.title = finalTitle;
                    }

                    frame.contentWindow.focus();
                    frame.contentWindow.print();

                    const restoreTitle = () => {
                        document.title = originalTitle;
                        window.removeEventListener('afterprint', restoreTitle);
                        if (frame.contentWindow) {
                            frame.contentWindow.removeEventListener('afterprint', restoreTitle);
                        }
                    };

                    window.addEventListener('afterprint', restoreTitle);
                    if (frame.contentWindow) {
                        frame.contentWindow.addEventListener('afterprint', restoreTitle);
                    }
                    setTimeout(restoreTitle, 3500);
                } catch (err) {
                    console.error('Gagal mencetak dokumen:', err);
                    document.title = originalTitle;
                } finally {
                    this.isPrintingPdf = false;
                }
            }, 350);
        };

        frame.src = `/formulir-klien/${formId}/pdf`;
    },

    switchCategory(catKey) {
        window.location.href = '{{ route('client-forms.results') }}?category=' + catKey;
    },

    exportToCSV() {
        const table = document.getElementById('sheetsResponseTable');
        if (!table) return;
        const q = String.fromCharCode(34);
        const rows = table.querySelectorAll('tr');
        const csv = [];
        for (let i = 0; i < rows.length; i++) {
            const row = [];
            const cols = rows[i].querySelectorAll('th, td');
            for (let j = 0; j < cols.length; j++) {
                if (cols[j].classList.contains('no-export')) continue;
                let data = cols[j].innerText.replace(/(\r\n|\n|\r)/gm, ' ').replace(/(\s\s+)/gm, ' ');
                data = data.split(q).join(q + q);
                row.push(q + data.trim() + q);
            }
            csv.push(row.join(','));
        }
        const csvFile = new Blob([csv.join('\n')], { type: 'text/csv;charset=utf-8;' });
        const downloadLink = document.createElement('a');
        downloadLink.download = 'Respon_{{ $activeKey }}_' + new Date().toISOString().slice(0, 10) + '.csv';
        downloadLink.href = window.URL.createObjectURL(csvFile);
        downloadLink.style.display = 'none';
        document.body.appendChild(downloadLink);
        downloadLink.click();
        document.body.removeChild(downloadLink);
    }
}">


    {{-- ============================================================== --}}
    {{-- SPREADSHEET RESPON MASUK (GOOGLE SHEETS STYLE, VIEWPORT-LOCKED)--}}
    {{-- ============================================================== --}}
    <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden flex flex-col lg:flex-1 lg:min-h-0">

        {{-- Google Sheets Toolbar Header --}}
        <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 text-white border-b border-purple-900/30 flex flex-col lg:flex-row lg:items-center justify-between gap-4 shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-white/15 border border-white/25 text-white flex items-center justify-center font-bold shadow-xs flex-shrink-0">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/><path d="M3 15h18"/><path d="M9 3v18"/><path d="M15 3v18"/></svg>
                </div>
                
                <div>
                    <h2 class="text-base font-semibold text-white">
                        {{ $activeCategory['title'] }} (Responses)
                    </h2>
                </div>
            </div>

            {{-- Action Tools: Category Switcher, Search & Export --}}
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('client-forms.index') }}"
                   class="h-[36px] px-3.5 rounded-lg bg-white/15 hover:bg-white/25 text-white border border-white/25 font-semibold text-xs transition inline-flex items-center justify-center gap-1.5 whitespace-nowrap"
                   title="Kembali ke Daftar Formulir Klien">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="15 18 9 12 15 6"/></svg>
                    <span>Daftar Formulir</span>
                </a>

                <select @change="switchCategory($event.target.value)"
                        aria-label="Pilih Jenis Formulir"
                        class="h-[36px] px-3.5 rounded-lg border border-white/25 text-xs font-medium text-black bg-white focus:border-purple-deep focus:ring-2 focus:ring-purple-deep/20 cursor-pointer">
                    @foreach($categories as $catKey => $catMeta)
                        <option value="{{ $catKey }}" {{ $activeKey === $catKey ? 'selected' : '' }}>
                            {{ $catMeta['short_title'] }} ({{ $catMeta['responses_count'] }})
                        </option>
                    @endforeach
                </select>

                <form method="GET" action="{{ route('client-forms.results') }}" class="flex items-center gap-1.5">
                    <input type="hidden" name="category" value="{{ $activeKey }}">
                    @if(request()->filled('per_page'))
                        <input type="hidden" name="per_page" value="{{ request('per_page') }}">
                    @endif
                    <div class="relative">
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari di spreadsheet..." 
                               class="h-[36px] px-3.5 {{ request('search') ? 'pr-8' : '' }} rounded-lg border border-white/25 text-xs font-medium text-black placeholder:text-slate-400 text-ellipsis focus:border-purple-deep focus:ring-2 focus:ring-purple-deep/20 w-52 sm:w-64 bg-white">
                        @if(request('search'))
                            <a href="{{ route('client-forms.results', ['category' => $activeKey]) }}"
                               class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-red-500 transition cursor-pointer"
                               title="Hapus pencarian">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                            </a>
                        @endif
                    </div>
                </form>

                <a href="{{ route('client-forms.results.export-csv', array_filter(['category' => $activeKey, 'search' => request('search')])) }}"
                   class="h-[36px] px-4 rounded-lg bg-white hover:bg-purple-50 text-purple-deep border border-white/25 font-semibold text-xs transition inline-flex items-center justify-center gap-1.5 shadow-xs whitespace-nowrap cursor-pointer"
                   title="Unduh seluruh respon hasil filter dalam format CSV">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    <span>Download CSV</span>
                </a>
            </div>
        </div>

        {{-- Spreadsheet Grid View --}}
        @if($submissions->isEmpty())
            <div class="py-16 text-center bg-white flex-1 flex flex-col items-center justify-center">
                <div class="w-14 h-14 rounded-2xl bg-slate-100 text-slate-400 mx-auto flex items-center justify-center mb-3">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/><path d="M9 3v18"/></svg>
                </div>
                <h3 class="text-sm font-bold text-slate-700">Belum Ada Baris Respon untuk {{ $activeCategory['short_title'] }}</h3>
                <p class="text-xs text-slate-400 max-w-sm mx-auto mt-1">Saat ada calon klien yang mengisi dan mengirimkan link {{ $activeCategory['short_title'] }}, baris data akan langsung muncul di spreadsheet ini secara otomatis.</p>
            </div>
        @else
            <div class="overflow-auto custom-scrollbar flex-1 min-h-0 relative">
                <table id="sheetsResponseTable" class="min-w-full text-left border-collapse text-[11px] font-sans">
                    <thead class="sticky top-0 z-20 bg-slate-100 uppercase tracking-wider font-semibold shadow-xs select-none">
                        <tr class="bg-slate-100 text-slate-700 divide-x divide-slate-200 border-b border-slate-200">
                            <th class="py-2.5 px-3 text-center w-12 font-mono text-slate-600 no-export">#</th>
                            <th class="py-2.5 px-3 whitespace-nowrap min-w-[130px]">Tanggal</th>
                            <th class="py-2.5 px-3 whitespace-nowrap min-w-[90px]">Waktu</th>
                            <th class="py-2.5 px-3 whitespace-nowrap min-w-[90px] text-center">Informed Consent</th>
                            <th class="py-2.5 px-3 whitespace-nowrap min-w-[180px] font-semibold">Nama Lengkap</th>
                            <th class="py-2.5 px-3 whitespace-nowrap min-w-[100px]">Jenis Kelamin</th>
                            <th class="py-2.5 px-3 whitespace-nowrap min-w-[150px]">TTL</th>
                            <th class="py-2.5 px-3 whitespace-nowrap min-w-[130px]">Urutan Kelahiran</th>


                            @if($activeKey === 'anak')
                                {{-- Kolom Khusus Anak (58 Pertanyaan GForm Anak) --}}
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[140px]">Status Nikah Ortu</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[220px]">Alamat Tinggal</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[120px]">No. Telepon</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[110px]">Agama</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[100px]">Suku</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[120px]">Pendidikan</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[250px]">Alasan Konseling</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[250px]">Kondisi Saat Ini</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[200px]">Hal Ingin Ditingkatkan</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[150px]">Karakter Anak</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[150px]">Prestasi</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[150px]">Ketakutan / Fobia</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[150px]">Riwayat Trauma</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[150px]">Riwayat Kesehatan</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[160px] font-semibold">Nama Ayah</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[80px]">Usia Ayah</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[130px]">Pekerjaan Ayah</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[120px]">No HP Ayah</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[160px] font-semibold">Nama Ibu</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[80px]">Usia Ibu</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[130px]">Pekerjaan Ibu</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[120px]">No HP Ibu</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[180px]">Relasi dgn Ayah</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[180px]">Relasi dgn Ibu</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[160px]">Relasi dgn Saudara</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[160px]">Relasi dgn Teman</th>
                            @elseif($activeKey === 'dewasa')
                                {{-- Kolom Khusus Dewasa --}}
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[220px]">Alamat Sekarang</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[120px]">No. Telepon</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[110px]">Agama</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[100px]">Suku</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[120px]">Pendidikan</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[130px]">Pekerjaan</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[120px]">Hobi</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[250px]">Alasan Konseling</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[250px]">Kondisi Saat Ini</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[200px]">Pikiran Negatif</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[200px]">Hal Ingin Ditingkatkan</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[150px]">Karakter Kepribadian</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[150px]">Ketakutan / Fobia</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[100px]">Jam Tidur</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[150px]">Riwayat Trauma</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[150px]">Riwayat Kesehatan</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[180px]">Relasi dgn Ayah</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[180px]">Relasi dgn Ibu</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[160px]">Relasi dgn Saudara</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[160px]">Relasi dgn Pasangan</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[160px]">Relasi dgn Anak</th>
                            @elseif($activeKey === 'pra_nikah')
                                {{-- Kolom Khusus Pra-Nikah --}}
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[200px]">Alamat Klien</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[120px]">No. Telepon</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[110px]">Agama</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[130px]">Pekerjaan</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[180px] font-semibold">Nama Pasangan</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[150px]">TTL Pasangan</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[120px]">HP Pasangan</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[130px]">Pekerjaan Pasangan</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[140px] font-semibold">Rencana Pernikahan</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[110px]">Lama Kenal</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[110px]">Lama Pacaran</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[250px]">Alasan Konseling</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[250px]">Harapan Pernikahan</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[200px]">Hal Ingin Ditingkatkan</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[200px]">Keluhan Hubungan</th>
                            @elseif($activeKey === 'pernikahan')
                                {{-- Kolom Khusus Pernikahan --}}
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[200px]">Alamat Klien</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[120px]">No. Telepon</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[110px]">Agama</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[130px]">Pekerjaan</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[180px] font-semibold">Nama Pasangan</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[150px]">TTL Pasangan</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[120px]">HP Pasangan</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[130px]">Pekerjaan Pasangan</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[150px]">Tgl/Tempat Nikah</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[110px]">Lama Menikah</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[90px] text-center">Jml Anak</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[250px]">Alasan Konseling</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[250px]">Keluhan Utama Hubungan</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[200px]">Kemungkinan Perbaikan</th>
                            @elseif($activeKey === 'biography_en')
                                {{-- Kolom Khusus Biography Form (English) --}}
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[220px]">Current Address</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[120px]">Phone</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[160px]">Email</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[110px]">Religion</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[120px]">Ethnicity</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[120px]">Education</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[150px]">Father's Name</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[150px]">Mother's Name</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[180px]">Siblings Info</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[200px]">School / University</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[200px]">Strengths</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[200px]">Weaknesses</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[160px]">Dream Job</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[250px]">Self Description</th>
                            @elseif($activeKey === 'non_industri')
                                {{-- Kolom Khusus Non-Industri --}}
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[200px]">Alamat</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[110px]">Asal Kota</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[120px]">No. Telepon</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[110px]">Agama</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[110px]">Pendidikan</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[150px]">Nama Ayah</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[150px]">Nama Ibu</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[180px]">Data Saudara</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[180px]">Riwayat Sekolah</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[200px]">Organisasi & Prestasi</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[200px]">Kelebihan & Kelemahan</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[150px]">Cita-Cita</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[250px]">Deskripsi Diri</th>
                            @elseif($activeKey === 'industri')
                                {{-- Kolom Khusus Industri --}}
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[200px]">Alamat</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[110px]">Asal Kota</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[120px]">No. Telepon</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[110px]">Status Nikah</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[140px]">Pendidikan & IPK</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[180px] font-semibold">Posisi Dituju</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[180px]">Pekerjaan Saat Ini</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[130px] font-semibold text-center">Skor PSS (Stres)</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[220px]">Pengalaman Kerja</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[140px]">Ekspektasi Gaji</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[200px]">Kelebihan & Kelemahan</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[250px]">Deskripsi Diri</th>
                            @else
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[220px]">Alamat</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[120px]">No. Telepon</th>
                                <th class="py-2.5 px-3 whitespace-nowrap min-w-[250px]">Keterangan</th>
                            @endif

                            <th class="py-2.5 px-3 whitespace-nowrap min-w-[100px]">Pernah Konseling</th>
                            <th class="py-2.5 px-3 whitespace-nowrap min-w-[160px]">Kontak Darurat</th>
                            <th class="py-2.5 px-3 whitespace-nowrap min-w-[130px]">Sumber Info</th>
                            <th class="py-2.5 px-3 whitespace-nowrap min-w-[140px] font-semibold">Preferensi Sesi</th>
                            <th class="p-0 whitespace-nowrap min-w-[90px] text-center no-export sticky right-0 bg-white z-20"><div class="py-2.5 px-3 bg-purple-deep/95 text-white">Aksi</div></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 text-slate-800">
                        @foreach($submissions as $index => $sub)
                        @php
                            $ans = $sub->answers ?? [];
                        @endphp
                        <tr class="divide-x divide-slate-200 hover:bg-slate-50 transition font-mono text-[11px] group">
                            {{-- Row Number --}}
                            <td class="py-2 px-2.5 text-center font-medium text-black select-none no-export">
                                {{ ($submissions->currentPage() - 1) * $submissions->perPage() + $loop->iteration }}
                            </td>

                            {{-- Tanggal & Waktu --}}
                            <td class="py-2 px-3 whitespace-nowrap text-black font-medium">
                                {{ $sub->created_at->format('d/m/Y') }}
                            </td>
                            <td class="py-2 px-3 whitespace-nowrap text-black font-medium">
                                {{ $sub->created_at->format('H:i') }}
                            </td>

                            {{-- Consent --}}
                            <td class="py-2 px-3 whitespace-nowrap text-center text-black font-medium">
                                {{ $sub->consent_agreed ? 'Setuju' : 'Tidak' }}
                            </td>

                            {{-- Nama Klien --}}
                            <td class="py-2 px-3 whitespace-nowrap font-sans font-medium text-black">
                                {{ $sub->client_name }}
                            </td>

                            {{-- Gender --}}
                            <td class="py-2 px-3 whitespace-nowrap font-sans">
                                {{ $ans['jenis_kelamin'] ?? $ans['gender'] ?? '-' }}
                            </td>

                            {{-- TTL --}}
                            <td class="py-2 px-3 whitespace-nowrap font-sans">
                                {{ $formatBirthPlaceDate($ans['tempat_lahir'] ?? null, $ans['tanggal_lahir'] ?? null, $ans['birth_place_date'] ?? ($ans['tempat_tanggal_lahir'] ?? null)) }}
                            </td>

                            {{-- Urutan Kelahiran --}}
                            <td class="py-2 px-3 whitespace-nowrap font-sans">
                                {{ $ans['urutan_kelahiran'] ?? $ans['birth_order'] ?? '-' }}
                            </td>

                            @if($activeKey === 'anak')
                                <td class="py-2 px-3 whitespace-nowrap font-sans">{{ $ans['status_pernikahan_ortu'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[220px]" title="{{ $ans['alamat'] ?? '-' }}">{{ $ans['alamat'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap">{{ $sub->client_phone }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans">{{ $ans['agama'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans">{{ $ans['suku_bangsa'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans">{{ $ans['pendidikan_terakhir'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[250px]" title="{{ $ans['alasan_konseling'] ?? '-' }}">{{ $ans['alasan_konseling'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[250px]" title="{{ $ans['kondisi_anak_saat_ini'] ?? '-' }}">{{ $ans['kondisi_anak_saat_ini'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[200px]" title="{{ $ans['hal_ingin_ditingkatkan'] ?? '-' }}">{{ $ans['hal_ingin_ditingkatkan'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[150px]">{{ $ans['karakter_anak'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[150px]">{{ $ans['prestasi_anak'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[150px]">{{ $ans['ketakutan_phobia'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[150px]">{{ $ans['riwayat_trauma'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[150px]">{{ $ans['riwayat_kesehatan'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans font-medium text-black">{{ $ans['nama_ayah'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap text-center">{{ $ans['usia_ayah'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans">{{ $ans['pekerjaan_ayah'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap">{{ $ans['phone_ayah'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans font-medium text-black">{{ $ans['nama_ibu'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap text-center">{{ $ans['usia_ibu'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans">{{ $ans['pekerjaan_ibu'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap">{{ $ans['phone_ibu'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[180px]">{{ $ans['relasi_ayah'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[180px]">{{ $ans['relasi_ibu'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[160px]">{{ $ans['relasi_saudara'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[160px]">{{ $ans['relasi_teman'] ?? '-' }}</td>
                            @elseif($activeKey === 'dewasa')
                                <td class="py-2 px-3 font-sans truncate max-w-[220px]" title="{{ $ans['alamat'] ?? '-' }}">{{ $ans['alamat'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap">{{ $sub->client_phone }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans">{{ $ans['agama'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans">{{ $ans['suku_bangsa'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans">{{ $ans['pendidikan_terakhir'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans">{{ $ans['pekerjaan'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans">{{ $ans['hobi'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[250px]" title="{{ $ans['alasan_konseling'] ?? '-' }}">{{ $ans['alasan_konseling'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[250px]">{{ $ans['kondisi_saat_ini'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[200px]">{{ $ans['pikiran_negatif'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[200px]">{{ $ans['hal_ingin_ditingkatkan'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[150px]">{{ $ans['karakter_kepribadian'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[150px]">{{ $ans['ketakutan_phobia'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap text-center">{{ $ans['jam_tidur'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[150px]">{{ $ans['riwayat_trauma'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[150px]">{{ $ans['riwayat_kesehatan'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[180px]">{{ $ans['relasi_ayah'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[180px]">{{ $ans['relasi_ibu'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[160px]">{{ $ans['relasi_saudara'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[160px]">{{ $ans['relasi_pasangan'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[160px]">{{ $ans['relasi_anak'] ?? '-' }}</td>
                            @elseif($activeKey === 'pra_nikah')
                                <td class="py-2 px-3 font-sans truncate max-w-[200px]">{{ $ans['alamat'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap">{{ $sub->client_phone }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans">{{ $ans['agama'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans">{{ $ans['pekerjaan'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans font-medium text-black">{{ $ans['nama_pasangan'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans">{{ $formatBirthPlaceDate($ans['tempat_lahir_pasangan'] ?? null, $ans['tanggal_lahir_pasangan'] ?? null, null) }}</td>
                                <td class="py-2 px-3 whitespace-nowrap">{{ $ans['phone_pasangan'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans">{{ $ans['pekerjaan_pasangan'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans font-medium text-black">{{ $ans['tanggal_rencana_pernikahan'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans text-center">{{ $ans['lama_berkenalan'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans text-center">{{ $ans['lama_berpacaran'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[250px]" title="{{ $ans['alasan_konseling'] ?? '-' }}">{{ $ans['alasan_konseling'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[250px]" title="{{ $ans['harapan_pernikahan'] ?? '-' }}">{{ $ans['harapan_pernikahan'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[200px]">{{ $ans['hal_ingin_ditingkatkan'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[200px]">{{ $ans['keluhan_hubungan'] ?? '-' }}</td>
                            @elseif($activeKey === 'pernikahan')
                                <td class="py-2 px-3 font-sans truncate max-w-[200px]">{{ $ans['alamat'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap">{{ $sub->client_phone }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans">{{ $ans['agama'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans">{{ $ans['pekerjaan'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans font-medium text-black">{{ $ans['nama_pasangan'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans">{{ $formatBirthPlaceDate($ans['tempat_lahir_pasangan'] ?? null, $ans['tanggal_lahir_pasangan'] ?? null, null) }}</td>
                                <td class="py-2 px-3 whitespace-nowrap">{{ $ans['phone_pasangan'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans">{{ $ans['pekerjaan_pasangan'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans">{{ $ans['tempat_tanggal_pernikahan'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans text-center">{{ $ans['lama_pernikahan'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans text-center">{{ $ans['jumlah_anak'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[250px]" title="{{ $ans['alasan_konseling'] ?? '-' }}">{{ $ans['alasan_konseling'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[250px]" title="{{ $ans['keluhan_utama'] ?? '-' }}">{{ $ans['keluhan_utama'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[200px]">{{ $ans['kemungkinan_perbaikan'] ?? '-' }}</td>
                            @elseif($activeKey === 'biography_en')
                                <td class="py-2 px-3 font-sans truncate max-w-[220px]">{{ $ans['current_address'] ?? $ans['alamat'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap">{{ $sub->client_phone }}</td>
                                <td class="py-2 px-3 whitespace-nowrap">{{ $ans['email'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans">{{ $ans['religion'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans">{{ $ans['ethnicity'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans">{{ $ans['last_education'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans">{{ $ans['father_name'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans">{{ $ans['mother_name'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[180px]">{{ $ans['siblings_info'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[200px]">{{ $ans['school_history'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[200px]">{{ $ans['strengths'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[200px]">{{ $ans['weaknesses'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans">{{ $ans['dream_job'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[250px]">{{ $ans['self_description'] ?? '-' }}</td>
                            @elseif($activeKey === 'non_industri')
                                <td class="py-2 px-3 font-sans truncate max-w-[200px]">{{ $ans['alamat_sekarang'] ?? $ans['alamat'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans">{{ $ans['asal_kota'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap">{{ $sub->client_phone }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans">{{ $ans['agama'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans">{{ $ans['pendidikan_terakhir'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans">{{ $ans['nama_ayah'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans">{{ $ans['nama_ibu'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[180px]">{{ $ans['data_saudara'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[180px]">{{ $ans['riwayat_sekolah'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[200px]">{{ ($ans['riwayat_organisasi'] ?? '-') . ' | ' . ($ans['prestasi'] ?? '-') }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[200px]">{{ ($ans['kelebihan_diri'] ?? '-') . ' | ' . ($ans['kelemahan_diri'] ?? '-') }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans">{{ $ans['cita_cita'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[250px]">{{ $ans['deskripsi_diri_bebas'] ?? '-' }}</td>
                            @elseif($activeKey === 'industri')
                                @php
                                    $pssTotal = 0;
                                    for ($p = 1; $p <= 10; $p++) {
                                        $pssTotal += (int)($ans['pss_' . $p] ?? 0);
                                    }
                                @endphp
                                <td class="py-2 px-3 font-sans truncate max-w-[200px]">{{ $ans['alamat_sekarang'] ?? $ans['alamat'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans">{{ $ans['asal_kota'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap">{{ $sub->client_phone }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans">{{ $ans['status_perkawinan'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans">{{ ($ans['pendidikan_terakhir'] ?? '-') . ' (IPK: ' . ($ans['ipk_terakhir'] ?? '-') . ')' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans font-medium text-black">{{ $ans['posisi_dituju'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[180px]">{{ $ans['pekerjaan_saat_ini'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap text-center font-medium text-black">
                                    {{ $pssTotal }}
                                </td>
                                <td class="py-2 px-3 font-sans truncate max-w-[220px]">{{ ($ans['pengalaman_kerja_1'] ?? '-') }}</td>
                                <td class="py-2 px-3 whitespace-nowrap font-sans">{{ $ans['ekspektasi_gaji'] ?? '-' }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[200px]">{{ ($ans['kelebihan_diri'] ?? '-') . ' | ' . ($ans['kelemahan_diri'] ?? '-') }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[250px]">{{ $ans['deskripsi_diri_bebas'] ?? '-' }}</td>
                            @else
                                <td class="py-2 px-3 font-sans truncate max-w-[220px]">{{ $ans['alamat'] ?? '-' }}</td>
                                <td class="py-2 px-3 whitespace-nowrap">{{ $sub->client_phone }}</td>
                                <td class="py-2 px-3 font-sans truncate max-w-[250px]">{{ $ans['alasan_konseling'] ?? $ans['keterangan'] ?? '-' }}</td>
                            @endif

                            {{-- Common Columns --}}
                            <td class="py-2 px-3 whitespace-nowrap font-sans text-center">{{ $ans['pernah_konseling'] ?? '-' }}</td>
                            <td class="py-2 px-3 font-sans truncate max-w-[160px]" title="{{ $ans['kontak_darurat'] ?? '-' }}">{{ $ans['kontak_darurat'] ?? '-' }}</td>
                            <td class="py-2 px-3 whitespace-nowrap font-sans">{{ $ans['sumber_info'] ?? '-' }}</td>
                            <td class="py-2 px-3 whitespace-nowrap font-sans font-medium text-black">{{ !empty($ans['preferensi_konseling']) ? $ans['preferensi_konseling'] : '-' }}</td>

                            {{-- Action Sticky Column --}}
                            <td class="py-2 px-2.5 whitespace-nowrap text-center no-export sticky right-0 bg-white group-hover:bg-slate-50 shadow-xs">
                                <button type="button" 
                                        @click="openDossier({{ json_encode($sub) }})"
                                        class="px-2.5 py-1 rounded-lg bg-white border border-[#D9C2F0] text-purple-deep hover:bg-purple-deep hover:text-white transition font-semibold text-[10px] shadow-2xs cursor-pointer"
                                        title="Buka Lembar Dossier Lengkap">
                                    Detail
                                </button>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-ui.table-pagination :paginator="$submissions" label="respon formulir" />
        @endif
    </div>

    {{-- ============================================================== --}}
    {{-- DOSSIER MODAL DETAIL JAWABAN FORMULIR                         --}}
    {{-- ============================================================== --}}
    <template x-teleport="body">
        <div x-show="showDossierModal" x-cloak class="fixed inset-0 z-[100] overflow-y-auto" role="dialog" aria-modal="true">
            {{-- Backdrop (Strict Rule: tidak menutup saat klik luar) --}}
            <div x-show="showDossierModal"
                 x-transition:enter="ease-out duration-250"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="fixed inset-0 bg-[#160B29]/70 backdrop-blur-md transition-opacity"></div>

            {{-- Dialog Wrapper --}}
            <div class="min-h-full flex items-center justify-center p-3 sm:p-5 lg:p-6 text-left">
                <div x-show="showDossierModal"
                     x-transition:enter="ease-out duration-300"
                     x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="ease-in duration-200"
                     x-transition:leave-start="opacity-100 scale-100"
                     x-transition:leave-end="opacity-0 scale-95"
                     class="relative bg-white rounded-2xl w-full max-w-4xl max-h-[calc(92vh/0.765)] flex flex-col shadow-[0_30px_70px_rgba(74,35,128,0.2)] overflow-hidden">

                    {{-- Modal Header (Seragam 1 Baris: Nama Formulir + No. Tiket di Kiri, Profil Klien + Download PDF + Tutup di Kanan) --}}
                    <div class="px-6 py-4.5 bg-purple-deep/95 text-white flex items-center justify-between gap-3 shrink-0">
                        <div class="min-w-0 flex-1">
                            <h3 class="text-lg sm:text-xl font-bold text-white tracking-tight truncate" x-text="getFormTitle(selectedForm)"></h3>
                            <p class="text-xs text-purple-100/90 font-medium mt-0.5 truncate"
                               x-text="selectedForm && selectedForm.ticket_number ? ('No. Tiket: ' + selectedForm.ticket_number) : ''"></p>
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0">
                            <template x-if="getBookingUrl(selectedForm)">
                                <a :href="getBookingUrl(selectedForm)"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="h-[34px] inline-flex items-center gap-1.5 px-2.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold transition cursor-pointer shadow-xs backdrop-blur-xs select-none whitespace-nowrap"
                                   title="Buka Halaman Detail Booking">
                                    <svg class="w-3.5 h-3.5 text-white shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                    <span>Lihat Booking</span>
                                </a>
                            </template>

                            <template x-if="selectedForm && selectedForm.client_id">
                                <a :href="`/daftar-klien/${selectedForm.client_id}`"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="h-[34px] inline-flex items-center gap-1.5 px-2.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold transition cursor-pointer shadow-xs backdrop-blur-xs select-none whitespace-nowrap"
                                   title="Buka Halaman Detail Klien">
                                    <svg class="w-3.5 h-3.5 text-white shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                    <span>Profil Klien</span>
                                </a>
                            </template>

                            <template x-if="getWhatsappUrl(selectedForm)">
                                <a :href="getWhatsappUrl(selectedForm)"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="h-[34px] inline-flex items-center gap-1.5 px-2.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold transition cursor-pointer shadow-xs backdrop-blur-xs select-none whitespace-nowrap"
                                   title="Hubungi Klien melalui WhatsApp">
                                    <svg class="w-3.5 h-3.5 text-white shrink-0" viewBox="0 0 16 16" fill="currentColor"><path d="M13.601 2.326A7.85 7.85 0 0 0 7.994 0C3.627 0 .068 3.558.064 7.926c0 1.399.366 2.76 1.057 3.965L0 16l4.204-1.102a7.9 7.9 0 0 0 3.79.965h.004c4.368 0 7.926-3.558 7.93-7.93A7.9 7.9 0 0 0 13.6 2.326zM7.994 14.521a6.6 6.6 0 0 1-3.356-.92l-.24-.144-2.494.654.666-2.433-.156-.251a6.56 6.56 0 0 1-1.007-3.505c0-3.626 2.957-6.584 6.591-6.584a6.56 6.56 0 0 1 4.66 1.931 6.56 6.56 0 0 1 1.928 4.66c-.004 3.639-2.961 6.592-6.592 6.592m3.615-4.934c-.197-.099-1.17-.578-1.353-.646-.182-.065-.315-.099-.445.099-.133.197-.513.646-.627.775-.114.133-.232.148-.43.05-.197-.1-.836-.308-1.592-.985-.59-.525-.985-1.175-1.103-1.372-.114-.198-.011-.304.088-.403.087-.088.197-.232.296-.346.1-.114.133-.198.198-.33.065-.134.034-.248-.015-.347-.05-.099-.445-1.076-.612-1.47-.16-.389-.323-.335-.445-.34-.114-.007-.247-.007-.38-.007a.73.73 0 0 0-.529.247c-.182.198-.691.677-.691 1.654s.71 1.916.81 2.049c.098.133 1.394 2.132 3.383 2.992.47.205.84.326 1.129.418.475.152.904.129 1.246.08.38-.058 1.171-.48 1.338-.943.164-.464.164-.86.114-.943-.049-.084-.182-.133-.38-.232"/></svg>
                                    <span>Hubungi Klien</span>
                                </a>
                            </template>

                            <button type="button"
                                    @click="printPdf(selectedForm)"
                                    :disabled="isPrintingPdf || !selectedForm"
                                    class="h-[34px] inline-flex items-center gap-1.5 px-2.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold transition cursor-pointer shadow-xs backdrop-blur-xs select-none disabled:opacity-60 disabled:cursor-not-allowed whitespace-nowrap"
                                    title="Download / Cetak Laporan PDF">
                                <template x-if="!isPrintingPdf">
                                    <svg class="w-3.5 h-3.5 text-white shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                        <polyline points="7 10 12 15 17 10"/>
                                        <line x1="12" y1="15" x2="12" y2="3"/>
                                    </svg>
                                </template>
                                <template x-if="isPrintingPdf">
                                    <svg class="w-3.5 h-3.5 text-white animate-spin shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                </template>
                                <span x-text="isPrintingPdf ? 'Menyiapkan...' : 'Download PDF'"></span>
                            </button>

                            <button type="button"
                                    @click="showDossierModal = false"
                                    class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition cursor-pointer shrink-0 text-lg font-bold"
                                    title="Tutup">
                                &times;
                            </button>
                        </div>
                    </div>

                    {{-- Modal Body (1-to-1 Identik di Seluruh Halaman untuk ke-7 Jenis Formulir) --}}
                    <div class="p-6 sm:p-8 overflow-y-auto custom-scrollbar space-y-6 text-black bg-white flex-1">
                        @include('client-forms.partials.dossier-modal-body')
                    </div>
                </div>
            </div>
        </div>
    </template>

</div>
@endsection
