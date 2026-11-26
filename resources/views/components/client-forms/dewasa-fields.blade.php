{{-- FORMULIR RIWAYAT HIDUP KONSELING - DEWASA (1-to-1 dengan Formulir Web Publik /daftar/dewasa) --}}
<div class="space-y-6">

    {{-- KARTU 1: LEMBAR PERSETUJUAN (INFORMED CONSENT) --}}
    @include('components.client-forms.partials.counseling-consent-card', [
        'consentTitle' => 'Lembar Persetujuan (Informed Consent)',
    ])

    {{-- KARTU 2: DATA DIRI --}}
    <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
        <div class="bg-purple-deep/95 px-6 py-4 flex items-center justify-between">
            <h3 class="text-base font-semibold text-white">Data Diri</h3>
        </div>

        <div class="p-6 space-y-4">
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">
                    Nama Lengkap (Beserta Gelar Jika Ada) <span class="text-red-500">*</span>
                </label>
                <input type="text" name="nama_lengkap" value="{{ old('nama_lengkap') }}" required
                    placeholder="Contoh: Ahmad Fauzi Pratama, S.Kom"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep @error('nama_lengkap') border-red-400 bg-red-50/20 @enderror">
                @error('nama_lengkap') <p class="text-red-500 text-xs font-medium mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">
                    Jenis Kelamin <span class="text-red-500">*</span>
                </label>
                <select name="jenis_kelamin" required
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep @error('jenis_kelamin') border-red-400 bg-red-50/20 @enderror">
                    <option value="">-- Pilih Jenis Kelamin --</option>
                    @foreach(config('form_options.id.gender') as $opt)
                        <option value="{{ $opt }}" {{ old('jenis_kelamin') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                    @endforeach
                </select>
                @error('jenis_kelamin') <p class="text-red-500 text-xs font-medium mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">
                        Tempat Lahir <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="tempat_lahir" value="{{ old('tempat_lahir') }}" required
                        placeholder="Kota tempat lahir"
                        class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep @error('tempat_lahir') border-red-400 bg-red-50/20 @enderror">
                    @error('tempat_lahir') <p class="text-red-500 text-xs font-medium mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">
                        Tanggal Lahir <span class="text-red-500">*</span>
                    </label>
                    <input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}" required
                        class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep @error('tanggal_lahir') border-red-400 bg-red-50/20 @enderror">
                    @error('tanggal_lahir') <p class="text-red-500 text-xs font-medium mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Urutan Kelahiran (Opsional)</label>
                <input type="text" name="urutan_kelahiran" value="{{ old('urutan_kelahiran') }}"
                    placeholder="Contoh: Anak ke 2 dari 3 bersaudara"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">
                    Alamat Sekarang <span class="text-red-500">*</span>
                </label>
                <textarea name="alamat" rows="3" required
                    placeholder="Alamat tempat tinggal lengkap saat ini"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep @error('alamat') border-red-400 bg-red-50/20 @enderror">{{ old('alamat') }}</textarea>
                @error('alamat') <p class="text-red-500 text-xs font-medium mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">
                    No. Telp/HP <span class="text-red-500">*</span>
                </label>
                <input type="tel" name="phone" value="{{ old('phone') }}" required
                    inputmode="numeric" pattern="[0-9]+" title="Hanya boleh diisi angka (0-9)"
                    oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                    onkeydown="if (!/[0-9]/.test(event.key) && !['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab', 'Home', 'End', 'Enter'].includes(event.key) && !event.ctrlKey && !event.metaKey) event.preventDefault()"
                    placeholder="Contoh: 081234567890"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep @error('phone') border-red-400 bg-red-50/20 @enderror">
                @error('phone') <p class="text-red-500 text-xs font-medium mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">
                    Alamat Email Aktif <span class="text-red-500">*</span>
                </label>
                <input type="email" name="email" value="{{ old('email') }}" required
                    placeholder="nama@email.com"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep @error('email') border-red-400 bg-red-50/20 @enderror">
                @error('email') <p class="text-red-500 text-xs font-medium mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">
                    Agama/Kepercayaan <span class="text-red-500">*</span>
                </label>
                <select name="agama" required
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep @error('agama') border-red-400 bg-red-50/20 @enderror">
                    <option value="">-- Pilih Agama --</option>
                    @foreach(config('form_options.id.religion') as $agm)
                        <option value="{{ $agm }}" {{ old('agama') === $agm ? 'selected' : '' }}>{{ $agm }}</option>
                    @endforeach
                </select>
                @error('agama') <p class="text-red-500 text-xs font-medium mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Suku Bangsa (Opsional)</label>
                <input type="text" name="suku_bangsa" value="{{ old('suku_bangsa') }}"
                    placeholder="Contoh: Jawa, Tionghoa, Batak..."
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">
                    Pendidikan Terakhir <span class="text-red-500">*</span>
                </label>
                <select name="pendidikan_terakhir" required
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep @error('pendidikan_terakhir') border-red-400 bg-red-50/20 @enderror">
                    <option value="">-- Pilih Pendidikan Terakhir --</option>
                    @foreach(config('form_options.id.education_adult') as $edu)
                        <option value="{{ $edu }}" {{ old('pendidikan_terakhir') === $edu ? 'selected' : '' }}>{{ $edu }}</option>
                    @endforeach
                </select>
                @error('pendidikan_terakhir') <p class="text-red-500 text-xs font-medium mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Pekerjaan Saat Ini (Opsional)</label>
                <input type="text" name="pekerjaan" value="{{ old('pekerjaan') }}"
                    placeholder="Contoh: Karyawan Swasta, Wiraswasta, Mahasiswa"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Hobi (Opsional)</label>
                <textarea name="hobi" rows="2"
                    placeholder="Contoh: Membaca buku, bersepeda, mendengarkan musik"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('hobi') }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Alasan Anda Ingin Melakukan Konseling (Opsional)</label>
                <textarea name="alasan_konseling" rows="3"
                    placeholder="Jelaskan alasan atau hal yang mendorong Anda mencari layanan konseling..."
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('alasan_konseling') }}</textarea>
            </div>
        </div>
    </div>

    {{-- KARTU 3: DATA KONDISI PSIKOLOGIS --}}
    <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
        <div class="bg-purple-deep/95 px-6 py-4 flex items-center justify-between">
            <h3 class="text-base font-semibold text-white">Data Kondisi Psikologis</h3>
        </div>

        <div class="p-6 space-y-4">
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Gambaran Kondisi Anda Saat Ini terhadap Permasalahan yang Anda Rasakan (Opsional)</label>
                <textarea name="kondisi_saat_ini" rows="3" placeholder="Jawaban Anda"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('kondisi_saat_ini') }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Pikiran-Pikiran Negatif yang Sering Muncul Akhir-Akhir Ini (Opsional)</label>
                <textarea name="pikiran_negatif" rows="3" placeholder="Jawaban Anda"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('pikiran_negatif') }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Hal-Hal Dalam Hidup Anda yang Ingin Anda Tingkatkan (Opsional)</label>
                <textarea name="hal_ingin_ditingkatkan" rows="3" placeholder="Jawaban Anda"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('hal_ingin_ditingkatkan') }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Karakter Kepribadian (Opsional)</label>
                <textarea name="karakter_kepribadian" rows="3" placeholder="Jawaban Anda"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('karakter_kepribadian') }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Ketakutan/Phobia yang Dimiliki (Opsional)</label>
                <textarea name="ketakutan_phobia" rows="2" placeholder="Jawaban Anda (opsional)"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('ketakutan_phobia') }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Rata-Rata Jam Tidur per Malam (Opsional)</label>
                <input type="text" name="jam_tidur" value="{{ old('jam_tidur') }}" placeholder="Contoh: 6 jam"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Riwayat Hidup yang Menimbulkan Trauma (Opsional)</label>
                <textarea name="riwayat_trauma" rows="3" placeholder="Jawaban Anda (opsional)"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('riwayat_trauma') }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Riwayat Kesehatan (Opsional)</label>
                <textarea name="riwayat_kesehatan" rows="3" placeholder="Jawaban Anda (opsional)"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('riwayat_kesehatan') }}</textarea>
            </div>
        </div>
    </div>

    {{-- KARTU 4: GAMBARAN RELASI --}}
    <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
        <div class="bg-purple-deep/95 px-6 py-4 flex items-center justify-between">
            <h3 class="text-base font-semibold text-white">Gambaran Relasi</h3>
        </div>

        <div class="p-6 space-y-4">
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Gambarkan Relasi Anda dengan Ayah Anda (Opsional)</label>
                <textarea name="relasi_ayah" rows="3" placeholder="Jawaban Anda"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('relasi_ayah') }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Gambarkan Relasi Anda dengan Ibu Anda (Opsional)</label>
                <textarea name="relasi_ibu" rows="3" placeholder="Jawaban Anda"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('relasi_ibu') }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Gambarkan Relasi Anda dengan Saudara Kandung Anda (Opsional)</label>
                <textarea name="relasi_saudara" rows="3" placeholder="Jawaban Anda (bisa ditulis '-' jika anak tunggal)"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('relasi_saudara') }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Gambarkan Relasi Anda dengan Pasangan Anda (Opsional)</label>
                <textarea name="relasi_pasangan" rows="3" placeholder="Jawaban Anda (opsional jika belum memiliki pasangan)"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('relasi_pasangan') }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Gambarkan Relasi Anda dengan Anak Anda (Opsional)</label>
                <textarea name="relasi_anak" rows="3" placeholder="Jawaban Anda (opsional jika belum memiliki anak)"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('relasi_anak') }}</textarea>
            </div>
        </div>
    </div>

    {{-- KARTU 5: LAIN-LAIN & PREFERENSI --}}
    @include('components.client-forms.partials.counseling-extras-card', [
        'counselorFieldName' => 'nama_konselor',
        'pernahLabel' => 'Apakah Anda Pernah Mengikuti Sesi Konseling Sebelumnya?',
        'kontakLabel' => 'Kontak Darurat yang Bisa Kami Hubungi Terkait dengan Kondisi Anda',
        'kontakPlaceholder' => 'Contoh: Siti Rahma (Kakak) - 081234567890',
    ])

</div>
