{{-- FORMULIR RIWAYAT HIDUP KONSELING - ANAK (1-to-1 dengan Formulir Web Publik /daftar/anak) --}}
<div class="space-y-6">

    {{-- KARTU 1: LEMBAR PERSETUJUAN --}}
    @include('components.client-forms.partials.counseling-consent-card', [
        'consentTitle' => 'Lembar Persetujuan Orang Tua / Wali (Informed Consent)',
    ])

    {{-- KARTU 2: DATA DIRI ANAK --}}
    <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
        <div class="bg-purple-deep/95 px-6 py-4 flex items-center justify-between">
            <h3 class="text-base font-semibold text-white">Data Diri Anak</h3>
        </div>

        <div class="p-6 space-y-4">
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Nama Lengkap Anak <span class="text-red-500">*</span></label>
                <input type="text" name="nama_lengkap" value="{{ old('nama_lengkap') }}" required placeholder="Nama lengkap anak"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Jenis Kelamin Anak <span class="text-red-500">*</span></label>
                <select name="jenis_kelamin" required class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                    <option value="">-- Pilih Jenis Kelamin --</option>
                    @foreach(config('form_options.id.gender') as $opt)
                        <option value="{{ $opt }}" {{ old('jenis_kelamin') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Tempat Lahir Anak <span class="text-red-500">*</span></label>
                    <input type="text" name="tempat_lahir" value="{{ old('tempat_lahir') }}" required placeholder="Kota tempat lahir"
                        class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Tanggal Lahir Anak <span class="text-red-500">*</span></label>
                    <input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}" required
                        class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Urutan Kelahiran (Opsional)</label>
                <input type="text" name="urutan_kelahiran" value="{{ old('urutan_kelahiran') }}" placeholder="Contoh: Anak ke 2 dari 3 bersaudara"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Alamat Anak Sekarang <span class="text-red-500">*</span></label>
                <textarea name="alamat" rows="3" required placeholder="Alamat lengkap domisili anak..."
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('alamat') }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">No. Telp/HP <span class="text-red-500">*</span></label>
                <input type="tel" name="phone" value="{{ old('phone') }}" required inputmode="numeric" pattern="[0-9]+" title="Hanya boleh diisi angka (0-9)"
                    oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                    onkeydown="if (!/[0-9]/.test(event.key) && !['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab', 'Home', 'End', 'Enter'].includes(event.key) && !event.ctrlKey && !event.metaKey) event.preventDefault()"
                    placeholder="Kontak utama orang tua / anak"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Alamat Email Aktif <span class="text-red-500">*</span></label>
                <input type="email" name="email" value="{{ old('email') }}" required placeholder="email@contoh.com"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Agama/Kepercayaan Anak <span class="text-red-500">*</span></label>
                <select name="agama" required class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                    <option value="">-- Pilih Agama --</option>
                    @foreach(config('form_options.id.religion') as $agm)
                        <option value="{{ $agm }}" {{ old('agama') === $agm ? 'selected' : '' }}>{{ $agm }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Suku Bangsa Anak (Opsional)</label>
                <input type="text" name="suku_bangsa" value="{{ old('suku_bangsa') }}" placeholder="Contoh: Jawa, Tionghoa, Batak"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Pendidikan Terakhir Anak <span class="text-red-500">*</span></label>
                <select name="pendidikan_terakhir" required class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                    <option value="">-- Pilih Pendidikan Terakhir --</option>
                    @foreach(config('form_options.id.education_child') as $edu)
                        <option value="{{ $edu }}" {{ old('pendidikan_terakhir') === $edu ? 'selected' : '' }}>{{ $edu }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Status Pernikahan Orang Tua (Opsional)</label>
                <select name="status_pernikahan_ortu" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                    <option value="">-- Pilih Status --</option>
                    @foreach(config('form_options.id.parent_marital_status') as $st)
                        <option value="{{ $st }}" {{ old('status_pernikahan_ortu') === $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Alasan Anak Membutuhkan Konseling (Opsional)</label>
                <textarea name="alasan_konseling" rows="3" placeholder="Jelaskan alasan atau permasalahan yang dialami anak..."
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('alasan_konseling') }}</textarea>
            </div>
        </div>
    </div>

    {{-- KARTU 3: DATA KONDISI PSIKOLOGIS ANAK --}}
    <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
        <div class="bg-purple-deep/95 px-6 py-4 flex items-center justify-between">
            <h3 class="text-base font-semibold text-white">Data Kondisi Psikologis Anak</h3>
        </div>

        <div class="p-6 space-y-4">
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Gambaran Kondisi Anak Saat Ini (Opsional)</label>
                <textarea name="kondisi_anak_saat_ini" rows="3" placeholder="Deskripsikan kondisi emosi, perilaku, atau keluhan anak..."
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('kondisi_anak_saat_ini') }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Hal yang Ingin Ditingkatkan pada Diri Anak (Opsional)</label>
                <textarea name="hal_ingin_ditingkatkan" rows="3" placeholder="Tujuan perubahan perilaku/prestasi yang diharapkan..."
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('hal_ingin_ditingkatkan') }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Karakter Kepribadian Anak (Opsional)</label>
                <textarea name="karakter_anak" rows="3" placeholder="Contoh: Pemalu, aktif, sensitif, ceria"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('karakter_anak') }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Prestasi / Minat Bakat Anak (Opsional)</label>
                <textarea name="prestasi_anak" rows="2" placeholder="Contoh: Juara gambar, gemar berhitung"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('prestasi_anak') }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Ketakutan / Phobia yang Dimiliki (Opsional)</label>
                <textarea name="ketakutan_phobia" rows="2" placeholder="Contoh: Takut gelap, hewan tertentu"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('ketakutan_phobia') }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Riwayat Hidup yang Menimbulkan Trauma (Opsional)</label>
                <textarea name="riwayat_trauma" rows="3" placeholder="Peristiwa yang membekas (opsional)"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('riwayat_trauma') }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Riwayat Kesehatan (Opsional)</label>
                <textarea name="riwayat_kesehatan" rows="3" placeholder="Alergi, riwayat sakit, obat rutin (opsional)"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('riwayat_kesehatan') }}</textarea>
            </div>
        </div>
    </div>

    {{-- KARTU 4: GAMBARAN RELASI ANAK --}}
    <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
        <div class="bg-purple-deep/95 px-6 py-4 flex items-center justify-between">
            <h3 class="text-base font-semibold text-white">Gambaran Relasi Anak</h3>
        </div>

        <div class="p-6 space-y-4">
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Relasi Anak dengan Ayah (Opsional)</label>
                <textarea name="relasi_ayah" rows="3" placeholder="Bagaimana kedekatan dan komunikasi dengan ayah..."
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('relasi_ayah') }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Relasi Anak dengan Ibu (Opsional)</label>
                <textarea name="relasi_ibu" rows="3" placeholder="Bagaimana kedekatan dan komunikasi dengan ibu..."
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('relasi_ibu') }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Relasi Anak dengan Saudara Kandung (Opsional)</label>
                <textarea name="relasi_saudara" rows="3" placeholder="Rukun / sering bertengkar (tulis '-' jika anak tunggal)"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('relasi_saudara') }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Relasi Anak dengan Teman Sebaya (Opsional)</label>
                <textarea name="relasi_teman" rows="3" placeholder="Mudah berteman / menarik diri"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('relasi_teman') }}</textarea>
            </div>
        </div>
    </div>

    {{-- KARTU 5: DATA ORANG TUA (AYAH) --}}
    <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
        <div class="bg-purple-deep/95 px-6 py-4 flex items-center justify-between">
            <h3 class="text-base font-semibold text-white">Data Orang Tua — Ayah</h3>
        </div>

        <div class="p-6 space-y-4">
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Nama Ayah (Opsional)</label>
                <input type="text" name="nama_ayah" value="{{ old('nama_ayah') }}" placeholder="Nama lengkap ayah"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Jenis Kelamin Ayah (Opsional)</label>
                <select name="jenis_kelamin_ayah" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                    <option value="">-- Pilih Jenis Kelamin --</option>
                    @foreach(config('form_options.id.gender') as $opt)
                        <option value="{{ $opt }}" {{ old('jenis_kelamin_ayah', 'Laki-Laki') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Usia Ayah (Opsional)</label>
                <input type="text" name="usia_ayah" value="{{ old('usia_ayah') }}" placeholder="Contoh: 42 Tahun"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Pendidikan Terakhir Ayah (Opsional)</label>
                <select name="pendidikan_ayah" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                    <option value="">-- Pilih Pendidikan Ayah --</option>
                    @foreach(config('form_options.id.education_adult') as $edu)
                        <option value="{{ $edu }}" {{ old('pendidikan_ayah') === $edu ? 'selected' : '' }}>{{ $edu }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Pekerjaan Ayah (Opsional)</label>
                <input type="text" name="pekerjaan_ayah" value="{{ old('pekerjaan_ayah') }}" placeholder="Contoh: Manajer Operasional"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Agama Ayah (Opsional)</label>
                <select name="agama_ayah" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                    <option value="">-- Pilih Agama Ayah --</option>
                    @foreach(config('form_options.id.religion') as $agm)
                        <option value="{{ $agm }}" {{ old('agama_ayah') === $agm ? 'selected' : '' }}>{{ $agm }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Urutan Kelahiran Ayah (Opsional)</label>
                <input type="text" name="urutan_kelahiran_ayah" value="{{ old('urutan_kelahiran_ayah') }}" placeholder="Anak ke 1 dari 2 bersaudara"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Alamat Ayah (Opsional)</label>
                <textarea name="alamat_ayah" rows="2" placeholder="Alamat tinggal ayah"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('alamat_ayah') }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">No. Telepon Ayah (Opsional)</label>
                <input type="tel" name="phone_ayah" value="{{ old('phone_ayah') }}" inputmode="numeric" pattern="[0-9]*" title="Hanya boleh diisi angka (0-9)"
                    oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                    onkeydown="if (!/[0-9]/.test(event.key) && !['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab', 'Home', 'End', 'Enter'].includes(event.key) && !event.ctrlKey && !event.metaKey) event.preventDefault()"
                    placeholder="08xxxxxxxx"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Pernikahan Ayah Ke- (Opsional)</label>
                <input type="text" name="pernikahan_ayah_ke" value="{{ old('pernikahan_ayah_ke') }}" placeholder="Contoh: 1"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Jumlah Anak Ayah (Opsional)</label>
                <input type="text" name="jumlah_anak_ayah" value="{{ old('jumlah_anak_ayah') }}" placeholder="Contoh: 2"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Status Pernikahan Ayah (Opsional)</label>
                <select name="status_nikah_ayah" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                    <option value="">-- Pilih Status --</option>
                    @foreach(config('form_options.id.parent_marital_status') as $st)
                        <option value="{{ $st }}" {{ old('status_nikah_ayah') === $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    {{-- KARTU 6: DATA ORANG TUA (IBU) --}}
    <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
        <div class="bg-purple-deep/95 px-6 py-4 flex items-center justify-between">
            <h3 class="text-base font-semibold text-white">Data Orang Tua — Ibu</h3>
        </div>

        <div class="p-6 space-y-4">
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Nama Ibu (Opsional)</label>
                <input type="text" name="nama_ibu" value="{{ old('nama_ibu') }}" placeholder="Nama lengkap ibu"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Jenis Kelamin Ibu (Opsional)</label>
                <select name="jenis_kelamin_ibu" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                    <option value="">-- Pilih Jenis Kelamin --</option>
                    @foreach(config('form_options.id.gender') as $opt)
                        <option value="{{ $opt }}" {{ old('jenis_kelamin_ibu', 'Perempuan') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Usia Ibu (Opsional)</label>
                <input type="text" name="usia_ibu" value="{{ old('usia_ibu') }}" placeholder="Contoh: 39 Tahun"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Pendidikan Terakhir Ibu (Opsional)</label>
                <select name="pendidikan_ibu" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                    <option value="">-- Pilih Pendidikan Ibu --</option>
                    @foreach(config('form_options.id.education_adult') as $edu)
                        <option value="{{ $edu }}" {{ old('pendidikan_ibu') === $edu ? 'selected' : '' }}>{{ $edu }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Pekerjaan Ibu (Opsional)</label>
                <input type="text" name="pekerjaan_ibu" value="{{ old('pekerjaan_ibu') }}" placeholder="Contoh: Ibu Rumah Tangga / Guru"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Agama Ibu (Opsional)</label>
                <select name="agama_ibu" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                    <option value="">-- Pilih Agama Ibu --</option>
                    @foreach(config('form_options.id.religion') as $agm)
                        <option value="{{ $agm }}" {{ old('agama_ibu') === $agm ? 'selected' : '' }}>{{ $agm }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Urutan Kelahiran Ibu (Opsional)</label>
                <input type="text" name="urutan_kelahiran_ibu" value="{{ old('urutan_kelahiran_ibu') }}" placeholder="Anak ke 2 dari 3 bersaudara"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Alamat Ibu (Opsional)</label>
                <textarea name="alamat_ibu" rows="2" placeholder="Alamat tinggal ibu"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('alamat_ibu') }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">No. Telepon Ibu (Opsional)</label>
                <input type="tel" name="phone_ibu" value="{{ old('phone_ibu') }}" inputmode="numeric" pattern="[0-9]*" title="Hanya boleh diisi angka (0-9)"
                    oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                    onkeydown="if (!/[0-9]/.test(event.key) && !['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab', 'Home', 'End', 'Enter'].includes(event.key) && !event.ctrlKey && !event.metaKey) event.preventDefault()"
                    placeholder="08xxxxxxxx"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Pernikahan Ibu Ke- (Opsional)</label>
                <input type="text" name="pernikahan_ibu_ke" value="{{ old('pernikahan_ibu_ke') }}" placeholder="Contoh: 1"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Jumlah Anak Ibu (Opsional)</label>
                <input type="text" name="jumlah_anak_ibu" value="{{ old('jumlah_anak_ibu') }}" placeholder="Contoh: 2"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Status Pernikahan Ibu (Opsional)</label>
                <select name="status_nikah_ibu" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                    <option value="">-- Pilih Status --</option>
                    @foreach(config('form_options.id.parent_marital_status') as $st)
                        <option value="{{ $st }}" {{ old('status_nikah_ibu') === $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    {{-- KARTU 7: LAIN-LAIN & PREFERENSI --}}
    @include('components.client-forms.partials.counseling-extras-card', [
        'counselorFieldName' => 'nama_konselor_lama',
        'pernahLabel' => 'Apakah Anak Pernah Mengikuti Sesi Konseling Sebelumnya?',
        'kontakLabel' => 'Kontak Darurat yang Bisa Kami Hubungi Terkait dengan Kondisi Anak',
        'kontakPlaceholder' => 'Contoh: Kakek Budi (Kakek) - 0812345678',
    ])

</div>
