{{-- FORMULIR RIWAYAT HIDUP - NON-INDUSTRI (1-to-1 dengan Formulir Web Publik /daftar/non-industri) --}}
<div class="space-y-6">

    {{-- KARTU 1: PERNYATAAN KEJUJURAN --}}
    @include('components.client-forms.partials.honesty-consent-card', ['lang' => 'id'])

    {{-- KARTU 2: DATA DIRI --}}
    <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
        <div class="bg-purple-deep/95 px-6 py-4 flex items-center justify-between">
            <h3 class="text-base font-semibold text-white">Data Diri</h3>
        </div>

        <div class="p-6 space-y-4">
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Nama Lengkap <span class="text-red-500">*</span></label>
                <input type="text" name="nama_lengkap" value="{{ old('nama_lengkap') }}" required placeholder="Nama lengkap peserta..."
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Jenis Kelamin <span class="text-red-500">*</span></label>
                <select name="jenis_kelamin" required class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                    <option value="">-- Pilih Jenis Kelamin --</option>
                    @foreach(config('form_options.id.gender') as $opt)
                        <option value="{{ $opt }}" {{ old('jenis_kelamin') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Tempat Lahir <span class="text-red-500">*</span></label>
                    <input type="text" name="tempat_lahir" value="{{ old('tempat_lahir') }}" required placeholder="Kota tempat lahir"
                        class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Tanggal Lahir <span class="text-red-500">*</span></label>
                    <input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}" required
                        class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Urutan Kelahiran (Opsional)</label>
                <input type="text" name="urutan_kelahiran" value="{{ old('urutan_kelahiran') }}" placeholder="Contoh: Anak ke 1 dari 2 bersaudara"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Asal Kota (Opsional)</label>
                <input type="text" name="asal_kota" value="{{ old('asal_kota') }}" placeholder="Contoh: Surabaya"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Alamat Sekarang <span class="text-red-500">*</span></label>
                <textarea name="alamat_sekarang" rows="3" required placeholder="Alamat domisili saat ini..."
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('alamat_sekarang') }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">No. Telp/HP <span class="text-red-500">*</span></label>
                <input type="tel" name="phone" value="{{ old('phone') }}" required inputmode="numeric" pattern="[0-9]+" title="Hanya boleh diisi angka (0-9)"
                    oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                    onkeydown="if (!/[0-9]/.test(event.key) && !['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab', 'Home', 'End', 'Enter'].includes(event.key) && !event.ctrlKey && !event.metaKey) event.preventDefault()"
                    placeholder="08xxxxxxxx"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Alamat Email Aktif <span class="text-red-500">*</span></label>
                <input type="email" name="email" value="{{ old('email') }}" required placeholder="email@contoh.com"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Agama/Kepercayaan <span class="text-red-500">*</span></label>
                <select name="agama" required class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                    <option value="">-- Pilih Agama --</option>
                    @foreach(config('form_options.id.religion') as $agm)
                        <option value="{{ $agm }}" {{ old('agama') === $agm ? 'selected' : '' }}>{{ $agm }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Suku Bangsa (Opsional)</label>
                <input type="text" name="suku_bangsa" value="{{ old('suku_bangsa') }}" placeholder="Contoh: Jawa, Tionghoa, dll"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Pendidikan Terakhir yang Berijazah <span class="text-red-500">*</span></label>
                <select name="pendidikan_terakhir" required class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                    <option value="">-- Pilih Pendidikan --</option>
                    @foreach(config('form_options.id.education_child') as $edu)
                        <option value="{{ $edu }}" {{ old('pendidikan_terakhir') === $edu ? 'selected' : '' }}>{{ $edu }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    {{-- KARTU 3: DATA KELUARGA --}}
    <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
        <div class="bg-purple-deep/95 px-6 py-4 flex items-center justify-between">
            <div>
                <h3 class="text-base font-semibold text-white">Data Keluarga</h3>
                <p class="text-xs text-white/80 font-medium mt-0.5">Informasi orang tua dan saudara kandung (opsional).</p>
            </div>
        </div>

        <div class="p-6 space-y-5">
            {{-- Data Ayah --}}
            <div class="p-4 bg-slate-50 rounded-xl border border-slate-100 space-y-3">
                <span class="block text-xs font-medium text-slate-500 border-b border-slate-200/70 pb-1.5">Data Ayah</span>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Nama Ayah</label>
                    <input type="text" name="ayah_nama" value="{{ old('ayah_nama') }}" placeholder="Nama ayah" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Jenis Kelamin</label>
                    <select name="ayah_jenis_kelamin" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                        <option value="">-- Pilih Jenis Kelamin --</option>
                        @foreach(config('form_options.id.gender') as $opt)
                            <option value="{{ $opt }}" {{ old('ayah_jenis_kelamin') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Usia Ayah</label>
                    <input type="text" name="ayah_usia" value="{{ old('ayah_usia') }}" placeholder="Contoh: 55 Tahun" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Pendidikan</label>
                    <select name="ayah_pendidikan" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                        <option value="">-- Pilih Pendidikan --</option>
                        @foreach(config('form_options.id.education_adult') as $edu)
                            <option value="{{ $edu }}" {{ old('ayah_pendidikan') === $edu ? 'selected' : '' }}>{{ $edu }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Pekerjaan Ayah</label>
                    <input type="text" name="ayah_pekerjaan" value="{{ old('ayah_pekerjaan') }}" placeholder="Pekerjaan ayah" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                </div>
            </div>

            {{-- Data Ibu --}}
            <div class="p-4 bg-slate-50 rounded-xl border border-slate-100 space-y-3">
                <span class="block text-xs font-medium text-slate-500 border-b border-slate-200/70 pb-1.5">Data Ibu</span>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Nama Ibu</label>
                    <input type="text" name="ibu_nama" value="{{ old('ibu_nama') }}" placeholder="Nama ibu" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Jenis Kelamin</label>
                    <select name="ibu_jenis_kelamin" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                        <option value="">-- Pilih Jenis Kelamin --</option>
                        @foreach(config('form_options.id.gender') as $opt)
                            <option value="{{ $opt }}" {{ old('ibu_jenis_kelamin') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Usia Ibu</label>
                    <input type="text" name="ibu_usia" value="{{ old('ibu_usia') }}" placeholder="Contoh: 50 Tahun" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Pendidikan</label>
                    <select name="ibu_pendidikan" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                        <option value="">-- Pilih Pendidikan --</option>
                        @foreach(config('form_options.id.education_adult') as $edu)
                            <option value="{{ $edu }}" {{ old('ibu_pendidikan') === $edu ? 'selected' : '' }}>{{ $edu }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Pekerjaan Ibu</label>
                    <input type="text" name="ibu_pekerjaan" value="{{ old('ibu_pekerjaan') }}" placeholder="Pekerjaan ibu" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                </div>
            </div>

            {{-- Data Saudara Kandung 1 s.d. 5 --}}
            <div class="space-y-3">
                <span class="block text-xs font-medium text-slate-500">Data Saudara Kandung (1 s.d. 5)</span>
                @for($s = 1; $s <= 5; $s++)
                <div class="p-4 bg-slate-50 rounded-xl border border-slate-100 space-y-3">
                    <span class="block text-xs font-medium text-slate-500 border-b border-slate-200/70 pb-1.5">Saudara {{ $s }} (Opsional)</span>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Nama Saudara {{ $s }}</label>
                        <input type="text" name="saudara_{{ $s }}_nama" value="{{ old('saudara_' . $s . '_nama') }}" placeholder="Nama saudara" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Jenis Kelamin</label>
                        <select name="saudara_{{ $s }}_jenis_kelamin" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                            <option value="">-- Pilih Jenis Kelamin --</option>
                            @foreach(config('form_options.id.gender') as $opt)
                                <option value="{{ $opt }}" {{ old('saudara_' . $s . '_jenis_kelamin') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Usia</label>
                        <input type="text" name="saudara_{{ $s }}_usia" value="{{ old('saudara_' . $s . '_usia') }}" placeholder="Usia" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Pendidikan</label>
                        <select name="saudara_{{ $s }}_pendidikan" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                            <option value="">-- Pilih Pendidikan --</option>
                            @foreach(config('form_options.id.education_child') as $edu)
                                <option value="{{ $edu }}" {{ old('saudara_' . $s . '_pendidikan') === $edu ? 'selected' : '' }}>{{ $edu }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Pekerjaan</label>
                        <input type="text" name="saudara_{{ $s }}_pekerjaan" value="{{ old('saudara_' . $s . '_pekerjaan') }}" placeholder="Pekerjaan" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                    </div>
                </div>
                @endfor
            </div>
        </div>
    </div>

    {{-- KARTU 4: RIWAYAT PENDIDIKAN FORMAL --}}
    <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
        <div class="bg-purple-deep/95 px-6 py-4 flex items-center justify-between">
            <div>
                <h3 class="text-base font-semibold text-white">Riwayat Pendidikan Formal</h3>
                <p class="text-xs text-white/80 font-medium mt-0.5">Tuliskan dari yang paling akhir (opsional).</p>
            </div>
        </div>

        <div class="p-6 space-y-4">
            @for($e = 1; $e <= 5; $e++)
            <div class="p-4 bg-slate-50 rounded-xl border border-slate-100 space-y-3">
                <span class="block text-xs font-medium text-slate-500 border-b border-slate-200/70 pb-1.5">Sekolah {{ $e }} {{ $e === 1 ? '(Pendidikan Terakhir)' : '(Opsional)' }}</span>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Nama Sekolah {{ $e }}</label>
                    <input type="text" name="nama_sekolah_{{ $e }}" value="{{ old('nama_sekolah_' . $e) }}" placeholder="Nama sekolah / universitas" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Kota Sekolah {{ $e }}</label>
                    <input type="text" name="kota_sekolah_{{ $e }}" value="{{ old('kota_sekolah_' . $e) }}" placeholder="Kota" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Tahun Masuk Sekolah {{ $e }}</label>
                        <input type="text" name="tahun_masuk_sekolah_{{ $e }}" value="{{ old('tahun_masuk_sekolah_' . $e) }}" placeholder="Tahun masuk" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Tahun Keluar Sekolah {{ $e }}</label>
                        <input type="text" name="tahun_keluar_sekolah_{{ $e }}" value="{{ old('tahun_keluar_sekolah_' . $e) }}" placeholder="Tahun keluar / lulus" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Keterangan Sekolah {{ $e }} (Jurusan jika ada)</label>
                    <textarea name="keterangan_sekolah_{{ $e }}" rows="2" placeholder="Contoh: IPA / Manajemen" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black">{{ old('keterangan_sekolah_' . $e) }}</textarea>
                </div>
            </div>
            @endfor

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Apakah Anda pernah tinggal kelas? Jika pernah, kelas berapa dan apa sebabnya? (Opsional)</label>
                <textarea name="tidak_naik_kelas_alasan" rows="2" placeholder="Contoh: Tidak pernah / Pernah di kelas ... karena ..."
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('tidak_naik_kelas_alasan') }}</textarea>
            </div>
        </div>
    </div>

    {{-- KARTU 5: PENDIDIKAN NON FORMAL --}}
    <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
        <div class="bg-purple-deep/95 px-6 py-4 flex items-center justify-between">
            <div>
                <h3 class="text-base font-semibold text-white">Pendidikan Non Formal</h3>
                <p class="text-xs text-white/80 font-medium mt-0.5">Tuliskan dari yang paling akhir (opsional).</p>
            </div>
        </div>

        <div class="p-6 space-y-4">
            @for($k = 1; $k <= 3; $k++)
            <div class="p-4 bg-slate-50 rounded-xl border border-slate-100 space-y-3">
                <span class="block text-xs font-medium text-slate-500 border-b border-slate-200/70 pb-1.5">Kursus {{ $k }}</span>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Jenis Kursus {{ $k }}</label>
                    <textarea name="jenis_kursus_{{ $k }}" rows="2" placeholder="Contoh: Kursus Bahasa Inggris" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black">{{ old('jenis_kursus_' . $k) }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Tempat Kursus {{ $k }}</label>
                    <textarea name="tempat_kursus_{{ $k }}" rows="2" placeholder="Lembaga / Kota" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black">{{ old('tempat_kursus_' . $k) }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Lama Kursus {{ $k }}</label>
                    <textarea name="lama_kursus_{{ $k }}" rows="2" placeholder="Contoh: 6 Bulan" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black">{{ old('lama_kursus_' . $k) }}</textarea>
                </div>
            </div>
            @endfor
        </div>
    </div>

    {{-- KARTU 6: PENGALAMAN ORGANISASI --}}
    <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
        <div class="bg-purple-deep/95 px-6 py-4 flex items-center justify-between">
            <div>
                <h3 class="text-base font-semibold text-white">Pengalaman Organisasi</h3>
                <p class="text-xs text-white/80 font-medium mt-0.5">Tuliskan dari yang paling akhir (opsional).</p>
            </div>
        </div>

        <div class="p-6 space-y-4">
            @for($o = 1; $o <= 3; $o++)
            <div class="p-4 bg-slate-50 rounded-xl border border-slate-100 space-y-3">
                <span class="block text-xs font-medium text-slate-500 border-b border-slate-200/70 pb-1.5">Organisasi {{ $o }}</span>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Nama Organisasi {{ $o }}</label>
                    <textarea name="organisasi_{{ $o }}_nama" rows="2" placeholder="Nama organisasi" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black">{{ old('organisasi_' . $o . '_nama') }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Posisi/Jabatan Organisasi {{ $o }}</label>
                    <textarea name="organisasi_{{ $o }}_jabatan" rows="2" placeholder="Jabatan" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black">{{ old('organisasi_' . $o . '_jabatan') }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Lama Berorganisasi di Organisasi {{ $o }}</label>
                    <textarea name="organisasi_{{ $o }}_lama" rows="2" placeholder="Contoh: 1 Tahun" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black">{{ old('organisasi_' . $o . '_lama') }}</textarea>
                </div>
            </div>
            @endfor
        </div>
    </div>

    {{-- KARTU 7: PRESTASI --}}
    <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
        <div class="bg-purple-deep/95 px-6 py-4 flex items-center justify-between">
            <h3 class="text-base font-semibold text-white">Prestasi</h3>
        </div>

        <div class="p-6 space-y-4">
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1 leading-snug">
                    Jika Anda pernah meraih prestasi, tuliskan prestasi apa saja yang pernah Anda raih (akademik maupun non-akademik).
                </label>
                <textarea name="prestasi" rows="3" placeholder="Tuliskan daftar prestasi Anda (opsional)..."
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('prestasi') }}</textarea>
            </div>
        </div>
    </div>

    {{-- KARTU 8: DESKRIPSI DIRI --}}
    <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
        <div class="bg-purple-deep/95 px-6 py-4 flex items-center justify-between">
            <h3 class="text-base font-semibold text-white">Deskripsi Diri</h3>
        </div>

        <div class="p-6 space-y-4">
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Tuliskan riwayat hidup yang sifatnya menimbulkan trauma (jika ada).</label>
                <textarea name="riwayat_trauma" rows="2" placeholder="Jawaban Anda (opsional)..." class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black">{{ old('riwayat_trauma') }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Tuliskan riwayat penyakit yang sifatnya sampai membutuhkan opname (jika ada).</label>
                <textarea name="riwayat_penyakit_opname" rows="2" placeholder="Jawaban Anda (opsional)..." class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black">{{ old('riwayat_penyakit_opname') }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Apakah Anda pernah konsultasi dengan psikolog sebelumnya? Jika ya, tuliskan jenis dan tujuan dari konsultasi tersebut.</label>
                <textarea name="konsultasi_psikolog" rows="2" placeholder="Jawaban Anda (opsional)..." class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black">{{ old('konsultasi_psikolog') }}</textarea>
            </div>

            @for($i = 1; $i <= 3; $i++)
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Kelebihan Diri {{ $i }} (Opsional)</label>
                <textarea name="kelebihan_{{ $i }}" rows="2" placeholder="Kelebihan {{ $i }}" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black">{{ old('kelebihan_' . $i) }}</textarea>
            </div>
            @endfor

            @for($i = 1; $i <= 3; $i++)
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Kelemahan Diri {{ $i }} (Opsional)</label>
                <textarea name="kelemahan_{{ $i }}" rows="2" placeholder="Kelemahan {{ $i }}" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black">{{ old('kelemahan_' . $i) }}</textarea>
            </div>
            @endfor

            @php
                $academicQuestions = [
                    ['name' => 'mapel_nilai_tertinggi', 'label' => 'Mata Pelajaran dengan Nilai Tertinggi', 'desc' => 'Jika sudah berkuliah, tuliskan mata kuliah.', 'type' => 'text', 'ph' => 'Contoh: Matematika / Biologi'],
                    ['name' => 'mapel_nilai_terendah', 'label' => 'Mata Pelajaran dengan Nilai Terendah', 'desc' => 'Jika sudah berkuliah, tuliskan mata kuliah.', 'type' => 'text', 'ph' => 'Contoh: Fisika / Sejarah'],
                    ['name' => 'mata_pelajaran_disukai', 'label' => 'Mata Pelajaran yang Disukai', 'desc' => 'Jika sudah berkuliah, tuliskan mata kuliah.', 'type' => 'text', 'ph' => 'Contoh: Bahasa Inggris / Seni'],
                    ['name' => 'mata_pelajaran_tidak_disukai', 'label' => 'Mata Pelajaran yang Tidak Disukai', 'desc' => 'Jika sudah berkuliah, tuliskan mata kuliah.', 'type' => 'text', 'ph' => 'Contoh: Kimia'],
                    ['name' => 'gaya_belajar', 'label' => 'Gaya Belajar', 'desc' => 'Misalnya rajin mencatat/menghafal/punya jam belajar sendiri/sambil mendengarkan musik/mengerjakan latihan soal/hanya mendengarkan di kelas, dll.', 'type' => 'textarea', 'ph' => 'Tuliskan gaya belajar Anda...'],
                    ['name' => 'kegiatan_disenangi', 'label' => 'Hal/Kegiatan yang Disenangi', 'type' => 'textarea', 'ph' => 'Contoh: Menggambar, berdiskusi, bermain musik'],
                    ['name' => 'kegiatan_tidak_disenangi', 'label' => 'Hal/Kegiatan yang Tidak Disenangi', 'type' => 'textarea', 'ph' => 'Contoh: Menghafal dalam waktu lama'],
                    ['name' => 'cita_cita', 'label' => 'Cita-Cita', 'type' => 'text', 'ph' => 'Contoh: Arsitek / Psikolog / Pengusaha'],
                    ['name' => 'usaha_cita_cita', 'label' => 'Usaha yang Telah Dilakukan untuk Cita-Cita yang Dimiliki', 'type' => 'textarea', 'ph' => 'Ceritakan langkah yang sudah Anda lakukan...'],
                    ['name' => 'rencana_cita_cita', 'label' => 'Hal yang Akan Dilakukan untuk Cita-Cita yang Dimiliki', 'type' => 'textarea', 'ph' => 'Ceritakan rencana Anda ke depan...'],
                    ['name' => 'bidang_pekerjaan_disukai', 'label' => 'Bidang Pekerjaan yang Disukai', 'type' => 'textarea', 'ph' => 'Contoh: Desain, Teknologi, Pendidikan'],
                    ['name' => 'bidang_pekerjaan_tidak_disukai', 'label' => 'Bidang Pekerjaan yang Tidak Disukai', 'type' => 'textarea', 'ph' => 'Contoh: Administrasi rutin'],
                    ['name' => 'aktivitas_disukai_kurang_mahir', 'label' => 'Pekerjaan/Aktivitas yang Disukai namun Kurang Mahir', 'type' => 'textarea', 'ph' => 'Contoh: Public speaking / bernyanyi'],
                    ['name' => 'aktivitas_tidak_disukai_cukup_mahir', 'label' => 'Pekerjaan/Aktivitas yang Tidak Disukai namun Cukup Mahir', 'type' => 'textarea', 'ph' => 'Contoh: Menghitung data tabel'],
                    ['name' => 'deskripsi_diri_bebas', 'label' => 'Deskripsikan diri Anda secara bebas dalam 1-2 paragraf.', 'type' => 'textarea', 'ph' => 'Tuliskan gambaran diri Anda secara bebas dalam 1-2 paragraf...'],
                ];
            @endphp

            @foreach($academicQuestions as $aq)
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">{{ $aq['label'] }} (Opsional)</label>
                @if(!empty($aq['desc']))
                    <p class="text-xs font-medium text-slate-400 mb-1">{{ $aq['desc'] }}</p>
                @endif
                @if($aq['type'] === 'textarea')
                    <textarea name="{{ $aq['name'] }}" rows="2" placeholder="{{ $aq['ph'] }}"
                        class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old($aq['name']) }}</textarea>
                @else
                    <input type="text" name="{{ $aq['name'] }}" value="{{ old($aq['name']) }}" placeholder="{{ $aq['ph'] }}"
                        class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                @endif
            </div>
            @endforeach
        </div>
    </div>

</div>
