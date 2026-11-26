{{-- FORMULIR RIWAYAT HIDUP - INDUSTRI (1-to-1 dengan Formulir Web Publik /daftar/industri) --}}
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
                <label class="block text-xs font-medium text-slate-500 mb-1">Nama Lengkap (Beserta Gelar Jika Ada) <span class="text-red-500">*</span></label>
                <input type="text" name="nama_lengkap" value="{{ old('nama_lengkap') }}" required placeholder="Contoh: Budi Santoso, S.T."
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Nama Perusahaan <span class="text-red-500">*</span></label>
                <input type="text" name="nama_perusahaan" value="{{ old('nama_perusahaan') }}" required placeholder="Contoh: PT Ciputra Development Tbk"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Nama PIC (Person In Charge) (Opsional)</label>
                <input type="text" name="pic_name" value="{{ old('pic_name') }}" placeholder="Contoh: Bpk. Bambang Wicaksono"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Pekerjaan Saat Ini <span class="text-red-500">*</span></label>
                <input type="text" name="pekerjaan_saat_ini" value="{{ old('pekerjaan_saat_ini') }}" required placeholder="Contoh: Staff Keuangan / HR Officer"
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
                    <input type="text" name="tempat_lahir" value="{{ old('tempat_lahir') }}" required placeholder="Contoh: Surabaya"
                        class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Tanggal Lahir <span class="text-red-500">*</span></label>
                    <input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}" required
                        class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Alamat Sekarang (Opsional)</label>
                <textarea name="alamat_sekarang" rows="3" placeholder="Alamat domisili saat ini..."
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
                <input type="email" name="email" value="{{ old('email') }}" required placeholder="email@perusahaan.com"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Agama/Kepercayaan (Opsional)</label>
                <select name="agama" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                    <option value="">-- Pilih Agama --</option>
                    @foreach(config('form_options.id.religion') as $agm)
                        <option value="{{ $agm }}" {{ old('agama') === $agm ? 'selected' : '' }}>{{ $agm }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Pendidikan Terakhir <span class="text-red-500">*</span></label>
                <select name="pendidikan_terakhir" required class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                    <option value="">-- Pilih Pendidikan --</option>
                    @foreach(config('form_options.id.education_industri') as $pnd)
                        <option value="{{ $pnd }}" {{ old('pendidikan_terakhir') === $pnd ? 'selected' : '' }}>{{ $pnd }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Urutan Kelahiran (Opsional)</label>
                <input type="text" name="urutan_kelahiran" value="{{ old('urutan_kelahiran') }}" placeholder="Contoh: Anak ke 2 dari 3 bersaudara"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Asal Kota (Opsional)</label>
                <input type="text" name="asal_kota" value="{{ old('asal_kota') }}" placeholder="Contoh: Surabaya"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Suku Bangsa (Opsional)</label>
                <input type="text" name="suku_bangsa" value="{{ old('suku_bangsa') }}" placeholder="Contoh: Jawa, Tionghoa, Batak"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Status Perkawinan (Opsional)</label>
                <select name="status_perkawinan" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                    <option value="">-- Pilih Status --</option>
                    @foreach(config('form_options.id.marital_status') as $st)
                        <option value="{{ $st }}" {{ old('status_perkawinan') === $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Posisi yang Dituju (Opsional)</label>
                <input type="text" name="posisi_dituju" value="{{ old('posisi_dituju') }}" placeholder="Contoh: Management Trainee / Finance Staff"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>
        </div>
    </div>

    {{-- KARTU 3: KUESIONER SINGKAT (PSS-10) --}}
    <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
        <div class="bg-purple-deep/95 px-6 py-4 flex items-center justify-between">
            <div>
                <h3 class="text-base font-semibold text-white">Kuisioner Singkat (PSS-10)</h3>
                <p class="text-xs text-white/80 font-medium mt-0.5">Skala: 0 (Tidak Pernah), 1 (Hampir Tidak Pernah), 2 (Kadang-kadang), 3 (Cukup Sering), 4 (Sangat Sering) — Opsional.</p>
            </div>
        </div>

        <div class="p-6 space-y-3.5">
            @php
            $pssQuestions = [
                1 => 'Dalam sebulan terakhir, seberapa sering Anda merasa kecewa karena sesuatu yang terjadi secara tidak terduga?',
                2 => 'Dalam sebulan terakhir, seberapa sering Anda merasa tidak mampu mengendalikan hal-hal penting dalam hidup Anda?',
                3 => 'Dalam sebulan terakhir, seberapa sering Anda merasa gelisah dan stres?',
                4 => 'Dalam sebulan terakhir, seberapa sering Anda merasa percaya diri dengan kemampuan Anda untuk menyelesaikan masalah pribadi Anda?',
                5 => 'Dalam sebulan terakhir, seberapa sering Anda merasa segala sesuatu berjalan sesuai keinginan Anda?',
                6 => 'Dalam sebulan terakhir, seberapa sering Anda mengetahui bahwa Anda tidak bisa mengatasi hal-hal yang harus Anda lakukan?',
                7 => 'Dalam sebulan terakhir, seberapa sering Anda mampu mengendalikan hal-hal yang menjengkelkan dalam hidup Anda?',
                8 => 'Dalam sebulan terakhir, seberapa sering Anda merasa mampu mengendalikan permasalahan Anda?',
                9 => 'Dalam sebulan terakhir, seberapa sering Anda marah karena hal-hal yang terjadi di luar kendali Anda?',
                10 => 'Dalam sebulan terakhir, seberapa sering Anda merasa tidak mampu menyelesaikan permasalahan permasalahan yang menumpuk dalam hidup Anda?',
            ];
            @endphp

            @foreach($pssQuestions as $num => $question)
            <div class="p-3.5 bg-slate-50 rounded-xl border border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                <span class="text-sm font-medium text-black flex-1 leading-snug">{{ $num }}. {{ $question }}</span>
                <div class="flex items-center gap-2 shrink-0">
                    @for($val = 0; $val <= 4; $val++)
                    <label class="flex items-center gap-1.5 text-xs font-medium text-black cursor-pointer px-2.5 py-1.5 rounded-lg border border-[#D9C2F0] bg-white hover:border-purple-deep">
                        <input type="radio" name="pss_{{ $num }}" value="{{ $val }}" {{ old('pss_' . $num) !== null && (string)old('pss_' . $num) === (string)$val ? 'checked' : '' }} class="text-purple-deep accent-purple-deep focus:ring-purple-deep w-4 h-4">
                        <span>{{ $val }}</span>
                    </label>
                    @endfor
                </div>
            </div>
            @endforeach
        </div>
    </div>

    {{-- KARTU 4: DATA KELUARGA --}}
    <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
        <div class="bg-purple-deep/95 px-6 py-4 flex items-center justify-between">
            <div>
                <h3 class="text-base font-semibold text-white">Data Keluarga</h3>
                <p class="text-xs text-white/80 font-medium mt-0.5">Informasi latar belakang keluarga (orang tua, pasangan, saudara, dan anak) — opsional.</p>
            </div>
        </div>

        <div class="p-6 space-y-5">
            @foreach([
                ['prefix' => 'ayah', 'title' => 'Data Ayah', 'edu' => 'education_adult'],
                ['prefix' => 'ibu', 'title' => 'Data Ibu', 'edu' => 'education_adult'],
                ['prefix' => 'pasangan', 'title' => 'Data Suami / Istri (Jika sudah menikah)', 'edu' => 'education_adult'],
            ] as $fam)
            <div class="p-4 bg-slate-50 rounded-xl border border-slate-100 space-y-3">
                <span class="block text-xs font-medium text-slate-500 border-b border-slate-200/70 pb-1.5">{{ $fam['title'] }}</span>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Nama</label>
                    <input type="text" name="{{ $fam['prefix'] }}_nama" value="{{ old($fam['prefix'] . '_nama') }}" placeholder="Nama lengkap" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Jenis Kelamin</label>
                    <select name="{{ $fam['prefix'] }}_jenis_kelamin" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                        <option value="">-- Pilih Jenis Kelamin --</option>
                        @foreach(config('form_options.id.gender') as $opt)
                            <option value="{{ $opt }}" {{ old($fam['prefix'] . '_jenis_kelamin') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Usia</label>
                    <input type="text" name="{{ $fam['prefix'] }}_usia" value="{{ old($fam['prefix'] . '_usia') }}" placeholder="Usia" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Pendidikan</label>
                    <select name="{{ $fam['prefix'] }}_pendidikan" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                        <option value="">-- Pilih Pendidikan --</option>
                        @foreach(config('form_options.id.' . $fam['edu']) as $edu)
                            <option value="{{ $edu }}" {{ old($fam['prefix'] . '_pendidikan') === $edu ? 'selected' : '' }}>{{ $edu }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Pekerjaan</label>
                    <input type="text" name="{{ $fam['prefix'] }}_pekerjaan" value="{{ old($fam['prefix'] . '_pekerjaan') }}" placeholder="Pekerjaan" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                </div>
            </div>
            @endforeach

            {{-- Data Saudara 1 s.d. 5 --}}
            <div class="space-y-3">
                <span class="block text-xs font-medium text-slate-500">Data Saudara Kandung (1 s.d. 5)</span>
                @for($s = 1; $s <= 5; $s++)
                <div class="p-4 bg-slate-50 rounded-xl border border-slate-100 space-y-3">
                    <span class="block text-xs font-medium text-slate-500 border-b border-slate-200/70 pb-1.5">Saudara {{ $s }} (Opsional)</span>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Nama Saudara {{ $s }}</label>
                        <input type="text" name="saudara_{{ $s }}_nama" value="{{ old('saudara_' . $s . '_nama') }}" placeholder="Nama" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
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

            {{-- Data Anak 1 s.d. 5 --}}
            <div class="space-y-3">
                <span class="block text-xs font-medium text-slate-500">Data Anak (1 s.d. 5)</span>
                @for($a = 1; $a <= 5; $a++)
                <div class="p-4 bg-slate-50 rounded-xl border border-slate-100 space-y-3">
                    <span class="block text-xs font-medium text-slate-500 border-b border-slate-200/70 pb-1.5">Anak {{ $a }} (Opsional)</span>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Nama Anak {{ $a }}</label>
                        <input type="text" name="anak_{{ $a }}_nama" value="{{ old('anak_' . $a . '_nama') }}" placeholder="Nama" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Jenis Kelamin</label>
                        <select name="anak_{{ $a }}_jenis_kelamin" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                            <option value="">-- Pilih Jenis Kelamin --</option>
                            @foreach(config('form_options.id.gender') as $opt)
                                <option value="{{ $opt }}" {{ old('anak_' . $a . '_jenis_kelamin') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Usia</label>
                        <input type="text" name="anak_{{ $a }}_usia" value="{{ old('anak_' . $a . '_usia') }}" placeholder="Usia" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Pendidikan</label>
                        <select name="anak_{{ $a }}_pendidikan" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                            <option value="">-- Pilih Pendidikan --</option>
                            @foreach(config('form_options.id.education_child') as $edu)
                                <option value="{{ $edu }}" {{ old('anak_' . $a . '_pendidikan') === $edu ? 'selected' : '' }}>{{ $edu }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Pekerjaan</label>
                        <input type="text" name="anak_{{ $a }}_pekerjaan" value="{{ old('anak_' . $a . '_pekerjaan') }}" placeholder="Pekerjaan" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                    </div>
                </div>
                @endfor
            </div>
        </div>
    </div>

    {{-- KARTU 5: RIWAYAT PENDIDIKAN FORMAL --}}
    <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
        <div class="bg-purple-deep/95 px-6 py-4 flex items-center justify-between">
            <div>
                <h3 class="text-base font-semibold text-white">Riwayat Pendidikan Formal</h3>
                <p class="text-xs text-white/80 font-medium mt-0.5">Tuliskan dari yang paling akhir (opsional).</p>
            </div>
        </div>

        <div class="p-6 space-y-4">
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">IPK Terakhir (Jika Ada)</label>
                <input type="text" name="ipk_terakhir" value="{{ old('ipk_terakhir') }}" placeholder="Contoh: 3.75"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            @for($sk = 1; $sk <= 5; $sk++)
            <div class="p-4 bg-slate-50 rounded-xl border border-slate-100 space-y-3">
                <span class="block text-xs font-medium text-slate-500 border-b border-slate-200/70 pb-1.5">Sekolah / Universitas {{ $sk }} {{ $sk === 1 ? '(Pendidikan Terakhir)' : '(Opsional)' }}</span>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Nama Sekolah {{ $sk }}</label>
                    <input type="text" name="nama_sekolah_{{ $sk }}" value="{{ old('nama_sekolah_' . $sk) }}" placeholder="Nama sekolah / universitas" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Kota Sekolah {{ $sk }}</label>
                    <input type="text" name="kota_sekolah_{{ $sk }}" value="{{ old('kota_sekolah_' . $sk) }}" placeholder="Kota" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Tahun Masuk Sekolah {{ $sk }}</label>
                        <input type="text" name="tahun_masuk_sekolah_{{ $sk }}" value="{{ old('tahun_masuk_sekolah_' . $sk) }}" placeholder="Tahun masuk" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Tahun Keluar Sekolah {{ $sk }}</label>
                        <input type="text" name="tahun_keluar_sekolah_{{ $sk }}" value="{{ old('tahun_keluar_sekolah_' . $sk) }}" placeholder="Tahun keluar / lulus" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Keterangan Sekolah {{ $sk }} (Jurusan)</label>
                    <textarea name="keterangan_sekolah_{{ $sk }}" rows="2" placeholder="Contoh: S1 Teknik Informatika" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black">{{ old('keterangan_sekolah_' . $sk) }}</textarea>
                </div>
            </div>
            @endfor
        </div>
    </div>

    {{-- KARTU 6: PENDIDIKAN NON FORMAL --}}
    <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
        <div class="bg-purple-deep/95 px-6 py-4 flex items-center justify-between">
            <div>
                <h3 class="text-base font-semibold text-white">Pendidikan Non Formal</h3>
                <p class="text-xs text-white/80 font-medium mt-0.5">Tuliskan dari yang paling akhir (opsional).</p>
            </div>
        </div>

        <div class="p-6 space-y-4">
            @for($c = 1; $c <= 3; $c++)
            <div class="p-4 bg-slate-50 rounded-xl border border-slate-100 space-y-3">
                <span class="block text-xs font-medium text-slate-500 border-b border-slate-200/70 pb-1.5">Kursus / Pelatihan {{ $c }}</span>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Jenis Kursus {{ $c }}</label>
                    <textarea name="jenis_kursus_{{ $c }}" rows="2" placeholder="Contoh: Digital Marketing" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black">{{ old('jenis_kursus_' . $c) }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Tempat Kursus {{ $c }}</label>
                    <textarea name="tempat_kursus_{{ $c }}" rows="2" placeholder="Lembaga / Kota" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black">{{ old('tempat_kursus_' . $c) }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Lama Kursus {{ $c }}</label>
                    <textarea name="lama_kursus_{{ $c }}" rows="2" placeholder="Contoh: 3 Bulan" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black">{{ old('lama_kursus_' . $c) }}</textarea>
                </div>
            </div>
            @endfor
        </div>
    </div>

    {{-- KARTU 7: RIWAYAT PEKERJAAN --}}
    <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
        <div class="bg-purple-deep/95 px-6 py-4 flex items-center justify-between">
            <div>
                <h3 class="text-base font-semibold text-white">Riwayat Pekerjaan</h3>
                <p class="text-xs text-white/80 font-medium mt-0.5">Tuliskan dari yang paling akhir. Bagi fresh graduate, bisa menuliskan pengalaman magang (opsional).</p>
            </div>
        </div>

        <div class="p-6 space-y-4">
            @for($w = 1; $w <= 5; $w++)
            <div class="p-4 bg-slate-50 rounded-xl border border-slate-100 space-y-3">
                <span class="block text-xs font-medium text-slate-500 border-b border-slate-200/70 pb-1.5">Instansi / Perusahaan {{ $w }} (Opsional)</span>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Nama Instansi {{ $w }}</label>
                    <input type="text" name="instansi_{{ $w }}_nama" value="{{ old('instansi_' . $w . '_nama') }}" placeholder="Nama perusahaan / instansi" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Jabatan Instansi {{ $w }}</label>
                    <input type="text" name="instansi_{{ $w }}_jabatan" value="{{ old('instansi_' . $w . '_jabatan') }}" placeholder="Jabatan" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Tahun Masuk</label>
                        <input type="text" name="instansi_{{ $w }}_tahun_masuk" value="{{ old('instansi_' . $w . '_tahun_masuk') }}" placeholder="Tahun masuk" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Tahun Keluar</label>
                        <input type="text" name="instansi_{{ $w }}_tahun_keluar" value="{{ old('instansi_' . $w . '_tahun_keluar') }}" placeholder="Tahun keluar" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Gaji dan Tunjangan</label>
                    <input type="text" name="instansi_{{ $w }}_gaji" value="{{ old('instansi_' . $w . '_gaji') }}" placeholder="Contoh: Rp 5.000.000" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Alasan Berhenti</label>
                    <textarea name="instansi_{{ $w }}_alasan_berhenti" rows="2" placeholder="Alasan keluar / selesai" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black">{{ old('instansi_' . $w . '_alasan_berhenti') }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Ringkasan Tugas Instansi {{ $w }}</label>
                    <textarea name="instansi_{{ $w }}_tugas" rows="2" placeholder="Deskripsikan tanggung jawab utama..." class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black">{{ old('instansi_' . $w . '_tugas') }}</textarea>
                </div>
            </div>
            @endfor

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Ekspektasi Gaji dan Tunjangan pada Perusahaan Ini (Opsional)</label>
                <textarea name="ekspektasi_gaji_tunjangan" rows="2" placeholder="Contoh: Rp 7.000.000 - Rp 9.000.000 beserta BPJS dan tunjangan transport"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('ekspektasi_gaji_tunjangan') }}</textarea>
            </div>
        </div>
    </div>

    {{-- KARTU 8: PENGALAMAN ORGANISASI --}}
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
                    <textarea name="organisasi_{{ $o }}_lama" rows="2" placeholder="Contoh: 1 Tahun (2022 - 2023)" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black">{{ old('organisasi_' . $o . '_lama') }}</textarea>
                </div>
            </div>
            @endfor
        </div>
    </div>

    {{-- KARTU 9: PRESTASI --}}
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

    {{-- KARTU 10: DESKRIPSI DIRI --}}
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

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Hobi (Opsional)</label>
                <textarea name="hobi" rows="2" placeholder="Hobi yang sering dilakukan..."
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black">{{ old('hobi') }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Deskripsikan diri Anda secara bebas dalam 1-2 paragraf. (Opsional)</label>
                <textarea name="deskripsi_diri_bebas" rows="3" placeholder="Gambarkan karakter, etos kerja, dan kepribadian diri Anda secara umum..."
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black">{{ old('deskripsi_diri_bebas') }}</textarea>
            </div>
        </div>
    </div>

</div>
