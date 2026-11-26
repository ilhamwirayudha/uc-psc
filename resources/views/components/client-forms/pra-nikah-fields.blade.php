{{-- FORMULIR RIWAYAT HIDUP KONSELING - PRA NIKAH (1-to-1 dengan Formulir Web Publik /daftar/pra-nikah) --}}
<div class="space-y-6">

    {{-- KARTU 1: LEMBAR PERSETUJUAN --}}
    @include('components.client-forms.partials.counseling-consent-card', [
        'consentTitle' => 'Lembar Persetujuan (Informed Consent)',
    ])

    {{-- KARTU 2: DATA DIRI ANDA --}}
    <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
        <div class="bg-purple-deep/95 px-6 py-4 flex items-center justify-between">
            <h3 class="text-base font-semibold text-white">Data Diri Anda</h3>
        </div>

        <div class="p-6 space-y-4">
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Nama Lengkap Anda <span class="text-red-500">*</span></label>
                <input type="text" name="nama_lengkap" value="{{ old('nama_lengkap') }}" required placeholder="Nama lengkap Anda..."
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
                <label class="block text-xs font-medium text-slate-500 mb-1">Alamat Sekarang <span class="text-red-500">*</span></label>
                <textarea name="alamat" rows="3" required placeholder="Alamat lengkap domisili saat ini..."
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('alamat') }}</textarea>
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
                <input type="text" name="suku_bangsa" value="{{ old('suku_bangsa') }}" placeholder="Jawa, Batak, Tionghoa, dll"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Pendidikan Terakhir <span class="text-red-500">*</span></label>
                <select name="pendidikan_terakhir" required class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                    <option value="">-- Pilih Pendidikan Terakhir --</option>
                    @foreach(config('form_options.id.education_adult') as $edu)
                        <option value="{{ $edu }}" {{ old('pendidikan_terakhir') === $edu ? 'selected' : '' }}>{{ $edu }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Pekerjaan Saat Ini (Opsional)</label>
                <input type="text" name="pekerjaan" value="{{ old('pekerjaan') }}" placeholder="Contoh: Graphic Designer"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Rencana Pernikahan Ini Adalah Pernikahan Ke- (Opsional)</label>
                <input type="text" name="pernikahan_ke" value="{{ old('pernikahan_ke') }}" placeholder="Contoh: 1"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Jumlah Anak yang Dimiliki Saat Ini (Jika ada)</label>
                <input type="text" name="jumlah_anak" value="{{ old('jumlah_anak') }}" placeholder="0"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Alasan Mengikuti Konseling Pra Nikah (Opsional)</label>
                <textarea name="alasan_konseling" rows="3" placeholder="Jelaskan tujuan atau alasan Anda dan pasangan mengikuti konseling ini..."
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('alasan_konseling') }}</textarea>
            </div>
        </div>
    </div>

    {{-- KARTU 3: DATA DIRI PASANGAN --}}
    <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
        <div class="bg-purple-deep/95 px-6 py-4 flex items-center justify-between">
            <h3 class="text-base font-semibold text-white">Data Diri Calon Pasangan</h3>
        </div>

        <div class="p-6 space-y-4">
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Nama Lengkap Calon Pasangan (Opsional)</label>
                <input type="text" name="nama_pasangan" value="{{ old('nama_pasangan') }}" placeholder="Nama lengkap calon pasangan..."
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Jenis Kelamin Calon Pasangan (Opsional)</label>
                <select name="jenis_kelamin_pasangan" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                    <option value="">-- Pilih Jenis Kelamin --</option>
                    @foreach(config('form_options.id.gender') as $opt)
                        <option value="{{ $opt }}" {{ old('jenis_kelamin_pasangan') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Tempat Lahir Pasangan (Opsional)</label>
                    <input type="text" name="tempat_lahir_pasangan" value="{{ old('tempat_lahir_pasangan') }}" placeholder="Kota kelahiran pasangan..."
                        class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Tanggal Lahir Pasangan (Opsional)</label>
                    <input type="date" name="tanggal_lahir_pasangan" value="{{ old('tanggal_lahir_pasangan') }}"
                        class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Urutan Kelahiran Pasangan (Opsional)</label>
                <input type="text" name="urutan_kelahiran_pasangan" value="{{ old('urutan_kelahiran_pasangan') }}" placeholder="Anak ke 2 dari 2 bersaudara"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Alamat Sekarang Pasangan (Opsional)</label>
                <textarea name="alamat_pasangan" rows="2" placeholder="Alamat lengkap domisili pasangan..."
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('alamat_pasangan') }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">No. Telp/HP Pasangan (Opsional)</label>
                <input type="tel" name="phone_pasangan" value="{{ old('phone_pasangan') }}" inputmode="numeric" pattern="[0-9]*" title="Hanya boleh diisi angka (0-9)"
                    oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                    onkeydown="if (!/[0-9]/.test(event.key) && !['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab', 'Home', 'End', 'Enter'].includes(event.key) && !event.ctrlKey && !event.metaKey) event.preventDefault()"
                    placeholder="08xxxxxxxx"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Alamat Email Pasangan (Opsional)</label>
                <input type="email" name="email_pasangan" value="{{ old('email_pasangan') }}" placeholder="pasangan@contoh.com"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Agama Pasangan (Opsional)</label>
                <select name="agama_pasangan" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                    <option value="">-- Pilih Agama --</option>
                    @foreach(config('form_options.id.religion') as $agm)
                        <option value="{{ $agm }}" {{ old('agama_pasangan') === $agm ? 'selected' : '' }}>{{ $agm }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Suku Bangsa Pasangan (Opsional)</label>
                <input type="text" name="suku_bangsa_pasangan" value="{{ old('suku_bangsa_pasangan') }}" placeholder="Suku bangsa pasangan..."
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Pendidikan Terakhir Pasangan (Opsional)</label>
                <select name="pendidikan_terakhir_pasangan" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                    <option value="">-- Pilih Pendidikan Pasangan --</option>
                    @foreach(config('form_options.id.education_adult') as $edu)
                        <option value="{{ $edu }}" {{ old('pendidikan_terakhir_pasangan') === $edu ? 'selected' : '' }}>{{ $edu }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Pekerjaan Pasangan (Opsional)</label>
                <input type="text" name="pekerjaan_pasangan" value="{{ old('pekerjaan_pasangan') }}" placeholder="Contoh: Business Analyst"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Bagi Pasangan, Pernikahan Ini Adalah Ke- (Opsional)</label>
                <input type="text" name="pernikahan_pasangan_ke" value="{{ old('pernikahan_pasangan_ke') }}" placeholder="Contoh: 1"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Jumlah Anak yang Dimiliki Pasangan (Opsional)</label>
                <input type="text" name="jumlah_anak_pasangan" value="{{ old('jumlah_anak_pasangan') }}" placeholder="0"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>
        </div>
    </div>

    {{-- KARTU 4: DATA PRA NIKAH & KONDISI HUBUNGAN --}}
    <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
        <div class="bg-purple-deep/95 px-6 py-4 flex items-center justify-between">
            <h3 class="text-base font-semibold text-white">Data Pra Nikah &amp; Kondisi Hubungan</h3>
        </div>

        <div class="p-6 space-y-4">
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Tanggal Rencana Pernikahan (Opsional)</label>
                <input type="text" name="tanggal_rencana_pernikahan" value="{{ old('tanggal_rencana_pernikahan') }}" placeholder="Contoh: 15 Desember 2026"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Lama Waktu Berkenalan (Opsional)</label>
                <input type="text" name="lama_berkenalan" value="{{ old('lama_berkenalan') }}" placeholder="Contoh: 3 Tahun"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Lama Waktu Berpacaran (Opsional)</label>
                <input type="text" name="lama_berpacaran" value="{{ old('lama_berpacaran') }}" placeholder="Contoh: 2 Tahun"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Harapan terhadap Pernikahan (Opsional)</label>
                <textarea name="harapan_pernikahan" rows="3" placeholder="Harapan dan visi mengenai kehidupan rumah tangga nantinya..."
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('harapan_pernikahan') }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Hal yang Ingin Ditingkatkan dalam Hubungan (Opsional)</label>
                <textarea name="hal_ingin_ditingkatkan" rows="3" placeholder="Komunikasi, pengelolaan emosi, kesepakatan finansial, dll..."
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('hal_ingin_ditingkatkan') }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Kelebihan Peran Anda bagi Pasangan (Opsional)</label>
                <textarea name="kelebihan_peran" rows="3" placeholder="Kelebihan atau kontribusi positif Anda dalam hubungan..."
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('kelebihan_peran') }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Kekurangan Peran Anda bagi Pasangan (Opsional)</label>
                <textarea name="kekurangan_peran" rows="3" placeholder="Kekurangan atau kebiasaan diri yang perlu diperbaiki..."
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('kekurangan_peran') }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Keluhan atau Konflik dalam Hubungan yang Sering Muncul (Opsional)</label>
                <textarea name="keluhan_hubungan" rows="3" placeholder="Jika ada pola pertengkaran atau perbedaan prinsip..."
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('keluhan_hubungan') }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Riwayat Trauma Masa Lalu (Opsional)</label>
                <textarea name="riwayat_trauma" rows="3" placeholder="Kejadian masa lalu yang membekas..."
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('riwayat_trauma') }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Riwayat Kesehatan Medis (Opsional)</label>
                <textarea name="riwayat_kesehatan" rows="3" placeholder="Penyakit kronis atau riwayat operasi..."
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('riwayat_kesehatan') }}</textarea>
            </div>
        </div>
    </div>

    {{-- KARTU 5: LAIN-LAIN & PREFERENSI --}}
    @include('components.client-forms.partials.counseling-extras-card', [
        'counselorFieldName' => 'nama_konselor',
        'pernahLabel' => 'Apakah Anda Pernah Mengikuti Sesi Konseling Sebelumnya?',
        'kontakLabel' => 'Kontak Darurat yang Bisa Kami Hubungi Terkait dengan Kondisi Anda',
        'kontakPlaceholder' => 'Contoh: Bu Anita (Ibu) - 0812345678',
    ])

</div>
