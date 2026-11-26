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

@section('title', 'Hasil Respon Formulir Klien — UC PSC')
@section('page-title', 'Hasil Respon Formulir Klien')
@section('page-subtitle', 'Lembar kerja spreadsheet hasil pengisian formulir pendaftaran mandiri')

@section('content')
<div class="space-y-6" x-data="{
    copiedKey: null,
    selectedForm: null,
    showDossierModal: false,
    isPrintingPdf: false,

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
    {{-- SPREADSHEET RESPON MASUK (GOOGLE SHEETS STYLE)                 --}}
    {{-- ============================================================== --}}
    <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">

        {{-- Google Sheets Toolbar Header --}}
        <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 text-white border-b border-purple-900/30 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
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
                    <div class="relative">
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari di spreadsheet..." 
                               class="h-[36px] px-3.5 {{ request('search') ? 'pr-8' : '' }} rounded-lg border border-white/25 text-xs font-medium text-black placeholder:text-slate-400 focus:border-purple-deep focus:ring-2 focus:ring-purple-deep/20 w-44 sm:w-52 bg-white">
                        @if(request('search'))
                            <a href="{{ route('client-forms.results', ['category' => $activeKey]) }}"
                               class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-red-500 transition cursor-pointer"
                               title="Hapus pencarian">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                            </a>
                        @endif
                    </div>
                </form>

                <button type="button" @click="exportToCSV()" 
                        class="h-[36px] px-4 rounded-lg bg-white hover:bg-purple-50 text-purple-deep border border-white/25 font-semibold text-xs transition inline-flex items-center justify-center gap-1.5 shadow-xs whitespace-nowrap cursor-pointer"
                        title="Unduh seluruh respon dalam format CSV">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    <span>Download CSV</span>
                </button>
            </div>
        </div>

        {{-- Spreadsheet Grid View --}}
        @if($submissions->isEmpty())
            <div class="py-16 text-center bg-white">
                <div class="w-14 h-14 rounded-2xl bg-slate-100 text-slate-400 mx-auto flex items-center justify-center mb-3">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/><path d="M9 3v18"/></svg>
                </div>
                <h3 class="text-sm font-bold text-slate-700">Belum Ada Baris Respon untuk {{ $activeCategory['short_title'] }}</h3>
                <p class="text-xs text-slate-400 max-w-sm mx-auto mt-1">Saat ada calon klien yang mengisi dan mengirimkan link {{ $activeCategory['short_title'] }}, baris data akan langsung muncul di spreadsheet ini secara otomatis.</p>
            </div>
        @else
            <div class="overflow-x-auto max-h-[580px] border-b border-slate-200 relative">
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
                                {{ $index + 1 }}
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
        @endif
    </div>

    {{-- ============================================================== --}}
    {{-- DOSSIER MODAL DETAIL JAWABAN FORMULIR                         --}}
    {{-- ============================================================== --}}
    <div x-show="showDossierModal" x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto bg-black/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl w-full max-w-4xl max-h-[calc(92vh/0.765)] flex flex-col shadow-[0_30px_70px_rgba(74,35,128,0.2)] overflow-hidden animate-scale-up">
            
            {{-- Modal Header --}}
            <div class="p-6 bg-purple-deep text-white flex items-center justify-between">
                <div>
                    <span class="text-xs font-medium text-purple-200 uppercase tracking-wider" x-text="selectedForm && selectedForm.ticket_number ? 'Nomor Berkas: ' + selectedForm.ticket_number : 'Berkas Formulir Klien'"></span>
                    <h3 class="text-xl sm:text-2xl font-bold text-white tracking-tight mt-0.5" x-text="getFormTitle(selectedForm)"></h3>
                </div>
                <div class="flex items-center gap-2.5 sm:gap-3 shrink-0">
                    <button type="button" 
                            @click="printPdf(selectedForm)"
                            :disabled="isPrintingPdf || !selectedForm"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold transition cursor-pointer shadow-xs backdrop-blur-xs select-none disabled:opacity-60 disabled:cursor-not-allowed"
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
                    <button type="button" @click="showDossierModal = false" class="w-8 h-8 rounded-full bg-white/20 hover:bg-white/30 text-white flex items-center justify-center transition cursor-pointer" title="Tutup">
                        &times;
                    </button>
                </div>
            </div>

            {{-- Modal Body (1-to-1 Per Jenis Formulir) --}}
            <div class="p-6 overflow-y-auto custom-scrollbar space-y-6 text-sm text-black">
                <template x-if="selectedForm && selectedForm.answers">
                    <div class="space-y-6">

                        {{-- Lembar Persetujuan / Pernyataan Kejujuran --}}
                        <div class="bg-slate-50 rounded-xl p-4 border border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <span class="text-xs font-medium text-slate-500 block" x-text="selectedForm.form_type === 'biography_en' ? 'Declaration of Authenticity' : (['industri', 'non_industri'].includes(selectedForm.form_type) ? 'Lembar Pernyataan Kejujuran' : 'Lembar Persetujuan (Informed Consent)')"></span>
                                <span class="text-sm font-medium text-black block mt-0.5 whitespace-pre-wrap break-words" x-text="selectedForm.answers.consent_agree || (selectedForm.consent_agreed ? 'Setuju' : '-')"></span>
                            </div>
                            <div class="sm:text-right">
                                <span class="text-xs font-medium text-slate-500 block">Waktu Pengisian Form</span>
                                <span class="text-black text-base font-medium block mt-0.5" x-text="formatDateTimeId(selectedForm.created_at)"></span>
                            </div>
                        </div>

                        {{-- ============================================================ --}}
                        {{-- 1. KONSELING DEWASA (1-to-1) --}}
                        {{-- ============================================================ --}}
                        <template x-if="selectedForm.form_type === 'dewasa'">
                            <div class="space-y-6">
                                {{-- Data Diri Klien --}}
                                <div class="bg-white rounded-2xl p-5 border border-[#EDE1FA] space-y-4">
                                    <h4 class="font-bold text-black text-xs uppercase tracking-wider pb-2.5 border-b border-[#EDE1FA]">Data Diri Klien</h4>
                                    <div class="grid grid-cols-1 gap-4">
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Nama Lengkap &amp; Gelar</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.nama_lengkap || selectedForm.client_name || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Jenis Kelamin</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.jenis_kelamin || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Tempat &amp; Tanggal Lahir</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="formatBirthPlaceDate(selectedForm.answers.tempat_lahir, selectedForm.answers.tanggal_lahir, selectedForm.answers.tempat_tanggal_lahir)"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Urutan Kelahiran</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.urutan_kelahiran || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">No. Telepon</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.client_phone || selectedForm.answers.phone || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Email</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black break-all whitespace-pre-wrap" x-text="selectedForm.answers.email || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Agama</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.agama || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Suku Bangsa</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.suku_bangsa || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Pendidikan Terakhir</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.pendidikan_terakhir || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Pekerjaan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.pekerjaan || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Hobi</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.hobi || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Alamat</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.alamat || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Alasan Membutuhkan Konseling</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.alasan_konseling || '-'"></div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Data Kondisi Psikologis --}}
                                <div class="bg-white rounded-2xl p-5 border border-[#EDE1FA] space-y-4">
                                    <h4 class="font-bold text-black text-xs uppercase tracking-wider pb-2.5 border-b border-[#EDE1FA]">Data Kondisi Psikologis</h4>
                                    <div class="grid grid-cols-1 gap-4">
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Gambaran Kondisi Saat Ini</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.kondisi_saat_ini || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Pikiran-Pikiran Negatif yang Sering Muncul</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.pikiran_negatif || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Hal yang Ingin Ditingkatkan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.hal_ingin_ditingkatkan || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Karakter Kepribadian</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.karakter_kepribadian || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Rata-Rata Jam Tidur</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.jam_tidur || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Ketakutan / Phobia</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.ketakutan_phobia || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Riwayat Trauma</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.riwayat_trauma || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Riwayat Kesehatan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.riwayat_kesehatan || '-'"></div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Gambaran Relasi --}}
                                <div class="bg-white rounded-2xl p-5 border border-[#EDE1FA] space-y-4">
                                    <h4 class="font-bold text-black text-xs uppercase tracking-wider pb-2.5 border-b border-[#EDE1FA]">Gambaran Relasi</h4>
                                    <div class="grid grid-cols-1 gap-4">
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Relasi dengan Ayah</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.relasi_ayah || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Relasi dengan Ibu</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.relasi_ibu || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Relasi dengan Saudara</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.relasi_saudara || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Relasi dengan Pasangan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.relasi_pasangan || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Relasi dengan Anak</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.relasi_anak || '-'"></div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Lain-Lain --}}
                                <div class="bg-white rounded-2xl p-5 border border-[#EDE1FA] space-y-4">
                                    <h4 class="font-bold text-black text-xs uppercase tracking-wider pb-2.5 border-b border-[#EDE1FA]">Lain-Lain</h4>
                                    <div class="grid grid-cols-1 gap-4">
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Pernah Konseling Sebelumnya?</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.pernah_konseling || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Nama Konselor Sebelumnya</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.nama_konselor || selectedForm.answers.nama_konselor_lama || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Kontak Darurat</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.kontak_darurat || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Sumber Info UCPSC</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.sumber_info || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Preferensi Proses Konseling</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.preferensi_konseling || '-'"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>

                        {{-- ============================================================ --}}
                        {{-- 2. KONSELING ANAK (1-to-1) --}}
                        {{-- ============================================================ --}}
                        <template x-if="selectedForm.form_type === 'anak'">
                            <div class="space-y-6">
                                {{-- Data Diri Anak --}}
                                <div class="bg-white rounded-2xl p-5 border border-[#EDE1FA] space-y-4">
                                    <h4 class="font-bold text-black text-xs uppercase tracking-wider pb-2.5 border-b border-[#EDE1FA]">Data Diri Anak</h4>
                                    <div class="grid grid-cols-1 gap-4">
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Nama Lengkap Anak</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.nama_lengkap || selectedForm.client_name || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Jenis Kelamin</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.jenis_kelamin || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Tempat &amp; Tanggal Lahir</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="formatBirthPlaceDate(selectedForm.answers.tempat_lahir, selectedForm.answers.tanggal_lahir, selectedForm.answers.tempat_tanggal_lahir)"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Urutan Kelahiran</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.urutan_kelahiran || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">No. Telepon</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.client_phone || selectedForm.answers.phone || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Email</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black break-all whitespace-pre-wrap" x-text="selectedForm.answers.email || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Agama</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.agama || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Suku Bangsa</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.suku_bangsa || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Pendidikan Terakhir</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.pendidikan_terakhir || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Status Pernikahan Orang Tua</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.status_pernikahan_ortu || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Alamat</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.alamat || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Alasan Membutuhkan Konseling</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.alasan_konseling || '-'"></div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Data Kondisi Psikologis Anak --}}
                                <div class="bg-white rounded-2xl p-5 border border-[#EDE1FA] space-y-4">
                                    <h4 class="font-bold text-black text-xs uppercase tracking-wider pb-2.5 border-b border-[#EDE1FA]">Data Kondisi Psikologis Anak</h4>
                                    <div class="grid grid-cols-1 gap-4">
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Gambaran Kondisi Anak Saat Ini</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.kondisi_anak_saat_ini || selectedForm.answers.kondisi_saat_ini || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Hal yang Ingin Ditingkatkan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.hal_ingin_ditingkatkan || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Karakter Anak</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.karakter_anak || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Prestasi Anak</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.prestasi_anak || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Ketakutan / Phobia</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.ketakutan_phobia || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Riwayat Trauma</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.riwayat_trauma || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Riwayat Kesehatan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.riwayat_kesehatan || '-'"></div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Gambaran Relasi Anak --}}
                                <div class="bg-white rounded-2xl p-5 border border-[#EDE1FA] space-y-4">
                                    <h4 class="font-bold text-black text-xs uppercase tracking-wider pb-2.5 border-b border-[#EDE1FA]">Gambaran Relasi Anak</h4>
                                    <div class="grid grid-cols-1 gap-4">
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Relasi dengan Ayah</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.relasi_ayah || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Relasi dengan Ibu</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.relasi_ibu || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Relasi dengan Saudara</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.relasi_saudara || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Relasi dengan Teman</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.relasi_teman || '-'"></div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Data Orang Tua (Ayah & Ibu — 24 Field Lengkap) --}}
                                <div class="bg-white rounded-2xl p-5 border border-[#EDE1FA] space-y-5">
                                    <h4 class="font-bold text-black text-xs uppercase tracking-wider pb-2.5 border-b border-[#EDE1FA]">Data Orang Tua (Ayah &amp; Ibu)</h4>
                                    <div class="grid grid-cols-1 gap-5">
                                        {{-- Ayah --}}
                                        <div class="rounded-xl p-4 bg-slate-50 border border-slate-100 space-y-3">
                                            <h5 class="text-xs font-bold text-black uppercase tracking-wider">Data Ayah</h5>
                                            <div class="grid grid-cols-1 gap-3">
                                                <div>
                                                    <span class="text-xs font-medium text-slate-500 mb-1 block">Nama Ayah</span>
                                                    <div class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.nama_ayah || '-'"></div>
                                                </div>
                                                <div>
                                                    <span class="text-xs font-medium text-slate-500 mb-1 block">Jenis Kelamin Ayah</span>
                                                    <div class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.jenis_kelamin_ayah || '-'"></div>
                                                </div>
                                                <div>
                                                    <span class="text-xs font-medium text-slate-500 mb-1 block">Usia Ayah</span>
                                                    <div class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.usia_ayah || '-'"></div>
                                                </div>
                                                <div>
                                                    <span class="text-xs font-medium text-slate-500 mb-1 block">Pendidikan Ayah</span>
                                                    <div class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.pendidikan_ayah || '-'"></div>
                                                </div>
                                                <div>
                                                    <span class="text-xs font-medium text-slate-500 mb-1 block">Pekerjaan Ayah</span>
                                                    <div class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.pekerjaan_ayah || '-'"></div>
                                                </div>
                                                <div>
                                                    <span class="text-xs font-medium text-slate-500 mb-1 block">Agama Ayah</span>
                                                    <div class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.agama_ayah || '-'"></div>
                                                </div>
                                                <div>
                                                    <span class="text-xs font-medium text-slate-500 mb-1 block">Urutan Kelahiran Ayah</span>
                                                    <div class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.urutan_kelahiran_ayah || '-'"></div>
                                                </div>
                                                <div>
                                                    <span class="text-xs font-medium text-slate-500 mb-1 block">No. Telepon Ayah</span>
                                                    <div class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.phone_ayah || '-'"></div>
                                                </div>
                                                <div>
                                                    <span class="text-xs font-medium text-slate-500 mb-1 block">Status Nikah Ayah</span>
                                                    <div class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.status_nikah_ayah || '-'"></div>
                                                </div>
                                                <div>
                                                    <span class="text-xs font-medium text-slate-500 mb-1 block">Pernikahan Ayah Ke-</span>
                                                    <div class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.pernikahan_ayah_ke || '-'"></div>
                                                </div>
                                                <div>
                                                    <span class="text-xs font-medium text-slate-500 mb-1 block">Jumlah Anak Ayah</span>
                                                    <div class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.jumlah_anak_ayah || '-'"></div>
                                                </div>
                                                <div>
                                                    <span class="text-xs font-medium text-slate-500 mb-1 block">Alamat Ayah</span>
                                                    <div class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.alamat_ayah || '-'"></div>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Ibu --}}
                                        <div class="rounded-xl p-4 bg-slate-50 border border-slate-100 space-y-3">
                                            <h5 class="text-xs font-bold text-black uppercase tracking-wider">Data Ibu</h5>
                                            <div class="grid grid-cols-1 gap-3">
                                                <div>
                                                    <span class="text-xs font-medium text-slate-500 mb-1 block">Nama Ibu</span>
                                                    <div class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.nama_ibu || '-'"></div>
                                                </div>
                                                <div>
                                                    <span class="text-xs font-medium text-slate-500 mb-1 block">Jenis Kelamin Ibu</span>
                                                    <div class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.jenis_kelamin_ibu || '-'"></div>
                                                </div>
                                                <div>
                                                    <span class="text-xs font-medium text-slate-500 mb-1 block">Usia Ibu</span>
                                                    <div class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.usia_ibu || '-'"></div>
                                                </div>
                                                <div>
                                                    <span class="text-xs font-medium text-slate-500 mb-1 block">Pendidikan Ibu</span>
                                                    <div class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.pendidikan_ibu || '-'"></div>
                                                </div>
                                                <div>
                                                    <span class="text-xs font-medium text-slate-500 mb-1 block">Pekerjaan Ibu</span>
                                                    <div class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.pekerjaan_ibu || '-'"></div>
                                                </div>
                                                <div>
                                                    <span class="text-xs font-medium text-slate-500 mb-1 block">Agama Ibu</span>
                                                    <div class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.agama_ibu || '-'"></div>
                                                </div>
                                                <div>
                                                    <span class="text-xs font-medium text-slate-500 mb-1 block">Urutan Kelahiran Ibu</span>
                                                    <div class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.urutan_kelahiran_ibu || '-'"></div>
                                                </div>
                                                <div>
                                                    <span class="text-xs font-medium text-slate-500 mb-1 block">No. Telepon Ibu</span>
                                                    <div class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.phone_ibu || '-'"></div>
                                                </div>
                                                <div>
                                                    <span class="text-xs font-medium text-slate-500 mb-1 block">Status Nikah Ibu</span>
                                                    <div class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.status_nikah_ibu || '-'"></div>
                                                </div>
                                                <div>
                                                    <span class="text-xs font-medium text-slate-500 mb-1 block">Pernikahan Ibu Ke-</span>
                                                    <div class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.pernikahan_ibu_ke || '-'"></div>
                                                </div>
                                                <div>
                                                    <span class="text-xs font-medium text-slate-500 mb-1 block">Jumlah Anak Ibu</span>
                                                    <div class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.jumlah_anak_ibu || '-'"></div>
                                                </div>
                                                <div>
                                                    <span class="text-xs font-medium text-slate-500 mb-1 block">Alamat Ibu</span>
                                                    <div class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.alamat_ibu || '-'"></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <template x-if="selectedForm.answers.keterangan_orang_tua">
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Keterangan Tambahan Orang Tua (Arsip Lama)</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.keterangan_orang_tua"></div>
                                        </div>
                                    </template>
                                </div>

                                {{-- Lain-Lain --}}
                                <div class="bg-white rounded-2xl p-5 border border-[#EDE1FA] space-y-4">
                                    <h4 class="font-bold text-black text-xs uppercase tracking-wider pb-2.5 border-b border-[#EDE1FA]">Lain-Lain</h4>
                                    <div class="grid grid-cols-1 gap-4">
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Pernah Konseling Sebelumnya?</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.pernah_konseling || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Nama Konselor Sebelumnya</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.nama_konselor_lama || selectedForm.answers.nama_konselor || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Kontak Darurat</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.kontak_darurat || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Sumber Info UCPSC</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.sumber_info || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Preferensi Proses Konseling</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.preferensi_konseling || '-'"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>

                        {{-- ============================================================ --}}
                        {{-- 3. KONSELING PRA-NIKAH (1-to-1) --}}
                        {{-- ============================================================ --}}
                        <template x-if="selectedForm.form_type === 'pra_nikah'">
                            <div class="space-y-6">
                                {{-- Data Diri Anda --}}
                                <div class="bg-white rounded-2xl p-5 border border-[#EDE1FA] space-y-4">
                                    <h4 class="font-bold text-black text-xs uppercase tracking-wider pb-2.5 border-b border-[#EDE1FA]">Data Diri Anda</h4>
                                    <div class="grid grid-cols-1 gap-4">
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Nama Lengkap &amp; Gelar</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.nama_lengkap || selectedForm.client_name || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Jenis Kelamin</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.jenis_kelamin || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Tempat &amp; Tanggal Lahir</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="formatBirthPlaceDate(selectedForm.answers.tempat_lahir, selectedForm.answers.tanggal_lahir, selectedForm.answers.tempat_tanggal_lahir)"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Urutan Kelahiran</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.urutan_kelahiran || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">No. Telepon</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.client_phone || selectedForm.answers.phone || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Email</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black break-all whitespace-pre-wrap" x-text="selectedForm.answers.email || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Agama</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.agama || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Suku Bangsa</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.suku_bangsa || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Pendidikan Terakhir</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.pendidikan_terakhir || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Pekerjaan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.pekerjaan || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Rencana Pernikahan Ke-</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.pernikahan_ke || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Jumlah Anak Saat Ini</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.jumlah_anak || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Alamat</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.alamat || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Alasan Membutuhkan Konseling</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.alasan_konseling || '-'"></div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Data Diri Calon Pasangan --}}
                                <div class="bg-white rounded-2xl p-5 border border-[#EDE1FA] space-y-4">
                                    <h4 class="font-bold text-black text-xs uppercase tracking-wider pb-2.5 border-b border-[#EDE1FA]">Data Diri Calon Pasangan</h4>
                                    <div class="grid grid-cols-1 gap-4">
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Nama Calon Pasangan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.nama_pasangan || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Jenis Kelamin Pasangan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.jenis_kelamin_pasangan || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">TTL Pasangan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="formatBirthPlaceDate(selectedForm.answers.tempat_lahir_pasangan, selectedForm.answers.tanggal_lahir_pasangan, null)"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Urutan Kelahiran Pasangan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.urutan_kelahiran_pasangan || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">No. Telepon Pasangan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.phone_pasangan || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Email Pasangan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black break-all whitespace-pre-wrap" x-text="selectedForm.answers.email_pasangan || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Agama Pasangan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.agama_pasangan || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Suku Bangsa Pasangan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.suku_bangsa_pasangan || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Pendidikan Terakhir Pasangan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.pendidikan_terakhir_pasangan || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Pekerjaan Pasangan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.pekerjaan_pasangan || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Pernikahan Pasangan Ke-</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.pernikahan_pasangan_ke || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Jumlah Anak Pasangan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.jumlah_anak_pasangan || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Alamat Pasangan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.alamat_pasangan || '-'"></div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Data Rencana Pernikahan & Kondisi Hubungan --}}
                                <div class="bg-white rounded-2xl p-5 border border-[#EDE1FA] space-y-4">
                                    <h4 class="font-bold text-black text-xs uppercase tracking-wider pb-2.5 border-b border-[#EDE1FA]">Data Rencana Pernikahan &amp; Kondisi Hubungan</h4>
                                    <div class="grid grid-cols-1 gap-4">
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Tanggal Rencana Pernikahan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.tanggal_rencana_pernikahan || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Lama Berkenalan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.lama_berkenalan || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Lama Berpacaran</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.lama_berpacaran || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Harapan terhadap Pernikahan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.harapan_pernikahan || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Hal yang Ingin Ditingkatkan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.hal_ingin_ditingkatkan || '-'"></div>
                                        </div>
                                        <div class="grid grid-cols-1 gap-4">
                                            <div>
                                                <span class="text-xs font-medium text-slate-500 mb-1 block">Kelebihan Peran bagi Pasangan</span>
                                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.kelebihan_peran || '-'"></div>
                                            </div>
                                            <div>
                                                <span class="text-xs font-medium text-slate-500 mb-1 block">Kekurangan Peran bagi Pasangan</span>
                                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.kekurangan_peran || '-'"></div>
                                            </div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Keluhan dalam Hubungan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.keluhan_hubungan || '-'"></div>
                                        </div>
                                        <div class="grid grid-cols-1 gap-4">
                                            <div>
                                                <span class="text-xs font-medium text-slate-500 mb-1 block">Riwayat Trauma</span>
                                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.riwayat_trauma || '-'"></div>
                                            </div>
                                            <div>
                                                <span class="text-xs font-medium text-slate-500 mb-1 block">Riwayat Kesehatan</span>
                                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.riwayat_kesehatan || '-'"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Lain-Lain --}}
                                <div class="bg-white rounded-2xl p-5 border border-[#EDE1FA] space-y-4">
                                    <h4 class="font-bold text-black text-xs uppercase tracking-wider pb-2.5 border-b border-[#EDE1FA]">Lain-Lain</h4>
                                    <div class="grid grid-cols-1 gap-4">
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Pernah Konseling Sebelumnya?</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.pernah_konseling || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Nama Konselor Sebelumnya</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.nama_konselor || selectedForm.answers.nama_konselor_lama || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Kontak Darurat</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.kontak_darurat || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Sumber Info UCPSC</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.sumber_info || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Preferensi Proses Konseling</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.preferensi_konseling || '-'"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>

                        {{-- ============================================================ --}}
                        {{-- 4. KONSELING PERNIKAHAN (1-to-1) --}}
                        {{-- ============================================================ --}}
                        <template x-if="selectedForm.form_type === 'pernikahan'">
                            <div class="space-y-6">
                                {{-- Data Diri Anda --}}
                                <div class="bg-white rounded-2xl p-5 border border-[#EDE1FA] space-y-4">
                                    <h4 class="font-bold text-black text-xs uppercase tracking-wider pb-2.5 border-b border-[#EDE1FA]">Data Diri Anda</h4>
                                    <div class="grid grid-cols-1 gap-4">
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Nama Lengkap &amp; Gelar</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.nama_lengkap || selectedForm.client_name || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Jenis Kelamin</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.jenis_kelamin || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Tempat &amp; Tanggal Lahir</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="formatBirthPlaceDate(selectedForm.answers.tempat_lahir, selectedForm.answers.tanggal_lahir, selectedForm.answers.tempat_tanggal_lahir)"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Urutan Kelahiran</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.urutan_kelahiran || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">No. Telepon</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.client_phone || selectedForm.answers.phone || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Email</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black break-all whitespace-pre-wrap" x-text="selectedForm.answers.email || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Agama</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.agama || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Suku Bangsa</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.suku_bangsa || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Pendidikan Terakhir</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.pendidikan_terakhir || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Pekerjaan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.pekerjaan || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Pernikahan Ini Ke-</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.pernikahan_ke || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Jumlah Anak</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.jumlah_anak || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Alamat</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.alamat || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Alasan Membutuhkan Konseling</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.alasan_konseling || '-'"></div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Data Diri Pasangan --}}
                                <div class="bg-white rounded-2xl p-5 border border-[#EDE1FA] space-y-4">
                                    <h4 class="font-bold text-black text-xs uppercase tracking-wider pb-2.5 border-b border-[#EDE1FA]">Data Diri Pasangan</h4>
                                    <div class="grid grid-cols-1 gap-4">
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Nama Lengkap Pasangan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.nama_pasangan || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Jenis Kelamin Pasangan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.jenis_kelamin_pasangan || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">TTL Pasangan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="formatBirthPlaceDate(selectedForm.answers.tempat_lahir_pasangan, selectedForm.answers.tanggal_lahir_pasangan, null)"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Urutan Kelahiran Pasangan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.urutan_kelahiran_pasangan || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">No. Telepon Pasangan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.phone_pasangan || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Email Pasangan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black break-all whitespace-pre-wrap" x-text="selectedForm.answers.email_pasangan || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Agama Pasangan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.agama_pasangan || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Suku Bangsa Pasangan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.suku_bangsa_pasangan || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Pendidikan Terakhir Pasangan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.pendidikan_terakhir_pasangan || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Pekerjaan Pasangan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.pekerjaan_pasangan || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Pernikahan Pasangan Ke-</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.pernikahan_pasangan_ke || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Jumlah Anak Pasangan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.jumlah_anak_pasangan || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Alamat Pasangan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.alamat_pasangan || '-'"></div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Data Pernikahan & Kondisi Pernikahan --}}
                                <div class="bg-white rounded-2xl p-5 border border-[#EDE1FA] space-y-4">
                                    <h4 class="font-bold text-black text-xs uppercase tracking-wider pb-2.5 border-b border-[#EDE1FA]">Data Pernikahan &amp; Kondisi Pernikahan</h4>
                                    <div class="grid grid-cols-1 gap-4">
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Tempat &amp; Tanggal Pernikahan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.tempat_tanggal_pernikahan || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Lama Pernikahan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.lama_pernikahan || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Lama Berkenalan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.lama_berkenalan || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Lama Berpacaran</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.lama_berpacaran || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Keluhan Utama / Masalah Pernikahan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.keluhan_utama || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Kemungkinan Perbaikan Pernikahan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.kemungkinan_perbaikan || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Hal yang Ingin Ditingkatkan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.hal_ingin_ditingkatkan || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Kelebihan Peran bagi Pasangan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.kelebihan_peran || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Kekurangan Peran bagi Pasangan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.kekurangan_peran || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Riwayat Trauma</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.riwayat_trauma || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Riwayat Kesehatan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.riwayat_kesehatan || '-'"></div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Data Anak (1-3) --}}
                                <div class="bg-white rounded-2xl p-5 border border-[#EDE1FA] space-y-4">
                                    <h4 class="font-bold text-black text-xs uppercase tracking-wider pb-2.5 border-b border-[#EDE1FA]">Data Anak</h4>
                                    <div class="space-y-3">
                                        <template x-for="c in [1, 2, 3]" :key="'pernikahan_anak_' + c">
                                            <div class="rounded-xl p-4 bg-slate-50 border border-slate-100 space-y-3">
                                                <h5 class="text-xs font-bold text-black uppercase" x-text="'Anak ' + c"></h5>
                                                <div class="grid grid-cols-1 gap-3">
                                                    <div>
                                                        <span class="text-xs font-medium text-slate-500 mb-1 block">Jenis Kelamin</span>
                                                        <div class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['anak_' + c + '_jenis_kelamin'] || '-'"></div>
                                                    </div>
                                                    <div>
                                                        <span class="text-xs font-medium text-slate-500 mb-1 block">Usia</span>
                                                        <div class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['anak_' + c + '_usia'] || '-'"></div>
                                                    </div>
                                                    <div>
                                                        <span class="text-xs font-medium text-slate-500 mb-1 block">Alamat</span>
                                                        <div class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['anak_' + c + '_alamat'] || '-'"></div>
                                                    </div>
                                                    <div>
                                                        <span class="text-xs font-medium text-slate-500 mb-1 block">Pendidikan / Pekerjaan</span>
                                                        <div class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['anak_' + c + '_pendidikan'] || '-'"></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                {{-- Lain-Lain --}}
                                <div class="bg-white rounded-2xl p-5 border border-[#EDE1FA] space-y-4">
                                    <h4 class="font-bold text-black text-xs uppercase tracking-wider pb-2.5 border-b border-[#EDE1FA]">Lain-Lain</h4>
                                    <div class="grid grid-cols-1 gap-4">
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Pernah Konseling Sebelumnya?</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.pernah_konseling || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Nama Konselor Sebelumnya</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.nama_konselor || selectedForm.answers.nama_konselor_lama || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Kontak Darurat</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.kontak_darurat || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Sumber Info UCPSC</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.sumber_info || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Preferensi Proses Konseling</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.preferensi_konseling || '-'"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>

                        {{-- ============================================================ --}}
                        {{-- 5. FORMULIR RIWAYAT HIDUP - INDUSTRI (1-to-1) --}}
                        {{-- ============================================================ --}}
                        <template x-if="selectedForm.form_type === 'industri'">
                            <div class="space-y-6">
                                {{-- Data Diri & Posisi --}}
                                <div class="bg-white rounded-2xl p-5 border border-[#EDE1FA] space-y-4">
                                    <h4 class="font-bold text-black text-xs uppercase tracking-wider pb-2.5 border-b border-[#EDE1FA]">Data Diri &amp; Posisi Pekerjaan</h4>
                                    <div class="grid grid-cols-1 gap-4">
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Nama Lengkap &amp; Gelar</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.nama_lengkap || selectedForm.client_name || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Posisi yang Dituju</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.posisi_dituju || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Jenis Kelamin</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.jenis_kelamin || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Tempat &amp; Tanggal Lahir</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="formatBirthPlaceDate(selectedForm.answers.tempat_lahir, selectedForm.answers.tanggal_lahir, selectedForm.answers.tempat_tanggal_lahir)"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Urutan Kelahiran</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.urutan_kelahiran || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Status Perkawinan</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.status_perkawinan || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">No. Telepon</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.client_phone || selectedForm.answers.phone || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Email</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black break-all whitespace-pre-wrap" x-text="selectedForm.answers.email || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Agama</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.agama || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Suku Bangsa</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.suku_bangsa || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Pendidikan Terakhir</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.pendidikan_terakhir || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Pekerjaan Saat Ini</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.pekerjaan_saat_ini || selectedForm.answers.pekerjaan || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Asal Kota</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.asal_kota || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Alamat Sekarang</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.alamat_sekarang || selectedForm.answers.alamat || '-'"></div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Kuisioner Singkat (PSS 1-10, angka skor murni) --}}
                                <div class="bg-white rounded-2xl p-5 border border-[#EDE1FA] space-y-4">
                                    <h4 class="font-bold text-black text-xs uppercase tracking-wider pb-2.5 border-b border-[#EDE1FA]">Kuisioner Singkat</h4>
                                    <div class="grid grid-cols-5 sm:grid-cols-10 gap-2 text-center">
                                        <template x-for="n in [1,2,3,4,5,6,7,8,9,10]" :key="'ind_pss_' + n">
                                            <div>
                                                <span class="text-xs font-medium text-slate-500 mb-1 block" x-text="'Butir ' + n"></span>
                                                <div class="px-2 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center justify-center text-sm font-medium text-black" x-text="selectedForm.answers['pss_' + n] !== undefined && selectedForm.answers['pss_' + n] !== '' ? selectedForm.answers['pss_' + n] : '-'"></div>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                {{-- Susunan Anggota Keluarga --}}
                                <div class="bg-white rounded-2xl p-5 border border-[#EDE1FA] space-y-4">
                                    <h4 class="font-bold text-black text-xs uppercase tracking-wider pb-2.5 border-b border-[#EDE1FA]">Susunan Anggota Keluarga</h4>
                                    <div class="grid grid-cols-1 gap-4">
                                        <div class="rounded-xl p-4 bg-slate-50 border border-slate-100 space-y-2.5">
                                            <h5 class="text-xs font-bold text-black uppercase">Ayah</h5>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Nama</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.ayah_nama || '-'"></div></div>
                                            <div class="grid grid-cols-1 gap-2">
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Gender</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.ayah_jenis_kelamin || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Usia</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.ayah_usia || '-'"></div></div>
                                            </div>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Pendidikan</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.ayah_pendidikan || '-'"></div></div>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Pekerjaan</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.ayah_pekerjaan || '-'"></div></div>
                                        </div>
                                        <div class="rounded-xl p-4 bg-slate-50 border border-slate-100 space-y-2.5">
                                            <h5 class="text-xs font-bold text-black uppercase">Ibu</h5>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Nama</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.ibu_nama || '-'"></div></div>
                                            <div class="grid grid-cols-1 gap-2">
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Gender</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.ibu_jenis_kelamin || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Usia</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.ibu_usia || '-'"></div></div>
                                            </div>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Pendidikan</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.ibu_pendidikan || '-'"></div></div>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Pekerjaan</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.ibu_pekerjaan || '-'"></div></div>
                                        </div>
                                        <div class="rounded-xl p-4 bg-slate-50 border border-slate-100 space-y-2.5">
                                            <h5 class="text-xs font-bold text-black uppercase">Pasangan</h5>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Nama</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.pasangan_nama || '-'"></div></div>
                                            <div class="grid grid-cols-1 gap-2">
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Gender</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.pasangan_jenis_kelamin || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Usia</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.pasangan_usia || '-'"></div></div>
                                            </div>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Pendidikan</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.pasangan_pendidikan || '-'"></div></div>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Pekerjaan</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.pasangan_pekerjaan || '-'"></div></div>
                                        </div>
                                    </div>

                                    {{-- Saudara Kandung 1-5 --}}
                                    <div class="space-y-2.5 pt-2 border-t border-slate-100">
                                        <span class="text-xs font-medium text-slate-500 block">Saudara Kandung</span>
                                        <template x-for="i in [1,2,3,4,5]" :key="'ind_sdr_' + i">
                                            <div class="rounded-xl p-3.5 bg-slate-50 border border-slate-100 grid grid-cols-1 gap-2.5">
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block" x-text="'Nama Saudara ' + i"></span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['saudara_' + i + '_nama'] || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Jenis Kelamin</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['saudara_' + i + '_jenis_kelamin'] || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Usia</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['saudara_' + i + '_usia'] || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Pendidikan</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['saudara_' + i + '_pendidikan'] || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Pekerjaan</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['saudara_' + i + '_pekerjaan'] || '-'"></div></div>
                                            </div>
                                        </template>
                                    </div>

                                    {{-- Anak 1-5 --}}
                                    <div class="space-y-2.5 pt-2 border-t border-slate-100">
                                        <span class="text-xs font-medium text-slate-500 block">Data Anak</span>
                                        <template x-for="i in [1,2,3,4,5]" :key="'ind_ank_' + i">
                                            <div class="rounded-xl p-3.5 bg-slate-50 border border-slate-100 grid grid-cols-1 gap-2.5">
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block" x-text="'Nama Anak ' + i"></span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['anak_' + i + '_nama'] || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Jenis Kelamin</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['anak_' + i + '_jenis_kelamin'] || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Usia</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['anak_' + i + '_usia'] || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Pendidikan</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['anak_' + i + '_pendidikan'] || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Pekerjaan</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['anak_' + i + '_pekerjaan'] || '-'"></div></div>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                {{-- Pendidikan Formal & Non-Formal --}}
                                <div class="bg-white rounded-2xl p-5 border border-[#EDE1FA] space-y-4">
                                    <h4 class="font-bold text-black text-xs uppercase tracking-wider pb-2.5 border-b border-[#EDE1FA]">Riwayat Pendidikan Formal &amp; Non-Formal</h4>
                                    <div>
                                        <span class="text-xs font-medium text-slate-500 mb-1 block">IPK Terakhir</span>
                                        <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.ipk_terakhir || '-'"></div>
                                    </div>
                                    <template x-for="i in [1,2,3,4,5]" :key="'ind_sch_' + i">
                                        <div class="rounded-xl p-3.5 bg-slate-50 border border-slate-100 grid grid-cols-1 gap-2.5">
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block" x-text="'Sekolah ' + i"></span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['nama_sekolah_' + i] || '-'"></div></div>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Kota</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['kota_sekolah_' + i] || '-'"></div></div>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Tahun Masuk</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['tahun_masuk_sekolah_' + i] || '-'"></div></div>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Tahun Keluar</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['tahun_keluar_sekolah_' + i] || '-'"></div></div>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Keterangan / Jurusan</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['keterangan_sekolah_' + i] || '-'"></div></div>
                                        </div>
                                    </template>
                                    <div class="pt-2 border-t border-slate-100 space-y-2.5">
                                        <span class="text-xs font-medium text-slate-500 block">Pendidikan Non-Formal / Kursus</span>
                                        <template x-for="i in [1,2,3]" :key="'ind_krs_' + i">
                                            <div class="rounded-xl p-3.5 bg-slate-50 border border-slate-100 grid grid-cols-1 gap-2.5">
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block" x-text="'Jenis Kursus ' + i"></span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['jenis_kursus_' + i] || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Tempat / Penyelenggara</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['tempat_kursus_' + i] || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Lama Kursus</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['lama_kursus_' + i] || '-'"></div></div>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                {{-- Riwayat Pekerjaan --}}
                                <div class="bg-white rounded-2xl p-5 border border-[#EDE1FA] space-y-4">
                                    <h4 class="font-bold text-black text-xs uppercase tracking-wider pb-2.5 border-b border-[#EDE1FA]">Riwayat Pekerjaan &amp; Ekspektasi</h4>
                                    <div>
                                        <span class="text-xs font-medium text-slate-500 mb-1 block">Ekspektasi Gaji &amp; Tunjangan</span>
                                        <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.ekspektasi_gaji_tunjangan || selectedForm.answers.ekspektasi_gaji || '-'"></div>
                                    </div>
                                    <template x-for="i in [1,2,3,4,5]" :key="'ind_job_' + i">
                                        <div class="rounded-xl p-4 bg-slate-50 border border-slate-100 space-y-2.5">
                                            <h5 class="text-xs font-bold text-black uppercase" x-text="'Pengalaman Kerja ' + i"></h5>
                                            <div class="grid grid-cols-1 gap-2.5">
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Nama Instansi</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['instansi_' + i + '_nama'] || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Tahun Masuk</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['instansi_' + i + '_tahun_masuk'] || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Tahun Keluar</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['instansi_' + i + '_tahun_keluar'] || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Jabatan</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['instansi_' + i + '_jabatan'] || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Gaji</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['instansi_' + i + '_gaji'] || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Alasan Berhenti</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['instansi_' + i + '_alasan_berhenti'] || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Tugas &amp; Tanggung Jawab</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers['instansi_' + i + '_tugas'] || '-'"></div></div>
                                            </div>
                                        </div>
                                    </template>
                                </div>

                                {{-- Organisasi, Prestasi & Deskripsi Diri --}}
                                <div class="bg-white rounded-2xl p-5 border border-[#EDE1FA] space-y-4">
                                    <h4 class="font-bold text-black text-xs uppercase tracking-wider pb-2.5 border-b border-[#EDE1FA]">Organisasi, Prestasi &amp; Deskripsi Diri</h4>
                                    <template x-for="i in [1,2,3]" :key="'ind_org_' + i">
                                        <div class="rounded-xl p-3.5 bg-slate-50 border border-slate-100 grid grid-cols-1 gap-2.5">
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block" x-text="'Organisasi ' + i"></span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['organisasi_' + i + '_nama'] || '-'"></div></div>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Jabatan</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['organisasi_' + i + '_jabatan'] || '-'"></div></div>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Lama Mengikuti</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['organisasi_' + i + '_lama'] || '-'"></div></div>
                                        </div>
                                    </template>
                                    <div class="grid grid-cols-1 gap-4 pt-2 border-t border-slate-100">
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Prestasi</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.prestasi || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Riwayat Trauma</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.riwayat_trauma || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Riwayat Penyakit / Opname</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.riwayat_penyakit_opname || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Pernah Konsultasi Psikolog</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.konsultasi_psikolog || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Hobi</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.hobi || '-'"></div>
                                        </div>
                                        <div class="grid grid-cols-1 gap-3">
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Kelebihan 1</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.kelebihan_1 || '-'"></div></div>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Kelebihan 2</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.kelebihan_2 || '-'"></div></div>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Kelebihan 3</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.kelebihan_3 || '-'"></div></div>
                                        </div>
                                        <div class="grid grid-cols-1 gap-3">
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Kelemahan 1</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.kelemahan_1 || '-'"></div></div>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Kelemahan 2</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.kelemahan_2 || '-'"></div></div>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Kelemahan 3</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.kelemahan_3 || '-'"></div></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Deskripsi Diri Bebas</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.deskripsi_diri_bebas || '-'"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>

                        {{-- ============================================================ --}}
                        {{-- 6. FORMULIR RIWAYAT HIDUP - NON-INDUSTRI (1-to-1) --}}
                        {{-- ============================================================ --}}
                        <template x-if="selectedForm.form_type === 'non_industri'">
                            <div class="space-y-6">
                                {{-- Data Diri --}}
                                <div class="bg-white rounded-2xl p-5 border border-[#EDE1FA] space-y-4">
                                    <h4 class="font-bold text-black text-xs uppercase tracking-wider pb-2.5 border-b border-[#EDE1FA]">Data Diri</h4>
                                    <div class="grid grid-cols-1 gap-4">
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Nama Lengkap &amp; Gelar</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.nama_lengkap || selectedForm.client_name || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Jenis Kelamin</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.jenis_kelamin || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Tempat &amp; Tanggal Lahir</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="formatBirthPlaceDate(selectedForm.answers.tempat_lahir, selectedForm.answers.tanggal_lahir, selectedForm.answers.tempat_tanggal_lahir)"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Urutan Kelahiran</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.urutan_kelahiran || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Asal Kota</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.asal_kota || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">No. Telepon</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.client_phone || selectedForm.answers.phone || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Email</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black break-all whitespace-pre-wrap" x-text="selectedForm.answers.email || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Agama</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.agama || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Suku Bangsa</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.suku_bangsa || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Pendidikan Terakhir</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.pendidikan_terakhir || '-'"></div>
                                        </div>
                                        <div>
                                            <span class="text-xs font-medium text-slate-500 mb-1 block">Alamat Sekarang</span>
                                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.alamat_sekarang || selectedForm.answers.alamat || '-'"></div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Susunan Anggota Keluarga --}}
                                <div class="bg-white rounded-2xl p-5 border border-[#EDE1FA] space-y-4">
                                    <h4 class="font-bold text-black text-xs uppercase tracking-wider pb-2.5 border-b border-[#EDE1FA]">Susunan Anggota Keluarga</h4>
                                    <div class="grid grid-cols-1 gap-4">
                                        <div class="rounded-xl p-4 bg-slate-50 border border-slate-100 space-y-2.5">
                                            <h5 class="text-xs font-bold text-black uppercase">Ayah</h5>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Nama</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.ayah_nama || '-'"></div></div>
                                            <div class="grid grid-cols-1 gap-2">
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Gender</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.ayah_jenis_kelamin || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Usia</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.ayah_usia || '-'"></div></div>
                                            </div>
                                            <div class="grid grid-cols-1 gap-2">
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Pendidikan</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.ayah_pendidikan || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Pekerjaan</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.ayah_pekerjaan || '-'"></div></div>
                                            </div>
                                        </div>
                                        <div class="rounded-xl p-4 bg-slate-50 border border-slate-100 space-y-2.5">
                                            <h5 class="text-xs font-bold text-black uppercase">Ibu</h5>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Nama</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.ibu_nama || '-'"></div></div>
                                            <div class="grid grid-cols-1 gap-2">
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Gender</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.ibu_jenis_kelamin || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Usia</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.ibu_usia || '-'"></div></div>
                                            </div>
                                            <div class="grid grid-cols-1 gap-2">
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Pendidikan</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.ibu_pendidikan || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Pekerjaan</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.ibu_pekerjaan || '-'"></div></div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="space-y-2.5 pt-2 border-t border-slate-100">
                                        <span class="text-xs font-medium text-slate-500 block">Saudara Kandung</span>
                                        <template x-for="i in [1,2,3,4,5]" :key="'ni_sdr_' + i">
                                            <div class="rounded-xl p-3.5 bg-slate-50 border border-slate-100 grid grid-cols-1 gap-2.5">
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block" x-text="'Nama Saudara ' + i"></span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['saudara_' + i + '_nama'] || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Jenis Kelamin</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['saudara_' + i + '_jenis_kelamin'] || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Usia</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['saudara_' + i + '_usia'] || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Pendidikan</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['saudara_' + i + '_pendidikan'] || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Pekerjaan</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['saudara_' + i + '_pekerjaan'] || '-'"></div></div>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                {{-- Pendidikan Formal, Non-Formal & Organisasi --}}
                                <div class="bg-white rounded-2xl p-5 border border-[#EDE1FA] space-y-4">
                                    <h4 class="font-bold text-black text-xs uppercase tracking-wider pb-2.5 border-b border-[#EDE1FA]">Pendidikan Formal, Non-Formal &amp; Organisasi</h4>
                                    <template x-for="i in [1,2,3,4,5]" :key="'ni_sch_' + i">
                                        <div class="rounded-xl p-3.5 bg-slate-50 border border-slate-100 grid grid-cols-1 gap-2.5">
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block" x-text="'Sekolah ' + i"></span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['nama_sekolah_' + i] || '-'"></div></div>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Kota</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['kota_sekolah_' + i] || '-'"></div></div>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Tahun Masuk</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['tahun_masuk_sekolah_' + i] || '-'"></div></div>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Tahun Keluar</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['tahun_keluar_sekolah_' + i] || '-'"></div></div>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Keterangan / Jurusan</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['keterangan_sekolah_' + i] || '-'"></div></div>
                                        </div>
                                    </template>
                                    <div>
                                        <span class="text-xs font-medium text-slate-500 mb-1 block">Pernah Tidak Naik Kelas &amp; Alasannya</span>
                                        <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.tidak_naik_kelas_alasan || '-'"></div>
                                    </div>
                                    <div class="pt-2 border-t border-slate-100 space-y-2.5">
                                        <span class="text-xs font-medium text-slate-500 block">Pendidikan Non-Formal / Kursus</span>
                                        <template x-for="i in [1,2,3]" :key="'ni_krs_' + i">
                                            <div class="rounded-xl p-3.5 bg-slate-50 border border-slate-100 grid grid-cols-1 gap-2.5">
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block" x-text="'Jenis Kursus ' + i"></span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['jenis_kursus_' + i] || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Tempat / Penyelenggara</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['tempat_kursus_' + i] || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Lama Kursus</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['lama_kursus_' + i] || '-'"></div></div>
                                            </div>
                                        </template>
                                    </div>
                                    <div class="pt-2 border-t border-slate-100 space-y-2.5">
                                        <span class="text-xs font-medium text-slate-500 block">Pengalaman Organisasi</span>
                                        <template x-for="i in [1,2,3]" :key="'ni_org_' + i">
                                            <div class="rounded-xl p-3.5 bg-slate-50 border border-slate-100 grid grid-cols-1 gap-2.5">
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block" x-text="'Organisasi ' + i"></span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['organisasi_' + i + '_nama'] || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Jabatan</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['organisasi_' + i + '_jabatan'] || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Lama Mengikuti</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['organisasi_' + i + '_lama'] || '-'"></div></div>
                                            </div>
                                        </template>
                                    </div>
                                    <div>
                                        <span class="text-xs font-medium text-slate-500 mb-1 block">Prestasi</span>
                                        <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.prestasi || '-'"></div>
                                    </div>
                                </div>

                                {{-- Deskripsi Diri, Akademik & Minat (24 Field) --}}
                                <div class="bg-white rounded-2xl p-5 border border-[#EDE1FA] space-y-4">
                                    <h4 class="font-bold text-black text-xs uppercase tracking-wider pb-2.5 border-b border-[#EDE1FA]">Deskripsi Diri, Akademik &amp; Minat</h4>
                                    <div class="grid grid-cols-1 gap-4">
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Riwayat Trauma</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.riwayat_trauma || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Riwayat Penyakit / Opname</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.riwayat_penyakit_opname || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Pernah Konsultasi Psikolog</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.konsultasi_psikolog || '-'"></div></div>
                                        <div class="grid grid-cols-1 gap-3">
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Kelebihan 1</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.kelebihan_1 || '-'"></div></div>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Kelebihan 2</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.kelebihan_2 || '-'"></div></div>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Kelebihan 3</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.kelebihan_3 || '-'"></div></div>
                                        </div>
                                        <div class="grid grid-cols-1 gap-3">
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Kelemahan 1</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.kelemahan_1 || '-'"></div></div>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Kelemahan 2</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.kelemahan_2 || '-'"></div></div>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Kelemahan 3</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.kelemahan_3 || '-'"></div></div>
                                        </div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Mapel Nilai Tertinggi</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.mapel_nilai_tertinggi || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Mapel Nilai Terendah</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.mapel_nilai_terendah || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Mata Pelajaran Disukai</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.mata_pelajaran_disukai || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Mata Pelajaran Tidak Disukai</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.mata_pelajaran_tidak_disukai || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Gaya Belajar</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.gaya_belajar || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Kegiatan Disenangi</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.kegiatan_disenangi || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Kegiatan Tidak Disenangi</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.kegiatan_tidak_disenangi || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Cita-Cita</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.cita_cita || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Usaha Mencapai Cita-Cita</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.usaha_cita_cita || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Rencana Mencapai Cita-Cita</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.rencana_cita_cita || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Bidang Pekerjaan Disukai</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.bidang_pekerjaan_disukai || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Bidang Pekerjaan Tidak Disukai</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.bidang_pekerjaan_tidak_disukai || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Aktivitas Disukai namun Kurang Mahir</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.aktivitas_disukai_kurang_mahir || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Aktivitas Tidak Disukai namun Cukup Mahir</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.aktivitas_tidak_disukai_cukup_mahir || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Deskripsi Diri Bebas</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.deskripsi_diri_bebas || '-'"></div></div>
                                    </div>
                                </div>
                            </div>
                        </template>

                        {{-- ============================================================ --}}
                        {{-- 7. BIOGRAPHY FORM (ENGLISH, 1-to-1) --}}
                        {{-- ============================================================ --}}
                        <template x-if="selectedForm.form_type === 'biography_en'">
                            <div class="space-y-6">
                                {{-- Personal Information --}}
                                <div class="bg-white rounded-2xl p-5 border border-[#EDE1FA] space-y-4">
                                    <h4 class="font-bold text-black text-xs uppercase tracking-wider pb-2.5 border-b border-[#EDE1FA]">Personal Information</h4>
                                    <div class="grid grid-cols-1 gap-4">
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Full Name</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.full_name || selectedForm.client_name || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Gender</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.gender || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Place &amp; Date of Birth</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="formatBirthPlaceDate(selectedForm.answers.birth_place, selectedForm.answers.birth_date, selectedForm.answers.birth_place_date)"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Order of Birth</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.birth_order || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">City of Origin</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.city_of_origin || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Phone Number</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.client_phone || selectedForm.answers.phone || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Email</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black break-all whitespace-pre-wrap" x-text="selectedForm.answers.email || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Religion</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.religion || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Ethnicity</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.ethnicity || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Last Education</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.last_education || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Current Address</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.current_address || '-'"></div></div>
                                    </div>
                                </div>

                                {{-- Family Information --}}
                                <div class="bg-white rounded-2xl p-5 border border-[#EDE1FA] space-y-4">
                                    <h4 class="font-bold text-black text-xs uppercase tracking-wider pb-2.5 border-b border-[#EDE1FA]">Family Information</h4>
                                    <div class="grid grid-cols-1 gap-4">
                                        <div class="rounded-xl p-4 bg-slate-50 border border-slate-100 space-y-2.5">
                                            <h5 class="text-xs font-bold text-black uppercase">Father</h5>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Name</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.father_name || '-'"></div></div>
                                            <div class="grid grid-cols-1 gap-2">
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Gender</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.father_gender || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Age</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.father_age || '-'"></div></div>
                                            </div>
                                            <div class="grid grid-cols-1 gap-2">
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Education</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.father_education || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Occupation</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.father_occupation || '-'"></div></div>
                                            </div>
                                        </div>
                                        <div class="rounded-xl p-4 bg-slate-50 border border-slate-100 space-y-2.5">
                                            <h5 class="text-xs font-bold text-black uppercase">Mother</h5>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Name</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.mother_name || '-'"></div></div>
                                            <div class="grid grid-cols-1 gap-2">
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Gender</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.mother_gender || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Age</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.mother_age || '-'"></div></div>
                                            </div>
                                            <div class="grid grid-cols-1 gap-2">
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Education</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.mother_education || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Occupation</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.mother_occupation || '-'"></div></div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="space-y-2.5 pt-2 border-t border-slate-100">
                                        <span class="text-xs font-medium text-slate-500 block">Siblings</span>
                                        <template x-for="i in [1,2,3,4,5]" :key="'bio_sib_' + i">
                                            <div class="rounded-xl p-3.5 bg-slate-50 border border-slate-100 grid grid-cols-1 gap-2.5">
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block" x-text="'Sibling ' + i + ' Name'"></span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['sibling_' + i + '_name'] || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Gender</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['sibling_' + i + '_gender'] || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Age</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['sibling_' + i + '_age'] || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Education</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['sibling_' + i + '_education'] || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Occupation</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['sibling_' + i + '_occupation'] || '-'"></div></div>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                {{-- Education & Organizations --}}
                                <div class="bg-white rounded-2xl p-5 border border-[#EDE1FA] space-y-4">
                                    <h4 class="font-bold text-black text-xs uppercase tracking-wider pb-2.5 border-b border-[#EDE1FA]">Education, Organizations &amp; Achievements</h4>
                                    <template x-for="i in [1,2,3,4,5]" :key="'bio_sch_' + i">
                                        <div class="rounded-xl p-3.5 bg-slate-50 border border-slate-100 grid grid-cols-1 gap-2.5">
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block" x-text="'School ' + i"></span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['school_' + i + '_name'] || '-'"></div></div>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">City</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['school_' + i + '_city'] || '-'"></div></div>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Year Entry</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['school_' + i + '_year_entry'] || '-'"></div></div>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Year Graduation</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['school_' + i + '_year_graduation'] || '-'"></div></div>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Major / Info</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['school_' + i + '_info'] || '-'"></div></div>
                                        </div>
                                    </template>
                                    <div>
                                        <span class="text-xs font-medium text-slate-500 mb-1 block">Failed Grade Reason</span>
                                        <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.failed_grade_reason || '-'"></div>
                                    </div>
                                    <div class="pt-2 border-t border-slate-100 space-y-2.5">
                                        <span class="text-xs font-medium text-slate-500 block">Non-Formal Education</span>
                                        <template x-for="i in [1,2,3]" :key="'bio_nf_' + i">
                                            <div class="rounded-xl p-3.5 bg-slate-50 border border-slate-100 grid grid-cols-1 gap-2.5">
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block" x-text="'Course / Training ' + i"></span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['non_formal_' + i + '_type'] || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Organizer</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['non_formal_' + i + '_organizer'] || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Duration</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['non_formal_' + i + '_duration'] || '-'"></div></div>
                                            </div>
                                        </template>
                                    </div>
                                    <div class="pt-2 border-t border-slate-100 space-y-2.5">
                                        <span class="text-xs font-medium text-slate-500 block">Organizational Experience</span>
                                        <template x-for="i in [1,2,3]" :key="'bio_org_' + i">
                                            <div class="rounded-xl p-3.5 bg-slate-50 border border-slate-100 grid grid-cols-1 gap-2.5">
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block" x-text="'Organization ' + i"></span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['org_' + i + '_name'] || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Position</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['org_' + i + '_position'] || '-'"></div></div>
                                                <div><span class="text-xs font-medium text-slate-500 mb-1 block">Period</span><div class="px-3 py-2 bg-white rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['org_' + i + '_period'] || '-'"></div></div>
                                            </div>
                                        </template>
                                    </div>
                                    <div>
                                        <span class="text-xs font-medium text-slate-500 mb-1 block">Achievements</span>
                                        <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.achievements || '-'"></div>
                                    </div>
                                </div>

                                {{-- Self Description & Other Information --}}
                                <div class="bg-white rounded-2xl p-5 border border-[#EDE1FA] space-y-4">
                                    <h4 class="font-bold text-black text-xs uppercase tracking-wider pb-2.5 border-b border-[#EDE1FA]">Self Description &amp; Other Information</h4>
                                    <div class="grid grid-cols-1 gap-4">
                                        <div class="grid grid-cols-1 gap-3">
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Strength 1</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.strength_1 || '-'"></div></div>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Strength 2</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.strength_2 || '-'"></div></div>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Strength 3</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.strength_3 || '-'"></div></div>
                                        </div>
                                        <div class="grid grid-cols-1 gap-3">
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Weakness 1</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.weakness_1 || '-'"></div></div>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Weakness 2</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.weakness_2 || '-'"></div></div>
                                            <div><span class="text-xs font-medium text-slate-500 mb-1 block">Weakness 3</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.weakness_3 || '-'"></div></div>
                                        </div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Highest Score Subject</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.highest_score_subject || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Lowest Score Subject</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.lowest_score_subject || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Favorite Subject</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.favorite_subject || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Disliked Subject</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.disliked_subject || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Learning Style</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.learning_style || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Liked Activities</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.liked_activities || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Disliked Activities</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.disliked_activities || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Dream Job</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers.dream_job || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Done for Dream Job</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.dream_job_done || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Future Plan for Dream Job</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.dream_job_future || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Liked Field of Work</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.liked_field || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Disliked Field of Work</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.disliked_field || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Liked Activity (Unskilled)</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.liked_unskilled_activity || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Disliked Activity (Skilled)</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.disliked_skilled_activity || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Serious Illness / Hospitalization</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.serious_illness || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Psychological Consultation History</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.psychological_consultation || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Traumatic Experience</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.traumatic_experience || '-'"></div></div>
                                        <div><span class="text-xs font-medium text-slate-500 mb-1 block">Self Description Essay</span><div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.self_description_essay || selectedForm.answers.life_highlights || '-'"></div></div>
                                    </div>
                                </div>
                            </div>
                        </template>

                        {{-- Inspeksi Seluruh Data Jawaban Klien (Lengkap) --}}
                        <div class="pt-4 border-t border-slate-200">
                            <details class="group cursor-pointer">
                                <summary class="flex items-center justify-between text-xs font-bold text-slate-700 hover:text-purple-deep py-2 select-none">
                                    <span class="flex items-center gap-2">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                        <span>Inspeksi Seluruh Data Jawaban Klien (Lengkap)</span>
                                    </span>
                                    <span class="text-slate-400 group-open:rotate-180 transition-transform">&darr;</span>
                                </summary>
                                <div class="mt-3 p-3 bg-slate-50 rounded-xl border border-slate-200 overflow-x-auto text-[11px] font-mono space-y-1.5 max-h-60 overflow-y-auto custom-scrollbar">
                                    <template x-for="(val, key) in selectedForm.answers" :key="key">
                                        <div class="flex items-start gap-2 py-1 border-b border-slate-200/60 last:border-b-0">
                                            <span class="w-44 text-slate-500 font-medium flex-shrink-0" x-text="key + ':'"></span>
                                            <span class="text-black break-words flex-1 font-medium" x-text="val !== null && val !== '' ? val : '-'"></span>
                                        </div>
                                    </template>
                                </div>
                            </details>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Modal Footer --}}
            <div class="p-4 bg-slate-50 border-t border-slate-100 flex items-center justify-between">
                <button type="button" @click="showDossierModal = false" class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs transition cursor-pointer shadow-xs">
                    Tutup
                </button>
                <div class="flex items-center gap-2">
                    <template x-if="selectedForm && selectedForm.client_id">
                        <a :href="`/daftar-klien/${selectedForm.client_id}`" class="px-4 py-2 rounded-lg bg-purple-deep text-white text-xs font-semibold hover:bg-purple-deep/90 transition shadow-xs">
                            Buka di Profil Klien &rarr;
                        </a>
                    </template>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
