                        <template x-if="selectedForm">
                            <div class="space-y-6">



                                {{-- ========================================================= --}}

                                {{-- VIEW DOSSIER: FORMULIR RIWAYAT HIDUP - INDUSTRI --}}
                                {{-- ========================================================= --}}
                                <template x-if="selectedForm.form_type === 'industri'">
                                    <div class="space-y-6">

                                        {{-- LEMBAR PERNYATAAN KEJUJURAN --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA]">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Lembar Pernyataan Kejujuran</span>
                                                </h4>
                                            </div>
                                            <div class="p-5 sm:p-6">
                                                <div class="space-y-4">
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Pernyataan</label>
                                                        <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex flex-col justify-center">
                                                            <div class="flex items-center gap-2 mt-1">
                                                            <svg class="w-4 h-4 text-emerald-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                                                            <span class="text-black text-sm font-medium whitespace-pre-wrap break-words" x-text="selectedForm.answers.consent_agree || 'Setuju'"></span>
                                                        </div>
                                                        <p class="text-xs text-slate-500 mt-1 leading-relaxed">"Semua keterangan yang saya berikan dalam Formulir Riwayat Hidup ini, saya buat dengan jujur dan sungguh-sungguh."</p>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Waktu Pengisian Form</label>
                                                        <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center justify-between gap-2 text-sm font-medium text-black">
                                                            <div x-text="formatFormSubmissionDate(selectedForm.created_at || selectedForm.consent_agreed_at)"></div>
                                                            <div x-text="formatFormSubmissionTime(selectedForm.created_at || selectedForm.consent_agreed_at)"></div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- DATA DIRI & POSISI PEKERJAAN --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Data Diri & Posisi Pekerjaan</span>
                                                </h4>
                                                <div class="flex items-center gap-2">
                                                    <button type="button" 
                                                            x-show="canEditClientDossier && editingFormCard !== 'industri_datadiri'" 
                                                            @click="startEditFormCard('industri_datadiri')"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold backdrop-blur-md transition shadow-xs cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                        <span>Ubah</span>
                                                    </button>
                                                    <template x-if="editingFormCard === 'industri_datadiri'">
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" 
                                                                    @click="cancelEditFormCard()"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep text-xs font-semibold border border-[#D9C2F0] transition shadow-xs cursor-pointer">
                                                                Batal
                                                            </button>
                                                            <button type="button" 
                                                                    @click="saveFormCard('industri_datadiri')"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold border border-white/30 transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                                <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan'"></span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="p-5 sm:p-6">
                                                <div class="space-y-4">
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Nama Lengkap & Gelar</label>
                                                        <div x-show="editingFormCard !== 'industri_datadiri'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.nama_lengkap || selectedForm.client_name || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'industri_datadiri'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.nama_lengkap" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Posisi yang Dituju</label>
                                                        <div x-show="editingFormCard !== 'industri_datadiri'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.posisi_dituju || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'industri_datadiri'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.posisi_dituju" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Pekerjaan Saat Ini</label>
                                                        <div x-show="editingFormCard !== 'industri_datadiri'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.pekerjaan_saat_ini || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'industri_datadiri'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.pekerjaan_saat_ini" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <template x-if="selectedForm.answers.nama_perusahaan">
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">Nama Perusahaan</label>
                                                            <div x-show="editingFormCard !== 'industri_datadiri'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                                <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.nama_perusahaan"></span>
                                                            </div>
                                                        <div x-show="editingFormCard === 'industri_datadiri'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.nama_perusahaan" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                        </div>
                                                    </template>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Jenis Kelamin</label>
                                                        <div x-show="editingFormCard !== 'industri_datadiri'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.jenis_kelamin || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'industri_datadiri'" x-cloak>
                                                            <select x-model="editFormAnswers.jenis_kelamin" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
    <option value="">-- Pilih Jenis Kelamin --</option>
    <option value="Laki-Laki">Laki-Laki</option>
    <option value="Perempuan">Perempuan</option>
</select>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Tempat, Tanggal Lahir</label>
                                                        <div x-show="editingFormCard !== 'industri_datadiri'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="formatBirthPlaceDate(selectedForm.answers.tempat_lahir, selectedForm.answers.tanggal_lahir, selectedForm.answers.tempat_tanggal_lahir)"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'industri_datadiri'" x-cloak>
                                                            <div class="grid grid-cols-2 gap-2">
    <input type="text" x-model="editFormAnswers.tempat_lahir" placeholder="Kota Kelahiran" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
    <input type="date" x-model="editFormAnswers.tanggal_lahir" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
</div>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Urutan Kelahiran</label>
                                                        <div x-show="editingFormCard !== 'industri_datadiri'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.urutan_kelahiran || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'industri_datadiri'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.urutan_kelahiran" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">No. Telepon</label>
                                                        <div x-show="editingFormCard !== 'industri_datadiri'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.phone || selectedForm.client_phone || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'industri_datadiri'" x-cloak>
                                                            <input type="tel" x-model="editFormAnswers.phone" inputmode="numeric" pattern="[0-9]*" title="Hanya boleh diisi angka (0-9)" @input="editFormAnswers.phone = $el.value.replace(/[^0-9]/g, ''); $el.value = editFormAnswers.phone" @keydown="if (!/[0-9]/.test($event.key) && !['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab', 'Home', 'End', 'Enter'].includes($event.key) && !$event.ctrlKey && !$event.metaKey) $event.preventDefault()" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Alamat Email</label>
                                                        <div x-show="editingFormCard !== 'industri_datadiri'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.email || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'industri_datadiri'" x-cloak>
                                                            <input type="email" x-model="editFormAnswers.email" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Agama / Kepercayaan</label>
                                                        <div x-show="editingFormCard !== 'industri_datadiri'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.agama || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'industri_datadiri'" x-cloak>
                                                            <select x-model="editFormAnswers.agama" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                <option value="">-- Pilih Agama --</option>
                                                                @foreach(config('form_options.id.religion') as $opt)
                                                                    <option value="{{ $opt }}">{{ $opt }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Suku Bangsa</label>
                                                        <div x-show="editingFormCard !== 'industri_datadiri'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.suku_bangsa || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'industri_datadiri'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.suku_bangsa" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Status Perkawinan</label>
                                                        <div x-show="editingFormCard !== 'industri_datadiri'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.status_perkawinan || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'industri_datadiri'" x-cloak>
                                                            <select x-model="editFormAnswers.status_perkawinan" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                <option value="">-- Pilih Status Perkawinan --</option>
                                                                @foreach(config('form_options.id.marital_status') as $opt)
                                                                    <option value="{{ $opt }}">{{ $opt }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Pendidikan Terakhir</label>
                                                        <div x-show="editingFormCard !== 'industri_datadiri'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.pendidikan_terakhir || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'industri_datadiri'" x-cloak>
                                                            <select x-model="editFormAnswers.pendidikan_terakhir" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                <option value="">-- Pilih Pendidikan --</option>
                                                                @foreach(config('form_options.id.education_industri') as $opt)
                                                                    <option value="{{ $opt }}">{{ $opt }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Asal Kota</label>
                                                        <div x-show="editingFormCard !== 'industri_datadiri'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.asal_kota || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'industri_datadiri'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.asal_kota" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Alamat Tinggal Sekarang</label>
                                                        <div x-show="editingFormCard !== 'industri_datadiri'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.alamat_sekarang || selectedForm.answers.alamat || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'industri_datadiri'" x-cloak>
                                                            <textarea x-model="editFormAnswers.alamat_sekarang" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                </div>
                                            <div x-show="editingFormCard === 'industri_datadiri'" x-cloak class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                                                    <button type="button" 
                                                            @click="cancelEditFormCard()"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs transition cursor-pointer shadow-xs">
                                                        Batal
                                                    </button>
                                                    <button type="button" 
                                                            @click="saveFormCard('industri_datadiri')"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                        <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- KUISIONER SINGKAT --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Kuisioner Singkat</span>
                                                </h4>
                                                <div class="flex items-center gap-2">
                                                    <button type="button" 
                                                            x-show="canEditClientDossier && editingFormCard !== 'industri_pss10'" 
                                                            @click="startEditFormCard('industri_pss10')"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold backdrop-blur-md transition shadow-xs cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                        <span>Ubah</span>
                                                    </button>
                                                    <template x-if="editingFormCard === 'industri_pss10'">
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" 
                                                                    @click="cancelEditFormCard()"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep text-xs font-semibold border border-[#D9C2F0] transition shadow-xs cursor-pointer">
                                                                Batal
                                                            </button>
                                                            <button type="button" 
                                                                    @click="saveFormCard('industri_pss10')"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold border border-white/30 transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                                <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan'"></span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-4">
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Keterangan Skala Nilai (0 - 4)</label>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                        <span class="text-black text-sm font-medium block ">0 = Tidak Pernah | 1 = Hampir Tidak Pernah | 2 = Kadang-kadang | 3 = Cukup Sering | 4 = Sangat Sering</span>
                                                    </div>
                                                </div>

                                                @php
                                                $pssLabels = [
                                                    1 => '1. Kecewa karena sesuatu terjadi tak terduga',
                                                    2 => '2. Tidak mampu mengendalikan hal penting dalam hidup',
                                                    3 => '3. Merasa gelisah dan stres',
                                                    4 => '4. Percaya diri selesaikan masalah pribadi',
                                                    5 => '5. Segala sesuatu berjalan sesuai keinginan',
                                                    6 => '6. Tidak bisa atasi hal yang harus dilakukan',
                                                    7 => '7. Mampu kendalikan hal menjengkelkan',
                                                    8 => '8. Merasa mampu mengendalikan permasalahan',
                                                    9 => '9. Marah karena hal di luar kendali',
                                                    10 => '10. Tidak mampu selesaikan masalah menumpuk',
                                                ];
                                                @endphp

                                                @foreach($pssLabels as $pssNum => $pssText)
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">{{ $pssText }}</label>
                                                    <div x-show="editingFormCard !== 'industri_pss10'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                        <span class="text-black text-sm font-medium block "
                                                          x-text="selectedForm.answers.pss_{{ $pssNum }} !== undefined && selectedForm.answers.pss_{{ $pssNum }} !== null && selectedForm.answers.pss_{{ $pssNum }} !== '' ? selectedForm.answers.pss_{{ $pssNum }} : '-'"></span>
                                                    </div>
                                                        <div x-show="editingFormCard === 'industri_pss10'" x-cloak>
                                                            @include('clients.partials.dossier-edit-radio', [
                                                                'model' => "editFormAnswers['pss_" . $pssNum . "']",
                                                                'name' => 'dossier_industri_pss_' . $pssNum,
                                                                'gridClass' => 'grid-cols-2 sm:grid-cols-5',
                                                                'options' => [
                                                                    ['value' => '0', 'label' => '0', 'sub' => 'Tidak Pernah'],
                                                                    ['value' => '1', 'label' => '1', 'sub' => 'Hampir Tidak Pernah'],
                                                                    ['value' => '2', 'label' => '2', 'sub' => 'Kadang-kadang'],
                                                                    ['value' => '3', 'label' => '3', 'sub' => 'Cukup Sering'],
                                                                    ['value' => '4', 'label' => '4', 'sub' => 'Sangat Sering'],
                                                                ],
                                                            ])
                                                        </div>
                                                </div>
                                                @endforeach
                                            <div x-show="editingFormCard === 'industri_pss10'" x-cloak class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                                                    <button type="button" 
                                                            @click="cancelEditFormCard()"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs transition cursor-pointer shadow-xs">
                                                        Batal
                                                    </button>
                                                    <button type="button" 
                                                            @click="saveFormCard('industri_pss10')"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                        <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- SUSUNAN ANGGOTA KELUARGA --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Susunan Anggota Keluarga</span>
                                                </h4>
                                                <div class="flex items-center gap-2">
                                                    <button type="button" 
                                                            x-show="canEditClientDossier && editingFormCard !== 'industri_keluarga'" 
                                                            @click="startEditFormCard('industri_keluarga')"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold backdrop-blur-md transition shadow-xs cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                        <span>Ubah</span>
                                                    </button>
                                                    <template x-if="editingFormCard === 'industri_keluarga'">
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" 
                                                                    @click="cancelEditFormCard()"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep text-xs font-semibold border border-[#D9C2F0] transition shadow-xs cursor-pointer">
                                                                Batal
                                                            </button>
                                                            <button type="button" 
                                                                    @click="saveFormCard('industri_keluarga')"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold border border-white/30 transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                                <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan'"></span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-6">

                                                {{-- Profil Ayah --}}
                                                <div class="space-y-4">
                                                    <span class="text-sm font-bold text-slate-700 uppercase tracking-wider block">Profil Ayah</span>
                                                    <div class="space-y-4">
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">Nama Ayah</label>
                                                            <div x-show="editingFormCard !== 'industri_keluarga'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                                <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.ayah_nama || '-'"></span>
                                                            </div>
                                                            <div x-show="editingFormCard === 'industri_keluarga'" x-cloak>
                                                                <input type="text" x-model="editFormAnswers.ayah_nama" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">Jenis Kelamin Ayah</label>
                                                            <div x-show="editingFormCard !== 'industri_keluarga'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                                <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.ayah_jenis_kelamin || '-'"></span>
                                                            </div>
                                                            <div x-show="editingFormCard === 'industri_keluarga'" x-cloak>
                                                                <select x-model="editFormAnswers.ayah_jenis_kelamin" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                    <option value="">-- Pilih Jenis Kelamin --</option>
                                                                    <option value="Laki-Laki">Laki-Laki</option>
                                                                    <option value="Perempuan">Perempuan</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">Usia Ayah</label>
                                                            <div x-show="editingFormCard !== 'industri_keluarga'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                                <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.ayah_usia || '-'"></span>
                                                            </div>
                                                            <div x-show="editingFormCard === 'industri_keluarga'" x-cloak>
                                                                <input type="text" x-model="editFormAnswers.ayah_usia" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">Pendidikan Ayah</label>
                                                            <div x-show="editingFormCard !== 'industri_keluarga'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                                <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.ayah_pendidikan || '-'"></span>
                                                            </div>
                                                            <div x-show="editingFormCard === 'industri_keluarga'" x-cloak>
                                                                <select x-model="editFormAnswers.ayah_pendidikan" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                    <option value="">-- Pilih Pendidikan --</option>
                                                                    @foreach(config('form_options.id.education_adult') as $opt)
                                                                        <option value="{{ $opt }}">{{ $opt }}</option>
                                                                    @endforeach
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">Pekerjaan Ayah</label>
                                                            <div x-show="editingFormCard !== 'industri_keluarga'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                                <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.ayah_pekerjaan || '-'"></span>
                                                            </div>
                                                            <div x-show="editingFormCard === 'industri_keluarga'" x-cloak>
                                                                <input type="text" x-model="editFormAnswers.ayah_pekerjaan" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                {{-- Profil Ibu --}}
                                                <div class="space-y-4 pt-4 border-t border-[#F3EAFB]">
                                                    <span class="text-sm font-bold text-slate-700 uppercase tracking-wider block">Profil Ibu</span>
                                                    <div class="space-y-4">
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">Nama Ibu</label>
                                                            <div x-show="editingFormCard !== 'industri_keluarga'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                                <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.ibu_nama || '-'"></span>
                                                            </div>
                                                            <div x-show="editingFormCard === 'industri_keluarga'" x-cloak>
                                                                <input type="text" x-model="editFormAnswers.ibu_nama" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">Jenis Kelamin Ibu</label>
                                                            <div x-show="editingFormCard !== 'industri_keluarga'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                                <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.ibu_jenis_kelamin || '-'"></span>
                                                            </div>
                                                            <div x-show="editingFormCard === 'industri_keluarga'" x-cloak>
                                                                <select x-model="editFormAnswers.ibu_jenis_kelamin" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                    <option value="">-- Pilih Jenis Kelamin --</option>
                                                                    <option value="Laki-Laki">Laki-Laki</option>
                                                                    <option value="Perempuan">Perempuan</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">Usia Ibu</label>
                                                            <div x-show="editingFormCard !== 'industri_keluarga'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                                <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.ibu_usia || '-'"></span>
                                                            </div>
                                                            <div x-show="editingFormCard === 'industri_keluarga'" x-cloak>
                                                                <input type="text" x-model="editFormAnswers.ibu_usia" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">Pendidikan Ibu</label>
                                                            <div x-show="editingFormCard !== 'industri_keluarga'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                                <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.ibu_pendidikan || '-'"></span>
                                                            </div>
                                                            <div x-show="editingFormCard === 'industri_keluarga'" x-cloak>
                                                                <select x-model="editFormAnswers.ibu_pendidikan" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                    <option value="">-- Pilih Pendidikan --</option>
                                                                    @foreach(config('form_options.id.education_adult') as $opt)
                                                                        <option value="{{ $opt }}">{{ $opt }}</option>
                                                                    @endforeach
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">Pekerjaan Ibu</label>
                                                            <div x-show="editingFormCard !== 'industri_keluarga'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                                <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.ibu_pekerjaan || '-'"></span>
                                                            </div>
                                                            <div x-show="editingFormCard === 'industri_keluarga'" x-cloak>
                                                                <input type="text" x-model="editFormAnswers.ibu_pekerjaan" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                {{-- Profil Pasangan (jika ada) --}}
                                                <template x-if="selectedForm.answers.pasangan_nama || editingFormCard === 'industri_keluarga'">
                                                    <div class="space-y-4 pt-4 border-t border-[#F3EAFB]">
                                                        <span class="text-sm font-bold text-slate-700 uppercase tracking-wider block">Profil Suami / Istri</span>
                                                        <div class="space-y-4">
                                                            <div>
                                                                <label class="block text-xs font-medium text-slate-500 mb-1">Nama Suami / Istri</label>
                                                                <div x-show="editingFormCard !== 'industri_keluarga'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                                    <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.pasangan_nama || '-'"></span>
                                                                </div>
                                                                <div x-show="editingFormCard === 'industri_keluarga'" x-cloak>
                                                                    <input type="text" x-model="editFormAnswers.pasangan_nama" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <label class="block text-xs font-medium text-slate-500 mb-1">Jenis Kelamin Suami / Istri</label>
                                                                <div x-show="editingFormCard !== 'industri_keluarga'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                                    <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.pasangan_jenis_kelamin || '-'"></span>
                                                                </div>
                                                                <div x-show="editingFormCard === 'industri_keluarga'" x-cloak>
                                                                    <select x-model="editFormAnswers.pasangan_jenis_kelamin" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                        <option value="">-- Pilih Jenis Kelamin --</option>
                                                                        <option value="Laki-Laki">Laki-Laki</option>
                                                                        <option value="Perempuan">Perempuan</option>
                                                                    </select>
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <label class="block text-xs font-medium text-slate-500 mb-1">Usia Suami / Istri</label>
                                                                <div x-show="editingFormCard !== 'industri_keluarga'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                                    <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.pasangan_usia || '-'"></span>
                                                                </div>
                                                                <div x-show="editingFormCard === 'industri_keluarga'" x-cloak>
                                                                    <input type="text" x-model="editFormAnswers.pasangan_usia" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <label class="block text-xs font-medium text-slate-500 mb-1">Pendidikan Suami / Istri</label>
                                                                <div x-show="editingFormCard !== 'industri_keluarga'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                                    <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.pasangan_pendidikan || '-'"></span>
                                                                </div>
                                                                <div x-show="editingFormCard === 'industri_keluarga'" x-cloak>
                                                                    <select x-model="editFormAnswers.pasangan_pendidikan" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                        <option value="">-- Pilih Pendidikan --</option>
                                                                        @foreach(config('form_options.id.education_adult') as $opt)
                                                                            <option value="{{ $opt }}">{{ $opt }}</option>
                                                                        @endforeach
                                                                    </select>
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <label class="block text-xs font-medium text-slate-500 mb-1">Pekerjaan Suami / Istri</label>
                                                                <div x-show="editingFormCard !== 'industri_keluarga'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                                    <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.pasangan_pekerjaan || '-'"></span>
                                                                </div>
                                                                <div x-show="editingFormCard === 'industri_keluarga'" x-cloak>
                                                                    <input type="text" x-model="editFormAnswers.pasangan_pekerjaan" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </template>

                                                {{-- Saudara Kandung --}}
                                                <template x-if="selectedForm.answers.saudara_1_nama">
                                                    <div class="space-y-4 pt-4 border-t border-[#F3EAFB]">
                                                        <span class="text-sm font-bold text-slate-700 uppercase tracking-wider block">Saudara Kandung</span>
                                                        <div class="space-y-4">
                                                            @foreach(range(1, 5) as $sdrNum)
                                                            <template x-if="selectedForm.answers.saudara_{{ $sdrNum }}_nama">
                                                                <div class="p-4 sm:p-5 bg-slate-50 rounded-xl border border-slate-100 space-y-3">
                                                                    <div>
                                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Nama Saudara {{ $sdrNum }}</label>
                                                                        <div x-show="editingFormCard !== 'industri_keluarga'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.saudara_{{ $sdrNum }}_nama"></span>
                                                                        </div>
                                                                        <div x-show="editingFormCard === 'industri_keluarga'" x-cloak>
                                                                            <input type="text" x-model="editFormAnswers['saudara_{{ $sdrNum }}_nama']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                        </div>
                                                                    </div>
                                                                    <div>
                                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Usia & Jenis Kelamin</label>
                                                                        <div x-show="editingFormCard !== 'industri_keluarga'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="(selectedForm.answers.saudara_{{ $sdrNum }}_usia || '-') + ' | ' + (selectedForm.answers.saudara_{{ $sdrNum }}_jenis_kelamin || '-')"></span>
                                                                        </div>
                                                                        <div x-show="editingFormCard === 'industri_keluarga'" x-cloak class="grid grid-cols-2 gap-2">
                                                                            <input type="text" x-model="editFormAnswers['saudara_{{ $sdrNum }}_usia']" placeholder="Usia" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                            <select x-model="editFormAnswers['saudara_{{ $sdrNum }}_jenis_kelamin']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                                <option value="">-- Pilih Jenis Kelamin --</option>
                                                                                <option value="Laki-Laki">Laki-Laki</option>
                                                                                <option value="Perempuan">Perempuan</option>
                                                                            </select>
                                                                        </div>
                                                                    </div>
                                                                    <div>
                                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Pendidikan</label>
                                                                        <div x-show="editingFormCard !== 'industri_keluarga'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.saudara_{{ $sdrNum }}_pendidikan || '-'"></span>
                                                                        </div>
                                                                        <div x-show="editingFormCard === 'industri_keluarga'" x-cloak>
                                                                            <select x-model="editFormAnswers['saudara_{{ $sdrNum }}_pendidikan']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                                <option value="">-- Pilih Pendidikan --</option>
                                                                                @foreach(config('form_options.id.education_child') as $opt)
                                                                                    <option value="{{ $opt }}">{{ $opt }}</option>
                                                                                @endforeach
                                                                            </select>
                                                                        </div>
                                                                    </div>
                                                                    <div>
                                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Pekerjaan</label>
                                                                        <div x-show="editingFormCard !== 'industri_keluarga'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.saudara_{{ $sdrNum }}_pekerjaan || '-'"></span>
                                                                        </div>
                                                                        <div x-show="editingFormCard === 'industri_keluarga'" x-cloak>
                                                                            <input type="text" x-model="editFormAnswers['saudara_{{ $sdrNum }}_pekerjaan']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </template>
                                                            @endforeach
                                                        </div>
                                                    </div>
                                                </template>

                                                {{-- Anak --}}
                                                <template x-if="selectedForm.answers.anak_1_nama">
                                                    <div class="space-y-4 pt-4 border-t border-[#F3EAFB]">
                                                        <span class="text-sm font-bold text-slate-700 uppercase tracking-wider block">Anak</span>
                                                        <div class="space-y-4">
                                                            @foreach(range(1, 5) as $ankNum)
                                                            <template x-if="selectedForm.answers.anak_{{ $ankNum }}_nama">
                                                                <div class="p-4 sm:p-5 bg-slate-50 rounded-xl border border-slate-100 space-y-3">
                                                                    <div>
                                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Nama Anak {{ $ankNum }}</label>
                                                                        <div x-show="editingFormCard !== 'industri_keluarga'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.anak_{{ $ankNum }}_nama"></span>
                                                                        </div>
                                                                        <div x-show="editingFormCard === 'industri_keluarga'" x-cloak>
                                                                            <input type="text" x-model="editFormAnswers['anak_{{ $ankNum }}_nama']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                        </div>
                                                                    </div>
                                                                    <div>
                                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Usia & Jenis Kelamin</label>
                                                                        <div x-show="editingFormCard !== 'industri_keluarga'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="(selectedForm.answers.anak_{{ $ankNum }}_usia || '-') + ' | ' + (selectedForm.answers.anak_{{ $ankNum }}_jenis_kelamin || '-')"></span>
                                                                        </div>
                                                                        <div x-show="editingFormCard === 'industri_keluarga'" x-cloak class="grid grid-cols-2 gap-2">
                                                                            <input type="text" x-model="editFormAnswers['anak_{{ $ankNum }}_usia']" placeholder="Usia" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                            <select x-model="editFormAnswers['anak_{{ $ankNum }}_jenis_kelamin']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                                <option value="">-- Pilih Jenis Kelamin --</option>
                                                                                <option value="Laki-Laki">Laki-Laki</option>
                                                                                <option value="Perempuan">Perempuan</option>
                                                                            </select>
                                                                        </div>
                                                                    </div>
                                                                    <div>
                                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Pendidikan</label>
                                                                        <div x-show="editingFormCard !== 'industri_keluarga'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.anak_{{ $ankNum }}_pendidikan || '-'"></span>
                                                                        </div>
                                                                        <div x-show="editingFormCard === 'industri_keluarga'" x-cloak>
                                                                            <select x-model="editFormAnswers['anak_{{ $ankNum }}_pendidikan']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                                <option value="">-- Pilih Pendidikan --</option>
                                                                                @foreach(config('form_options.id.education_child') as $opt)
                                                                                    <option value="{{ $opt }}">{{ $opt }}</option>
                                                                                @endforeach
                                                                            </select>
                                                                        </div>
                                                                    </div>
                                                                    <div>
                                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Pekerjaan</label>
                                                                        <div x-show="editingFormCard !== 'industri_keluarga'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.anak_{{ $ankNum }}_pekerjaan || '-'"></span>
                                                                        </div>
                                                                        <div x-show="editingFormCard === 'industri_keluarga'" x-cloak>
                                                                            <input type="text" x-model="editFormAnswers['anak_{{ $ankNum }}_pekerjaan']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </template>
                                                            @endforeach
                                                        </div>
                                                    </div>
                                                </template>

                                            <div x-show="editingFormCard === 'industri_keluarga'" x-cloak class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                                                    <button type="button" 
                                                            @click="cancelEditFormCard()"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs transition cursor-pointer shadow-xs">
                                                        Batal
                                                    </button>
                                                    <button type="button" 
                                                            @click="saveFormCard('industri_keluarga')"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                        <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- RIWAYAT PENDIDIKAN FORMAL --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Riwayat Pendidikan Formal</span>
                                                </h4>
                                                <div class="flex items-center gap-2">
                                                    <button type="button" 
                                                            x-show="canEditClientDossier && editingFormCard !== 'industri_pendidikan'" 
                                                            @click="startEditFormCard('industri_pendidikan')"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold backdrop-blur-md transition shadow-xs cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                        <span>Ubah</span>
                                                    </button>
                                                    <template x-if="editingFormCard === 'industri_pendidikan'">
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" 
                                                                    @click="cancelEditFormCard()"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep text-xs font-semibold border border-[#D9C2F0] transition shadow-xs cursor-pointer">
                                                                Batal
                                                            </button>
                                                            <button type="button" 
                                                                    @click="saveFormCard('industri_pendidikan')"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold border border-white/30 transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                                <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan'"></span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-4">

                                                {{-- Card Khusus IPK Terakhir --}}
                                                <template x-if="selectedForm.answers.ipk_terakhir">
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">IPK Terakhir</label>
                                                        <div x-show="editingFormCard !== 'industri_pendidikan'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.ipk_terakhir"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'industri_pendidikan'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.ipk_terakhir" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                </template>

                                                @php
                                                $eduLabels = [
                                                    1 => 'Sekolah Dasar (SD)',
                                                    2 => 'Sekolah Menengah Pertama (SMP)',
                                                    3 => 'Sekolah Menengah Atas / Kejuruan (SMA/SMK)',
                                                    4 => 'Akademi / Diploma (D3/D4)',
                                                    5 => 'Universitas / Sarjana / Pascasarjana (S1/S2/S3)',
                                                ];
                                                @endphp

                                                @foreach(range(1, 5) as $eduNum)
                                                <template x-if="selectedForm.answers.nama_sekolah_{{ $eduNum }}">
                                                    <div class="p-4 sm:p-5 bg-slate-50 rounded-2xl border border-slate-100 space-y-3">
                                                        <div>
    <label class="block text-xs font-medium text-slate-500 mb-1">Jenjang / Tingkat</label>
    <div class="px-3.5 py-2.5 bg-white rounded-xl border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black">
        <span class="text-black text-sm font-medium block ">{{ $eduLabels[$eduNum] ?? "Jenjang $eduNum" }}</span>
    </div>
</div>
                                                        <div>
    <label class="block text-xs font-medium text-slate-500 mb-1">Nama Sekolah / Institusi</label>
    <div x-show="editingFormCard !== 'industri_pendidikan'" class="px-3.5 py-2.5 bg-white rounded-xl border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black">
        <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.nama_sekolah_{{ $eduNum }}"></span>
    </div>
                                                        <div x-show="editingFormCard === 'industri_pendidikan'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers['nama_sekolah_{{ $eduNum }}']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
</div>
                                                        <div>
    <label class="block text-xs font-medium text-slate-500 mb-1">Periode Pendidikan</label>
    <div x-show="editingFormCard !== 'industri_pendidikan'" class="px-3.5 py-2.5 bg-white rounded-xl border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black">
        <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="(selectedForm.answers.tahun_masuk_sekolah_{{ $eduNum }} || '-') + ' - ' + (selectedForm.answers.tahun_keluar_sekolah_{{ $eduNum }} || '-')"></span>
    </div>
                                                        <div x-show="editingFormCard === 'industri_pendidikan'" x-cloak>
                                                            <div class="grid grid-cols-2 gap-2">
    <input type="text" x-model="editFormAnswers[\'tahun_masuk_sekolah_{{ $eduNum }}\']" placeholder="Tahun Masuk" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
    <input type="text" x-model="editFormAnswers[\'tahun_keluar_sekolah_{{ $eduNum }}\']" placeholder="Tahun Lulus" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
</div>
                                                        </div>
</div>
                                                        <div>
    <label class="block text-xs font-medium text-slate-500 mb-1">Jurusan / Program Studi</label>
    <div x-show="editingFormCard !== 'industri_pendidikan'" class="px-3.5 py-2.5 bg-white rounded-xl border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black">
        <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.keterangan_sekolah_{{ $eduNum }} || '-'"></span>
    </div>
                                                        <div x-show="editingFormCard === 'industri_pendidikan'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers['keterangan_sekolah_{{ $eduNum }}']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
</div>
                                                        <div>
    <label class="block text-xs font-medium text-slate-500 mb-1">Kota</label>
    <div x-show="editingFormCard !== 'industri_pendidikan'" class="px-3.5 py-2.5 bg-white rounded-xl border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black">
        <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.kota_sekolah_{{ $eduNum }} || '-'"></span>
    </div>
                                                        <div x-show="editingFormCard === 'industri_pendidikan'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers['kota_sekolah_{{ $eduNum }}']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
</div>
                                                    </div>
                                                </template>
                                                @endforeach

                                                <template x-if="!selectedForm.answers.nama_sekolah_1 && !selectedForm.answers.nama_sekolah_2 && !selectedForm.answers.nama_sekolah_3 && !selectedForm.answers.nama_sekolah_4 && !selectedForm.answers.nama_sekolah_5">
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Pendidikan Formal</label>
                                                        <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block ">-</span>
                                                        </div>
                                                    </div>
                                                </template>
                                            <div x-show="editingFormCard === 'industri_pendidikan'" x-cloak class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                                                    <button type="button" 
                                                            @click="cancelEditFormCard()"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs transition cursor-pointer shadow-xs">
                                                        Batal
                                                    </button>
                                                    <button type="button" 
                                                            @click="saveFormCard('industri_pendidikan')"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                        <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- PENDIDIKAN NON FORMAL / KURSUS --}}
                                        <template x-if="selectedForm.answers.jenis_kursus_1 || selectedForm.answers.jenis_kursus_2 || selectedForm.answers.jenis_kursus_3">
                                            <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                                <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Pendidikan Non Formal / Kursus</span>
                                                </h4>
                                                <div class="flex items-center gap-2">
                                                    <button type="button" 
                                                            x-show="canEditClientDossier && editingFormCard !== 'industri_nonformal'" 
                                                            @click="startEditFormCard('industri_nonformal')"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold backdrop-blur-md transition shadow-xs cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                        <span>Ubah</span>
                                                    </button>
                                                    <template x-if="editingFormCard === 'industri_nonformal'">
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" 
                                                                    @click="cancelEditFormCard()"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep text-xs font-semibold border border-[#D9C2F0] transition shadow-xs cursor-pointer">
                                                                Batal
                                                            </button>
                                                            <button type="button" 
                                                                    @click="saveFormCard('industri_nonformal')"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold border border-white/30 transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                                <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan'"></span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                                <div class="p-5 sm:p-6 space-y-4">
                                                    @foreach(range(1, 3) as $krsNum)
                                                    <template x-if="selectedForm.answers.jenis_kursus_{{ $krsNum }}">
                                                        <div class="p-4 sm:p-5 bg-slate-50 rounded-2xl border border-slate-100 space-y-3">
                                                            <div>
    <label class="block text-xs font-medium text-slate-500 mb-1">Jenis Kursus / Pelatihan {{ $krsNum }}</label>
    <div x-show="editingFormCard !== 'industri_nonformal'" class="px-3.5 py-2.5 bg-white rounded-xl border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black">
        <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.jenis_kursus_{{ $krsNum }}"></span>
    </div>
                                                        <div x-show="editingFormCard === 'industri_nonformal'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers['jenis_kursus_{{ $krsNum }}']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
</div>
                                                            <div>
    <label class="block text-xs font-medium text-slate-500 mb-1">Tempat Kursus</label>
    <div x-show="editingFormCard !== 'industri_nonformal'" class="px-3.5 py-2.5 bg-white rounded-xl border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black">
        <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.tempat_kursus_{{ $krsNum }} || '-'"></span>
    </div>
                                                        <div x-show="editingFormCard === 'industri_nonformal'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers['tempat_kursus_{{ $krsNum }}']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
</div>
                                                            <div>
    <label class="block text-xs font-medium text-slate-500 mb-1">Lama / Durasi Kursus</label>
    <div x-show="editingFormCard !== 'industri_nonformal'" class="px-3.5 py-2.5 bg-white rounded-xl border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black">
        <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.lama_kursus_{{ $krsNum }} || '-'"></span>
    </div>
                                                        <div x-show="editingFormCard === 'industri_nonformal'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers['lama_kursus_{{ $krsNum }}']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
</div>
                                                        </div>
                                                    </template>
                                                    @endforeach
                                                <div x-show="editingFormCard === 'industri_nonformal'" x-cloak class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                                                    <button type="button" 
                                                            @click="cancelEditFormCard()"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs transition cursor-pointer shadow-xs">
                                                        Batal
                                                    </button>
                                                    <button type="button" 
                                                            @click="saveFormCard('industri_nonformal')"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                        <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                            </div>
                                        </template>

                                        {{-- RIWAYAT PEKERJAAN --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Riwayat Pekerjaan</span>
                                                </h4>
                                                <div class="flex items-center gap-2">
                                                    <button type="button" 
                                                            x-show="canEditClientDossier && editingFormCard !== 'industri_pekerjaan'" 
                                                            @click="startEditFormCard('industri_pekerjaan')"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold backdrop-blur-md transition shadow-xs cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                        <span>Ubah</span>
                                                    </button>
                                                    <template x-if="editingFormCard === 'industri_pekerjaan'">
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" 
                                                                    @click="cancelEditFormCard()"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep text-xs font-semibold border border-[#D9C2F0] transition shadow-xs cursor-pointer">
                                                                Batal
                                                            </button>
                                                            <button type="button" 
                                                                    @click="saveFormCard('industri_pekerjaan')"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold border border-white/30 transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                                <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan'"></span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-4">
                                                {{-- Ekspektasi Gaji & Tunjangan --}}
                                                <template x-if="selectedForm.answers.ekspektasi_gaji_tunjangan">
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Ekspektasi Gaji & Tunjangan</label>
                                                        <div x-show="editingFormCard !== 'industri_pekerjaan'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.ekspektasi_gaji_tunjangan"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'industri_pekerjaan'" x-cloak>
                                                            <textarea x-model="editFormAnswers.ekspektasi_gaji_tunjangan" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                </template>

                                                @foreach(range(1, 5) as $jobNum)
                                                <template x-if="selectedForm.answers.instansi_{{ $jobNum }}_nama">
                                                    <div class="p-4 sm:p-5 bg-slate-50 rounded-2xl border border-slate-100 space-y-3">
                                                        <div>
    <label class="block text-xs font-medium text-slate-500 mb-1">Nama Perusahaan / Instansi</label>
    <div x-show="editingFormCard !== 'industri_pekerjaan'" class="px-3.5 py-2.5 bg-white rounded-xl border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black">
        <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.instansi_{{ $jobNum }}_nama"></span>
    </div>
                                                        <div x-show="editingFormCard === 'industri_pekerjaan'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers['instansi_{{ $jobNum }}_nama']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
</div>
                                                        <div>
    <label class="block text-xs font-medium text-slate-500 mb-1">Jabatan / Posisi</label>
    <div x-show="editingFormCard !== 'industri_pekerjaan'" class="px-3.5 py-2.5 bg-white rounded-xl border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black">
        <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.instansi_{{ $jobNum }}_jabatan || '-'"></span>
    </div>
                                                        <div x-show="editingFormCard === 'industri_pekerjaan'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers['instansi_{{ $jobNum }}_jabatan']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
</div>
                                                        <div>
    <label class="block text-xs font-medium text-slate-500 mb-1">Periode Masa Kerja</label>
    <div x-show="editingFormCard !== 'industri_pekerjaan'" class="px-3.5 py-2.5 bg-white rounded-xl border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black">
        <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="(selectedForm.answers.instansi_{{ $jobNum }}_tahun_masuk || '-') + ' - ' + (selectedForm.answers.instansi_{{ $jobNum }}_tahun_keluar || '-')"></span>
    </div>
                                                        <div x-show="editingFormCard === 'industri_pekerjaan'" x-cloak>
                                                            <div class="grid grid-cols-2 gap-2">
    <input type="text" x-model="editFormAnswers['instansi_{{ $jobNum }}_tahun_masuk']" placeholder="Tahun Masuk" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
    <input type="text" x-model="editFormAnswers['instansi_{{ $jobNum }}_tahun_keluar']" placeholder="Tahun Selesai" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
</div>
                                                        </div>
</div>
                                                        <div>
    <label class="block text-xs font-medium text-slate-500 mb-1">Gaji Terakhir</label>
    <div x-show="editingFormCard !== 'industri_pekerjaan'" class="px-3.5 py-2.5 bg-white rounded-xl border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black">
        <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.instansi_{{ $jobNum }}_gaji || '-'"></span>
    </div>
                                                        <div x-show="editingFormCard === 'industri_pekerjaan'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers['instansi_{{ $jobNum }}_gaji']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
</div>
                                                        <div>
    <label class="block text-xs font-medium text-slate-500 mb-1">Alasan Berhenti</label>
    <div x-show="editingFormCard !== 'industri_pekerjaan'" class="px-3.5 py-2.5 bg-white rounded-xl border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black">
        <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.instansi_{{ $jobNum }}_alasan_berhenti || '-'"></span>
    </div>
                                                        <div x-show="editingFormCard === 'industri_pekerjaan'" x-cloak>
                                                            <textarea x-model="editFormAnswers['instansi_{{ $jobNum }}_alasan_berhenti']" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
</div>
                                                        <template x-if="selectedForm.answers.instansi_{{ $jobNum }}_tugas">
                                                            <div>
    <label class="block text-xs font-medium text-slate-500 mb-1">Uraian Tugas / Tanggung Jawab</label>
    <div x-show="editingFormCard !== 'industri_pekerjaan'" class="px-3.5 py-2.5 bg-white rounded-xl border border-slate-200 min-h-[42px] text-sm font-medium text-black leading-relaxed">
        <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.instansi_{{ $jobNum }}_tugas"></p>
    </div>
                                                        <div x-show="editingFormCard === 'industri_pekerjaan'" x-cloak>
                                                            <textarea x-model="editFormAnswers['instansi_{{ $jobNum }}_tugas']" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
</div>
                                                        </template>
                                                    </div>
                                                </template>
                                                @endforeach

                                                <template x-if="!selectedForm.answers.instansi_1_nama && !selectedForm.answers.instansi_2_nama && !selectedForm.answers.instansi_3_nama && !selectedForm.answers.instansi_4_nama && !selectedForm.answers.instansi_5_nama">
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Riwayat Pekerjaan</label>
                                                        <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block ">-</span>
                                                        </div>
                                                    </div>
                                                </template>
                                            <div x-show="editingFormCard === 'industri_pekerjaan'" x-cloak class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                                                    <button type="button" 
                                                            @click="cancelEditFormCard()"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs transition cursor-pointer shadow-xs">
                                                        Batal
                                                    </button>
                                                    <button type="button" 
                                                            @click="saveFormCard('industri_pekerjaan')"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                        <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- PENGALAMAN ORGANISASI --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Pengalaman Organisasi</span>
                                                </h4>
                                                <div class="flex items-center gap-2">
                                                    <button type="button" 
                                                            x-show="canEditClientDossier && editingFormCard !== 'industri_organisasi'" 
                                                            @click="startEditFormCard('industri_organisasi')"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold backdrop-blur-md transition shadow-xs cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                        <span>Ubah</span>
                                                    </button>
                                                    <template x-if="editingFormCard === 'industri_organisasi'">
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" 
                                                                    @click="cancelEditFormCard()"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep text-xs font-semibold border border-[#D9C2F0] transition shadow-xs cursor-pointer">
                                                                Batal
                                                            </button>
                                                            <button type="button" 
                                                                    @click="saveFormCard('industri_organisasi')"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold border border-white/30 transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                                <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan'"></span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-4">
                                                @foreach(range(1, 3) as $orgNum)
                                                <template x-if="selectedForm.answers.organisasi_{{ $orgNum }}_nama">
                                                    <div class="p-4 sm:p-5 bg-slate-50 rounded-2xl border border-slate-100 space-y-3">
                                                        <div>
    <label class="block text-xs font-medium text-slate-500 mb-1">Nama Organisasi {{ $orgNum }}</label>
    <div x-show="editingFormCard !== 'industri_organisasi'" class="px-3.5 py-2.5 bg-white rounded-xl border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black">
        <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.organisasi_{{ $orgNum }}_nama"></span>
    </div>
                                                        <div x-show="editingFormCard === 'industri_organisasi'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers['organisasi_{{ $orgNum }}_nama']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
</div>
                                                        <div>
    <label class="block text-xs font-medium text-slate-500 mb-1">Jabatan</label>
    <div x-show="editingFormCard !== 'industri_organisasi'" class="px-3.5 py-2.5 bg-white rounded-xl border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black">
        <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.organisasi_{{ $orgNum }}_jabatan || '-'"></span>
    </div>
                                                        <div x-show="editingFormCard === 'industri_organisasi'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers['organisasi_{{ $orgNum }}_jabatan']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
</div>
                                                        <div>
    <label class="block text-xs font-medium text-slate-500 mb-1">Periode / Lama Aktif</label>
    <div x-show="editingFormCard !== 'industri_organisasi'" class="px-3.5 py-2.5 bg-white rounded-xl border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black">
        <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.organisasi_{{ $orgNum }}_lama || '-'"></span>
    </div>
                                                        <div x-show="editingFormCard === 'industri_organisasi'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers['organisasi_{{ $orgNum }}_lama']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
</div>
                                                    </div>
                                                </template>
                                                @endforeach
                                                <template x-if="!selectedForm.answers.organisasi_1_nama && !selectedForm.answers.organisasi_2_nama && !selectedForm.answers.organisasi_3_nama">
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Pengalaman Organisasi</label>
                                                        <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block ">-</span>
                                                        </div>
                                                    </div>
                                                </template>
                                            <div x-show="editingFormCard === 'industri_organisasi'" x-cloak class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                                                    <button type="button" 
                                                            @click="cancelEditFormCard()"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs transition cursor-pointer shadow-xs">
                                                        Batal
                                                    </button>
                                                    <button type="button" 
                                                            @click="saveFormCard('industri_organisasi')"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                        <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- PRESTASI YANG DIRAIH --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Prestasi yang Diraih</span>
                                                </h4>
                                                <div class="flex items-center gap-2">
                                                    <button type="button" 
                                                            x-show="canEditClientDossier && editingFormCard !== 'industri_prestasi'" 
                                                            @click="startEditFormCard('industri_prestasi')"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold backdrop-blur-md transition shadow-xs cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                        <span>Ubah</span>
                                                    </button>
                                                    <template x-if="editingFormCard === 'industri_prestasi'">
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" 
                                                                    @click="cancelEditFormCard()"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep text-xs font-semibold border border-[#D9C2F0] transition shadow-xs cursor-pointer">
                                                                Batal
                                                            </button>
                                                            <button type="button" 
                                                                    @click="saveFormCard('industri_prestasi')"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold border border-white/30 transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                                <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan'"></span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="p-5 sm:p-6">
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Prestasi yang Pernah Diraih</label>
                                                    <div x-show="editingFormCard !== 'industri_prestasi'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                        <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.prestasi || '-'"></p>
                                                    </div>
                                                        <div x-show="editingFormCard === 'industri_prestasi'" x-cloak>
                                                            <textarea x-model="editFormAnswers.prestasi" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                </div>
                                            <div x-show="editingFormCard === 'industri_prestasi'" x-cloak class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                                                    <button type="button" 
                                                            @click="cancelEditFormCard()"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs transition cursor-pointer shadow-xs">
                                                        Batal
                                                    </button>
                                                    <button type="button" 
                                                            @click="saveFormCard('industri_prestasi')"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                        <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- DESKRIPSI DIRI & RIWAYAT KESEHATAN --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Deskripsi Diri & Riwayat Kesehatan</span>
                                                </h4>
                                                <div class="flex items-center gap-2">
                                                    <button type="button" 
                                                            x-show="canEditClientDossier && editingFormCard !== 'industri_deskripsi'" 
                                                            @click="startEditFormCard('industri_deskripsi')"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold backdrop-blur-md transition shadow-xs cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                        <span>Ubah</span>
                                                    </button>
                                                    <template x-if="editingFormCard === 'industri_deskripsi'">
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" 
                                                                    @click="cancelEditFormCard()"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep text-xs font-semibold border border-[#D9C2F0] transition shadow-xs cursor-pointer">
                                                                Batal
                                                            </button>
                                                            <button type="button" 
                                                                    @click="saveFormCard('industri_deskripsi')"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold border border-white/30 transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                                <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan'"></span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-4">
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Riwayat Trauma</label>
                                                    <div x-show="editingFormCard !== 'industri_deskripsi'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                        <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.riwayat_trauma || '-'"></span>
                                                    </div>
                                                        <div x-show="editingFormCard === 'industri_deskripsi'" x-cloak>
                                                            <textarea x-model="editFormAnswers.riwayat_trauma" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Penyakit / Rawat Inap</label>
                                                    <div x-show="editingFormCard !== 'industri_deskripsi'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                        <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.riwayat_penyakit_opname || '-'"></span>
                                                    </div>
                                                        <div x-show="editingFormCard === 'industri_deskripsi'" x-cloak>
                                                            <textarea x-model="editFormAnswers.riwayat_penyakit_opname" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Konsultasi Psikolog</label>
                                                    <div x-show="editingFormCard !== 'industri_deskripsi'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                        <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.konsultasi_psikolog || '-'"></span>
                                                    </div>
                                                        <div x-show="editingFormCard === 'industri_deskripsi'" x-cloak>
                                                            <textarea x-model="editFormAnswers.konsultasi_psikolog" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Kelebihan Diri (Kekuatan Utama)</label>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                        <div class="text-black text-sm font-medium block space-y-1">
                                                        <p x-text="'1. ' + (selectedForm.answers.kelebihan_1 || '-')"></p>
                                                        <p x-text="'2. ' + (selectedForm.answers.kelebihan_2 || '-')"></p>
                                                        <p x-text="'3. ' + (selectedForm.answers.kelebihan_3 || '-')"></p>
                                                    </div>
                                                    </div>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Kelemahan Diri (Area Pengembangan)</label>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                        <div class="text-black text-sm font-medium block space-y-1">
                                                        <p x-text="'1. ' + (selectedForm.answers.kelemahan_1 || '-')"></p>
                                                        <p x-text="'2. ' + (selectedForm.answers.kelemahan_2 || '-')"></p>
                                                        <p x-text="'3. ' + (selectedForm.answers.kelemahan_3 || '-')"></p>
                                                    </div>
                                                    </div>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Hobi / Kegemaran</label>
                                                    <div x-show="editingFormCard !== 'industri_deskripsi'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                        <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.hobi || '-'"></span>
                                                    </div>
                                                        <div x-show="editingFormCard === 'industri_deskripsi'" x-cloak>
                                                            <textarea x-model="editFormAnswers.hobi" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Deskripsi Diri Bebas</label>
                                                    <div x-show="editingFormCard !== 'industri_deskripsi'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                        <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.deskripsi_diri_bebas || '-'"></p>
                                                    </div>
                                                        <div x-show="editingFormCard === 'industri_deskripsi'" x-cloak>
                                                            <textarea x-model="editFormAnswers.deskripsi_diri_bebas" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                </div>
                                            <div x-show="editingFormCard === 'industri_deskripsi'" x-cloak class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                                                    <button type="button" 
                                                            @click="cancelEditFormCard()"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs transition cursor-pointer shadow-xs">
                                                        Batal
                                                    </button>
                                                    <button type="button" 
                                                            @click="saveFormCard('industri_deskripsi')"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                        <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </template>
{{-- VIEW DOSSIER: FORMULIR KONSELING (ANAK/DEWASA/PRA/NIKAH) --}}

                                {{-- ========================================================= --}}
                                                                {{-- VIEW DOSSIER: FORMULIR KONSELING PRA NIKAH --}}
                                <template x-if="selectedForm.form_type === 'pra_nikah'">
                                    <div class="space-y-6">
                                        {{-- KARTU: LEMBAR PERSETUJUAN (INFORMED CONSENT) --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA]">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Lembar Persetujuan (Informed Consent)</span>
                                                </h4>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-4">
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Status Persetujuan</label>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex flex-col justify-center">
                                                        <div class="flex items-center gap-2 mt-1">
                                                        <svg class="w-4 h-4 text-emerald-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                                            <polyline points="20 6 9 17 4 12"></polyline>
                                                        </svg>
                                                        <span class="text-black text-sm font-medium whitespace-pre-wrap break-words" x-text="selectedForm.consent_agreed ? 'Setuju' : (selectedForm.answers.consent_agree || 'Setuju')"></span>
                                                    </div>
                                                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">Klien menyatakan telah membaca, memahami, dan menyetujui seluruh ketentuan layanan konseling UC PSC.</p>
                                                    </div>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Waktu Pengisian Form</label>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center justify-between gap-2 text-sm font-medium text-black">
                                                        <div x-text="formatFormSubmissionDate(selectedForm.created_at || selectedForm.consent_agreed_at)"></div>
                                                        <div x-text="formatFormSubmissionTime(selectedForm.created_at || selectedForm.consent_agreed_at)"></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        {{-- KARTU: DATA DIRI ANDA (PENDAFTAR) --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Data Diri Anda (Pendaftar)</span>
                                                </h4>
                                                <div class="flex items-center gap-2">
                                                    <button type="button" 
                                                            x-show="canEditClientDossier && editingFormCard !== 'pra_nikah_pendaftar'" 
                                                            @click="startEditFormCard('pra_nikah_pendaftar')"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold backdrop-blur-md transition shadow-xs cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                        <span>Ubah</span>
                                                    </button>
                                                    <template x-if="editingFormCard === 'pra_nikah_pendaftar'">
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" 
                                                                    @click="cancelEditFormCard()"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep text-xs font-semibold border border-[#D9C2F0] transition shadow-xs cursor-pointer">
                                                                Batal
                                                            </button>
                                                            <button type="button" 
                                                                    @click="saveFormCard('pra_nikah_pendaftar')"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold border border-white/30 transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                                <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan'"></span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-4">
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Nama Lengkap</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_pendaftar'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.nama_lengkap || selectedForm.client_name || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_pendaftar'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.nama_lengkap" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Jenis Kelamin</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_pendaftar'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.jenis_kelamin || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_pendaftar'" x-cloak>
                                                            <select x-model="editFormAnswers.jenis_kelamin" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
    <option value="">-- Pilih Jenis Kelamin --</option>
    <option value="Laki-Laki">Laki-Laki</option>
    <option value="Perempuan">Perempuan</option>
</select>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Tempat, Tanggal Lahir</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_pendaftar'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="formatBirthPlaceDate(selectedForm.answers.tempat_lahir, selectedForm.answers.tanggal_lahir, selectedForm.answers.tempat_tanggal_lahir) || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_pendaftar'" x-cloak>
                                                            <div class="grid grid-cols-2 gap-2">
    <input type="text" x-model="editFormAnswers.tempat_lahir" placeholder="Kota Kelahiran" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
    <input type="date" x-model="editFormAnswers.tanggal_lahir" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
</div>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Urutan Kelahiran</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_pendaftar'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.urutan_kelahiran || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_pendaftar'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.urutan_kelahiran" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Alamat Tempat Tinggal Saat Ini</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_pendaftar'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.alamat || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_pendaftar'" x-cloak>
                                                            <textarea x-model="editFormAnswers.alamat" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">No. Telepon / WhatsApp</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_pendaftar'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.phone || selectedForm.client_phone || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_pendaftar'" x-cloak>
                                                            <input type="tel" x-model="editFormAnswers.phone" inputmode="numeric" pattern="[0-9]*" title="Hanya boleh diisi angka (0-9)" @input="editFormAnswers.phone = $el.value.replace(/[^0-9]/g, ''); $el.value = editFormAnswers.phone" @keydown="if (!/[0-9]/.test($event.key) && !['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab', 'Home', 'End', 'Enter'].includes($event.key) && !$event.ctrlKey && !$event.metaKey) $event.preventDefault()" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Alamat Email Aktif</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_pendaftar'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.email || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_pendaftar'" x-cloak>
                                                            <input type="email" x-model="editFormAnswers.email" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Agama / Kepercayaan</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_pendaftar'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.agama || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_pendaftar'" x-cloak>
                                                            <select x-model="editFormAnswers.agama" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                <option value="">-- Pilih Agama --</option>
                                                                @foreach(config('form_options.id.religion') as $opt)
                                                                    <option value="{{ $opt }}">{{ $opt }}</option>
                                                                @endforeach
                                                                <template x-if="editFormAnswers.agama && !@js(config('form_options.id.religion')).includes(editFormAnswers.agama)">
                                                                    <option :value="editFormAnswers.agama" x-text="editFormAnswers.agama"></option>
                                                                </template>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Suku Bangsa</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_pendaftar'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.suku_bangsa || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_pendaftar'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.suku_bangsa" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Pendidikan Terakhir</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_pendaftar'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.pendidikan_terakhir || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_pendaftar'" x-cloak>
                                                            <select x-model="editFormAnswers.pendidikan_terakhir" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                <option value="">-- Pilih Pendidikan --</option>
                                                                @foreach(config('form_options.id.education_adult') as $opt)
                                                                    <option value="{{ $opt }}">{{ $opt }}</option>
                                                                @endforeach
                                                                <template x-if="editFormAnswers.pendidikan_terakhir && !@js(config('form_options.id.education_adult')).includes(editFormAnswers.pendidikan_terakhir)">
                                                                    <option :value="editFormAnswers.pendidikan_terakhir" x-text="editFormAnswers.pendidikan_terakhir"></option>
                                                                </template>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Pekerjaan Saat Ini</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_pendaftar'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.pekerjaan || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_pendaftar'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.pekerjaan" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Rencana Pernikahan Ini Adalah Pernikahan Ke-</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_pendaftar'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.pernikahan_ke || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_pendaftar'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.pernikahan_ke" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Jumlah Anak yang Dimiliki Saat Ini (Jika ada)</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_pendaftar'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.jumlah_anak || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_pendaftar'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.jumlah_anak" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Alasan Mengikuti Konseling Pra Nikah</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_pendaftar'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.alasan_konseling || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_pendaftar'" x-cloak>
                                                            <textarea x-model="editFormAnswers.alasan_konseling" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                            <div x-show="editingFormCard === 'pra_nikah_pendaftar'" x-cloak class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                                                    <button type="button" 
                                                            @click="cancelEditFormCard()"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs transition cursor-pointer shadow-xs">
                                                        Batal
                                                    </button>
                                                    <button type="button" 
                                                            @click="saveFormCard('pra_nikah_pendaftar')"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                        <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        {{-- KARTU: DATA DIRI CALON PASANGAN --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Data Diri Calon Pasangan</span>
                                                </h4>
                                                <div class="flex items-center gap-2">
                                                    <button type="button" 
                                                            x-show="canEditClientDossier && editingFormCard !== 'pra_nikah_pasangan'" 
                                                            @click="startEditFormCard('pra_nikah_pasangan')"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold backdrop-blur-md transition shadow-xs cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                        <span>Ubah</span>
                                                    </button>
                                                    <template x-if="editingFormCard === 'pra_nikah_pasangan'">
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" 
                                                                    @click="cancelEditFormCard()"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep text-xs font-semibold border border-[#D9C2F0] transition shadow-xs cursor-pointer">
                                                                Batal
                                                            </button>
                                                            <button type="button" 
                                                                    @click="saveFormCard('pra_nikah_pasangan')"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold border border-white/30 transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                                <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan'"></span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-4">
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Nama Lengkap Calon Pasangan</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_pasangan'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.nama_pasangan || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_pasangan'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.nama_pasangan" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Jenis Kelamin Calon Pasangan</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_pasangan'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.jenis_kelamin_pasangan || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_pasangan'" x-cloak>
                                                            <select x-model="editFormAnswers.jenis_kelamin_pasangan" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
    <option value="">-- Pilih Jenis Kelamin --</option>
    <option value="Laki-Laki">Laki-Laki</option>
    <option value="Perempuan">Perempuan</option>
</select>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Tempat, Tanggal Lahir Pasangan</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_pasangan'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="formatBirthPlaceDate(selectedForm.answers.tempat_lahir_pasangan, selectedForm.answers.tanggal_lahir_pasangan, selectedForm.answers.tempat_tanggal_lahir_pasangan) || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_pasangan'" x-cloak>
                                                            <div class="grid grid-cols-2 gap-2">
    <input type="text" x-model="editFormAnswers.tempat_lahir_pasangan" placeholder="Kota Kelahiran" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
    <input type="date" x-model="editFormAnswers.tanggal_lahir_pasangan" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
</div>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Urutan Kelahiran Pasangan</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_pasangan'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.urutan_kelahiran_pasangan || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_pasangan'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.urutan_kelahiran_pasangan" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Alamat Tempat Tinggal Pasangan</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_pasangan'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.alamat_pasangan || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_pasangan'" x-cloak>
                                                            <textarea x-model="editFormAnswers.alamat_pasangan" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">No. Telepon Pasangan</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_pasangan'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.phone_pasangan || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_pasangan'" x-cloak>
                                                            <input type="tel" x-model="editFormAnswers.phone_pasangan" inputmode="numeric" pattern="[0-9]*" title="Hanya boleh diisi angka (0-9)" @input="editFormAnswers.phone_pasangan = $el.value.replace(/[^0-9]/g, ''); $el.value = editFormAnswers.phone_pasangan" @keydown="if (!/[0-9]/.test($event.key) && !['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab', 'Home', 'End', 'Enter'].includes($event.key) && !$event.ctrlKey && !$event.metaKey) $event.preventDefault()" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Alamat Email Pasangan</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_pasangan'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.email_pasangan || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_pasangan'" x-cloak>
                                                            <input type="email" x-model="editFormAnswers.email_pasangan" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Agama Pasangan</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_pasangan'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.agama_pasangan || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_pasangan'" x-cloak>
                                                            <select x-model="editFormAnswers.agama_pasangan" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                <option value="">-- Pilih Agama --</option>
                                                                @foreach(config('form_options.id.religion') as $opt)
                                                                    <option value="{{ $opt }}">{{ $opt }}</option>
                                                                @endforeach
                                                                <template x-if="editFormAnswers.agama_pasangan && !@js(config('form_options.id.religion')).includes(editFormAnswers.agama_pasangan)">
                                                                    <option :value="editFormAnswers.agama_pasangan" x-text="editFormAnswers.agama_pasangan"></option>
                                                                </template>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Suku Bangsa Pasangan</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_pasangan'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.suku_bangsa_pasangan || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_pasangan'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.suku_bangsa_pasangan" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Pendidikan Terakhir Pasangan</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_pasangan'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.pendidikan_terakhir_pasangan || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_pasangan'" x-cloak>
                                                            <select x-model="editFormAnswers.pendidikan_terakhir_pasangan" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                <option value="">-- Pilih Pendidikan --</option>
                                                                @foreach(config('form_options.id.education_adult') as $opt)
                                                                    <option value="{{ $opt }}">{{ $opt }}</option>
                                                                @endforeach
                                                                <template x-if="editFormAnswers.pendidikan_terakhir_pasangan && !@js(config('form_options.id.education_adult')).includes(editFormAnswers.pendidikan_terakhir_pasangan)">
                                                                    <option :value="editFormAnswers.pendidikan_terakhir_pasangan" x-text="editFormAnswers.pendidikan_terakhir_pasangan"></option>
                                                                </template>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Pekerjaan Pasangan</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_pasangan'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.pekerjaan_pasangan || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_pasangan'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.pekerjaan_pasangan" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Bagi Pasangan, Pernikahan Ini Adalah Ke-</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_pasangan'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.pernikahan_pasangan_ke || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_pasangan'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.pernikahan_pasangan_ke" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Jumlah Anak yang Dimiliki Pasangan</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_pasangan'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.jumlah_anak_pasangan || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_pasangan'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.jumlah_anak_pasangan" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                            <div x-show="editingFormCard === 'pra_nikah_pasangan'" x-cloak class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                                                    <button type="button" 
                                                            @click="cancelEditFormCard()"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs transition cursor-pointer shadow-xs">
                                                        Batal
                                                    </button>
                                                    <button type="button" 
                                                            @click="saveFormCard('pra_nikah_pasangan')"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                        <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        {{-- KARTU: DATA RENCANA PERNIKAHAN & KONDISI HUBUNGAN --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Data Rencana Pernikahan & Kondisi Hubungan</span>
                                                </h4>
                                                <div class="flex items-center gap-2">
                                                    <button type="button" 
                                                            x-show="canEditClientDossier && editingFormCard !== 'pra_nikah_rencana'" 
                                                            @click="startEditFormCard('pra_nikah_rencana')"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold backdrop-blur-md transition shadow-xs cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                        <span>Ubah</span>
                                                    </button>
                                                    <template x-if="editingFormCard === 'pra_nikah_rencana'">
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" 
                                                                    @click="cancelEditFormCard()"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep text-xs font-semibold border border-[#D9C2F0] transition shadow-xs cursor-pointer">
                                                                Batal
                                                            </button>
                                                            <button type="button" 
                                                                    @click="saveFormCard('pra_nikah_rencana')"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold border border-white/30 transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                                <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan'"></span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-4">
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Tanggal Rencana Pernikahan</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_rencana'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.tanggal_rencana_pernikahan || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_rencana'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.tanggal_rencana_pernikahan" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Lama Waktu Berkenalan</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_rencana'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.lama_berkenalan || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_rencana'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.lama_berkenalan" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Lama Waktu Berpacaran</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_rencana'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.lama_berpacaran || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_rencana'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.lama_berpacaran" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Harapan terhadap Pernikahan</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_rencana'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.harapan_pernikahan || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_rencana'" x-cloak>
                                                            <textarea x-model="editFormAnswers.harapan_pernikahan" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Hal yang Ingin Ditingkatkan dalam Hubungan</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_rencana'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.hal_ingin_ditingkatkan || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_rencana'" x-cloak>
                                                            <textarea x-model="editFormAnswers.hal_ingin_ditingkatkan" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Kelebihan Peran Anda bagi Pasangan</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_rencana'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.kelebihan_peran || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_rencana'" x-cloak>
                                                            <textarea x-model="editFormAnswers.kelebihan_peran" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Kekurangan Peran Anda bagi Pasangan</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_rencana'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.kekurangan_peran || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_rencana'" x-cloak>
                                                            <textarea x-model="editFormAnswers.kekurangan_peran" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Keluhan atau Konflik dalam Hubungan yang Sering Muncul</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_rencana'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.keluhan_hubungan || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_rencana'" x-cloak>
                                                            <textarea x-model="editFormAnswers.keluhan_hubungan" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Riwayat Trauma Masa Lalu</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_rencana'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.riwayat_trauma || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_rencana'" x-cloak>
                                                            <textarea x-model="editFormAnswers.riwayat_trauma" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Riwayat Penyakit Medis</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_rencana'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.riwayat_kesehatan || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_rencana'" x-cloak>
                                                            <textarea x-model="editFormAnswers.riwayat_kesehatan" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                            <div x-show="editingFormCard === 'pra_nikah_rencana'" x-cloak class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                                                    <button type="button" 
                                                            @click="cancelEditFormCard()"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs transition cursor-pointer shadow-xs">
                                                        Batal
                                                    </button>
                                                    <button type="button" 
                                                            @click="saveFormCard('pra_nikah_rencana')"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                        <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        {{-- KARTU: LAIN-LAIN & PREFERENSI LAYANAN --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Lain-Lain & Preferensi Layanan</span>
                                                </h4>
                                                <div class="flex items-center gap-2">
                                                    <button type="button" 
                                                            x-show="canEditClientDossier && editingFormCard !== 'pra_nikah_lain'" 
                                                            @click="startEditFormCard('pra_nikah_lain')"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold backdrop-blur-md transition shadow-xs cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                        <span>Ubah</span>
                                                    </button>
                                                    <template x-if="editingFormCard === 'pra_nikah_lain'">
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" 
                                                                    @click="cancelEditFormCard()"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep text-xs font-semibold border border-[#D9C2F0] transition shadow-xs cursor-pointer">
                                                                Batal
                                                            </button>
                                                            <button type="button" 
                                                                    @click="saveFormCard('pra_nikah_lain')"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold border border-white/30 transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                                <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan'"></span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-4">
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Pernah Konseling Sebelumnya?</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_lain'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.pernah_konseling || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_lain'" x-cloak>
                                                            @include('clients.partials.dossier-edit-radio', [
                                                                'model' => 'editFormAnswers.pernah_konseling',
                                                                'name' => 'dossier_pra_nikah_pernah_konseling',
                                                                'options' => ['Ya', 'Tidak'],
                                                            ])
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Nama Konselor Lama</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_lain'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.nama_konselor || selectedForm.answers.nama_konselor_lama || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_lain'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.nama_konselor" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Kontak Darurat (Nama, Relasi, No. Telepon)</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_lain'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.kontak_darurat || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_lain'" x-cloak>
                                                            <textarea x-model="editFormAnswers.kontak_darurat" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Sumber Informasi Mengenai UC PSC</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_lain'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.sumber_info || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_lain'" x-cloak>
                                                            @include('clients.partials.dossier-edit-sumber-info')
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Preferensi Proses Konseling</label>
                                                        <div x-show="editingFormCard !== 'pra_nikah_lain'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.preferensi_konseling || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pra_nikah_lain'" x-cloak>
                                                            @include('clients.partials.dossier-edit-radio', [
                                                                'model' => 'editFormAnswers.preferensi_konseling',
                                                                'name' => 'dossier_pra_nikah_preferensi_konseling',
                                                                'options' => ['Online melalui Zoom', 'Offline di UCPSC'],
                                                            ])
                                                        </div>
                                                    </div>
                                            <div x-show="editingFormCard === 'pra_nikah_lain'" x-cloak class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                                                    <button type="button" 
                                                            @click="cancelEditFormCard()"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs transition cursor-pointer shadow-xs">
                                                        Batal
                                                    </button>
                                                    <button type="button" 
                                                            @click="saveFormCard('pra_nikah_lain')"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                        <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                {{-- VIEW DOSSIER: FORMULIR KONSELING DEWASA --}}
                                <template x-if="selectedForm.form_type === 'dewasa'">
                                    <div class="space-y-6">
                                        {{-- KARTU: LEMBAR PERSETUJUAN (INFORMED CONSENT) --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA]">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Lembar Persetujuan (Informed Consent)</span>
                                                </h4>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-4">
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Status Persetujuan</label>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex flex-col justify-center">
                                                        <div class="flex items-center gap-2 mt-1">
                                                        <svg class="w-4 h-4 text-emerald-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                                            <polyline points="20 6 9 17 4 12"></polyline>
                                                        </svg>
                                                        <span class="text-black text-sm font-medium whitespace-pre-wrap break-words" x-text="selectedForm.consent_agreed ? 'Setuju' : (selectedForm.answers.consent_agree || 'Setuju')"></span>
                                                    </div>
                                                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">Klien menyatakan telah membaca, memahami, dan menyetujui seluruh ketentuan layanan konseling UC PSC.</p>
                                                    </div>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Waktu Pengisian Form</label>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center justify-between gap-2 text-sm font-medium text-black">
                                                        <div x-text="formatFormSubmissionDate(selectedForm.created_at || selectedForm.consent_agreed_at)"></div>
                                                        <div x-text="formatFormSubmissionTime(selectedForm.created_at || selectedForm.consent_agreed_at)"></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        {{-- KARTU: DATA IDENTITAS & DIRI KLIEN --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Data Identitas & Diri Klien</span>
                                                </h4>
                                                <div class="flex items-center gap-2">
                                                    <button type="button" 
                                                            x-show="canEditClientDossier && editingFormCard !== 'dewasa_identitas'" 
                                                            @click="startEditFormCard('dewasa_identitas')"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold backdrop-blur-md transition shadow-xs cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                        <span>Ubah</span>
                                                    </button>
                                                    <template x-if="editingFormCard === 'dewasa_identitas'">
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" 
                                                                    @click="cancelEditFormCard()"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep text-xs font-semibold border border-[#D9C2F0] transition shadow-xs cursor-pointer">
                                                                Batal
                                                            </button>
                                                            <button type="button" 
                                                                    @click="saveFormCard('dewasa_identitas')"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold border border-white/30 transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                                <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan'"></span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-4">
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Nama Lengkap</label>
                                                        <div x-show="editingFormCard !== 'dewasa_identitas'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.nama_lengkap || selectedForm.client_name || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'dewasa_identitas'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.nama_lengkap" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Jenis Kelamin</label>
                                                        <div x-show="editingFormCard !== 'dewasa_identitas'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.jenis_kelamin || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'dewasa_identitas'" x-cloak>
                                                            <select x-model="editFormAnswers.jenis_kelamin" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
    <option value="">-- Pilih Jenis Kelamin --</option>
    <option value="Laki-Laki">Laki-Laki</option>
    <option value="Perempuan">Perempuan</option>
</select>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Tempat, Tanggal Lahir</label>
                                                        <div x-show="editingFormCard !== 'dewasa_identitas'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="formatBirthPlaceDate(selectedForm.answers.tempat_lahir, selectedForm.answers.tanggal_lahir, selectedForm.answers.tempat_tanggal_lahir) || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'dewasa_identitas'" x-cloak>
                                                            <div class="grid grid-cols-2 gap-2">
    <input type="text" x-model="editFormAnswers.tempat_lahir" placeholder="Kota Kelahiran" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
    <input type="date" x-model="editFormAnswers.tanggal_lahir" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
</div>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Urutan Kelahiran</label>
                                                        <div x-show="editingFormCard !== 'dewasa_identitas'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.urutan_kelahiran || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'dewasa_identitas'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.urutan_kelahiran" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Alamat Tempat Tinggal Saat Ini</label>
                                                        <div x-show="editingFormCard !== 'dewasa_identitas'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.alamat || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'dewasa_identitas'" x-cloak>
                                                            <textarea x-model="editFormAnswers.alamat" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">No. Telepon / WhatsApp</label>
                                                        <div x-show="editingFormCard !== 'dewasa_identitas'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.phone || selectedForm.client_phone || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'dewasa_identitas'" x-cloak>
                                                            <input type="tel" x-model="editFormAnswers.phone" inputmode="numeric" pattern="[0-9]*" title="Hanya boleh diisi angka (0-9)" @input="editFormAnswers.phone = $el.value.replace(/[^0-9]/g, ''); $el.value = editFormAnswers.phone" @keydown="if (!/[0-9]/.test($event.key) && !['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab', 'Home', 'End', 'Enter'].includes($event.key) && !$event.ctrlKey && !$event.metaKey) $event.preventDefault()" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Alamat Email</label>
                                                        <div x-show="editingFormCard !== 'dewasa_identitas'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.email || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'dewasa_identitas'" x-cloak>
                                                            <input type="email" x-model="editFormAnswers.email" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Agama / Kepercayaan</label>
                                                        <div x-show="editingFormCard !== 'dewasa_identitas'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.agama || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'dewasa_identitas'" x-cloak>
                                                            <select x-model="editFormAnswers.agama" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                <option value="">-- Pilih Agama --</option>
                                                                @foreach(config('form_options.id.religion') as $opt)
                                                                    <option value="{{ $opt }}">{{ $opt }}</option>
                                                                @endforeach
                                                                <template x-if="editFormAnswers.agama && !@js(config('form_options.id.religion')).includes(editFormAnswers.agama)">
                                                                    <option :value="editFormAnswers.agama" x-text="editFormAnswers.agama"></option>
                                                                </template>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Suku Bangsa</label>
                                                        <div x-show="editingFormCard !== 'dewasa_identitas'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.suku_bangsa || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'dewasa_identitas'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.suku_bangsa" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Pendidikan Terakhir</label>
                                                        <div x-show="editingFormCard !== 'dewasa_identitas'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.pendidikan_terakhir || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'dewasa_identitas'" x-cloak>
                                                            <select x-model="editFormAnswers.pendidikan_terakhir" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                <option value="">-- Pilih Pendidikan --</option>
                                                                @foreach(config('form_options.id.education_adult') as $opt)
                                                                    <option value="{{ $opt }}">{{ $opt }}</option>
                                                                @endforeach
                                                                <template x-if="editFormAnswers.pendidikan_terakhir && !@js(config('form_options.id.education_adult')).includes(editFormAnswers.pendidikan_terakhir)">
                                                                    <option :value="editFormAnswers.pendidikan_terakhir" x-text="editFormAnswers.pendidikan_terakhir"></option>
                                                                </template>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Pekerjaan Saat Ini</label>
                                                        <div x-show="editingFormCard !== 'dewasa_identitas'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.pekerjaan || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'dewasa_identitas'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.pekerjaan" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Hobi / Minat Kegemaran</label>
                                                        <div x-show="editingFormCard !== 'dewasa_identitas'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.hobi || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'dewasa_identitas'" x-cloak>
                                                            <textarea x-model="editFormAnswers.hobi" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                            <div x-show="editingFormCard === 'dewasa_identitas'" x-cloak class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                                                    <button type="button" 
                                                            @click="cancelEditFormCard()"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs transition cursor-pointer shadow-xs">
                                                        Batal
                                                    </button>
                                                    <button type="button" 
                                                            @click="saveFormCard('dewasa_identitas')"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                        <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        {{-- KARTU: ALASAN KONSELING & KELUHAN UTAMA --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Alasan Konseling & Keluhan Utama</span>
                                                </h4>
                                                <div class="flex items-center gap-2">
                                                    <button type="button" 
                                                            x-show="canEditClientDossier && editingFormCard !== 'dewasa_keluhan'" 
                                                            @click="startEditFormCard('dewasa_keluhan')"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold backdrop-blur-md transition shadow-xs cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                        <span>Ubah</span>
                                                    </button>
                                                    <template x-if="editingFormCard === 'dewasa_keluhan'">
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" 
                                                                    @click="cancelEditFormCard()"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep text-xs font-semibold border border-[#D9C2F0] transition shadow-xs cursor-pointer">
                                                                Batal
                                                            </button>
                                                            <button type="button" 
                                                                    @click="saveFormCard('dewasa_keluhan')"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold border border-white/30 transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                                <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan'"></span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-4">
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Alasan Ingin Melakukan Konseling</label>
                                                        <div x-show="editingFormCard !== 'dewasa_keluhan'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.alasan_konseling || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'dewasa_keluhan'" x-cloak>
                                                            <textarea x-model="editFormAnswers.alasan_konseling" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                            <div x-show="editingFormCard === 'dewasa_keluhan'" x-cloak class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                                                    <button type="button" 
                                                            @click="cancelEditFormCard()"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs transition cursor-pointer shadow-xs">
                                                        Batal
                                                    </button>
                                                    <button type="button" 
                                                            @click="saveFormCard('dewasa_keluhan')"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                        <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        {{-- KARTU: DATA KONDISI PSIKOLOGIS --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Data Kondisi Psikologis</span>
                                                </h4>
                                                <div class="flex items-center gap-2">
                                                    <button type="button" 
                                                            x-show="canEditClientDossier && editingFormCard !== 'dewasa_psikologis'" 
                                                            @click="startEditFormCard('dewasa_psikologis')"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold backdrop-blur-md transition shadow-xs cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                        <span>Ubah</span>
                                                    </button>
                                                    <template x-if="editingFormCard === 'dewasa_psikologis'">
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" 
                                                                    @click="cancelEditFormCard()"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep text-xs font-semibold border border-[#D9C2F0] transition shadow-xs cursor-pointer">
                                                                Batal
                                                            </button>
                                                            <button type="button" 
                                                                    @click="saveFormCard('dewasa_psikologis')"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold border border-white/30 transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                                <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan'"></span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-4">
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Gambaran Kondisi Saat Ini terhadap Permasalahan yang Dirasakan</label>
                                                        <div x-show="editingFormCard !== 'dewasa_psikologis'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.kondisi_saat_ini || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'dewasa_psikologis'" x-cloak>
                                                            <textarea x-model="editFormAnswers.kondisi_saat_ini" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Pikiran-Pikiran Negatif yang Sering Muncul Akhir-Akhir Ini</label>
                                                        <div x-show="editingFormCard !== 'dewasa_psikologis'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.pikiran_negatif || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'dewasa_psikologis'" x-cloak>
                                                            <textarea x-model="editFormAnswers.pikiran_negatif" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Hal-Hal Dalam Hidup yang Ingin Ditingkatkan</label>
                                                        <div x-show="editingFormCard !== 'dewasa_psikologis'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.hal_ingin_ditingkatkan || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'dewasa_psikologis'" x-cloak>
                                                            <textarea x-model="editFormAnswers.hal_ingin_ditingkatkan" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Karakter Kepribadian</label>
                                                        <div x-show="editingFormCard !== 'dewasa_psikologis'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.karakter_kepribadian || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'dewasa_psikologis'" x-cloak>
                                                            <textarea x-model="editFormAnswers.karakter_kepribadian" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Ketakutan / Phobia yang Dimiliki</label>
                                                        <div x-show="editingFormCard !== 'dewasa_psikologis'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.ketakutan_phobia || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'dewasa_psikologis'" x-cloak>
                                                            <textarea x-model="editFormAnswers.ketakutan_phobia" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Rata-Rata Jam Tidur per Malam</label>
                                                        <div x-show="editingFormCard !== 'dewasa_psikologis'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.jam_tidur || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'dewasa_psikologis'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.jam_tidur" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Riwayat Hidup yang Menimbulkan Trauma</label>
                                                        <div x-show="editingFormCard !== 'dewasa_psikologis'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.riwayat_trauma || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'dewasa_psikologis'" x-cloak>
                                                            <textarea x-model="editFormAnswers.riwayat_trauma" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Riwayat Kesehatan</label>
                                                        <div x-show="editingFormCard !== 'dewasa_psikologis'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.riwayat_kesehatan || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'dewasa_psikologis'" x-cloak>
                                                            <textarea x-model="editFormAnswers.riwayat_kesehatan" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                            <div x-show="editingFormCard === 'dewasa_psikologis'" x-cloak class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                                                    <button type="button" 
                                                            @click="cancelEditFormCard()"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs transition cursor-pointer shadow-xs">
                                                        Batal
                                                    </button>
                                                    <button type="button" 
                                                            @click="saveFormCard('dewasa_psikologis')"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                        <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        {{-- KARTU: GAMBARAN RELASI INTERPERSONAL --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Gambaran Relasi Interpersonal</span>
                                                </h4>
                                                <div class="flex items-center gap-2">
                                                    <button type="button" 
                                                            x-show="canEditClientDossier && editingFormCard !== 'dewasa_relasi'" 
                                                            @click="startEditFormCard('dewasa_relasi')"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold backdrop-blur-md transition shadow-xs cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                        <span>Ubah</span>
                                                    </button>
                                                    <template x-if="editingFormCard === 'dewasa_relasi'">
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" 
                                                                    @click="cancelEditFormCard()"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep text-xs font-semibold border border-[#D9C2F0] transition shadow-xs cursor-pointer">
                                                                Batal
                                                            </button>
                                                            <button type="button" 
                                                                    @click="saveFormCard('dewasa_relasi')"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold border border-white/30 transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                                <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan'"></span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-4">
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Relasi dengan Ayah</label>
                                                        <div x-show="editingFormCard !== 'dewasa_relasi'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.relasi_ayah || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'dewasa_relasi'" x-cloak>
                                                            <textarea x-model="editFormAnswers.relasi_ayah" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Relasi dengan Ibu</label>
                                                        <div x-show="editingFormCard !== 'dewasa_relasi'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.relasi_ibu || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'dewasa_relasi'" x-cloak>
                                                            <textarea x-model="editFormAnswers.relasi_ibu" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Relasi dengan Saudara</label>
                                                        <div x-show="editingFormCard !== 'dewasa_relasi'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.relasi_saudara || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'dewasa_relasi'" x-cloak>
                                                            <textarea x-model="editFormAnswers.relasi_saudara" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Relasi dengan Pasangan (Jika ada)</label>
                                                        <div x-show="editingFormCard !== 'dewasa_relasi'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.relasi_pasangan || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'dewasa_relasi'" x-cloak>
                                                            <textarea x-model="editFormAnswers.relasi_pasangan" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Relasi dengan Anak (Jika ada)</label>
                                                        <div x-show="editingFormCard !== 'dewasa_relasi'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.relasi_anak || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'dewasa_relasi'" x-cloak>
                                                            <textarea x-model="editFormAnswers.relasi_anak" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                            <div x-show="editingFormCard === 'dewasa_relasi'" x-cloak class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                                                    <button type="button" 
                                                            @click="cancelEditFormCard()"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs transition cursor-pointer shadow-xs">
                                                        Batal
                                                    </button>
                                                    <button type="button" 
                                                            @click="saveFormCard('dewasa_relasi')"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                        <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        {{-- KARTU: LAIN-LAIN & PREFERENSI LAYANAN --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Lain-Lain & Preferensi Layanan</span>
                                                </h4>
                                                <div class="flex items-center gap-2">
                                                    <button type="button" 
                                                            x-show="canEditClientDossier && editingFormCard !== 'dewasa_lain'" 
                                                            @click="startEditFormCard('dewasa_lain')"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold backdrop-blur-md transition shadow-xs cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                        <span>Ubah</span>
                                                    </button>
                                                    <template x-if="editingFormCard === 'dewasa_lain'">
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" 
                                                                    @click="cancelEditFormCard()"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep text-xs font-semibold border border-[#D9C2F0] transition shadow-xs cursor-pointer">
                                                                Batal
                                                            </button>
                                                            <button type="button" 
                                                                    @click="saveFormCard('dewasa_lain')"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold border border-white/30 transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                                <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan'"></span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-4">
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Pernah Konseling Sebelumnya?</label>
                                                        <div x-show="editingFormCard !== 'dewasa_lain'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.pernah_konseling || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'dewasa_lain'" x-cloak>
                                                            @include('clients.partials.dossier-edit-radio', [
                                                                'model' => 'editFormAnswers.pernah_konseling',
                                                                'name' => 'dossier_dewasa_pernah_konseling',
                                                                'options' => ['Ya', 'Tidak'],
                                                            ])
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Nama Konselor Sebelumnya</label>
                                                        <div x-show="editingFormCard !== 'dewasa_lain'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.nama_konselor || selectedForm.answers.nama_konselor_lama || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'dewasa_lain'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.nama_konselor" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Kontak Darurat (Nama, Relasi, No. Telepon)</label>
                                                        <div x-show="editingFormCard !== 'dewasa_lain'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.kontak_darurat || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'dewasa_lain'" x-cloak>
                                                            <textarea x-model="editFormAnswers.kontak_darurat" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Sumber Mengetahui UC PSC</label>
                                                        <div x-show="editingFormCard !== 'dewasa_lain'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.sumber_info || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'dewasa_lain'" x-cloak>
                                                            @include('clients.partials.dossier-edit-sumber-info')
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Preferensi Proses Konseling</label>
                                                        <div x-show="editingFormCard !== 'dewasa_lain'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.preferensi_konseling || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'dewasa_lain'" x-cloak>
                                                            @include('clients.partials.dossier-edit-radio', [
                                                                'model' => 'editFormAnswers.preferensi_konseling',
                                                                'name' => 'dossier_dewasa_preferensi_konseling',
                                                                'options' => ['Online melalui Zoom', 'Offline di UCPSC'],
                                                            ])
                                                        </div>
                                                    </div>
                                            <div x-show="editingFormCard === 'dewasa_lain'" x-cloak class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                                                    <button type="button" 
                                                            @click="cancelEditFormCard()"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs transition cursor-pointer shadow-xs">
                                                        Batal
                                                    </button>
                                                    <button type="button" 
                                                            @click="saveFormCard('dewasa_lain')"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                        <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                {{-- VIEW DOSSIER: FORMULIR KONSELING PERNIKAHAN --}}
                                <template x-if="selectedForm.form_type === 'pernikahan'">
                                    <div class="space-y-6">
                                        {{-- KARTU: LEMBAR PERSETUJUAN (INFORMED CONSENT) --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA]">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Lembar Persetujuan (Informed Consent)</span>
                                                </h4>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-4">
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Status Persetujuan</label>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex flex-col justify-center">
                                                        <div class="flex items-center gap-2 mt-1">
                                                        <svg class="w-4 h-4 text-emerald-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                                            <polyline points="20 6 9 17 4 12"></polyline>
                                                        </svg>
                                                        <span class="text-black text-sm font-medium whitespace-pre-wrap break-words" x-text="selectedForm.consent_agreed ? 'Setuju' : (selectedForm.answers.consent_agree || 'Setuju')"></span>
                                                    </div>
                                                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">Klien menyatakan telah membaca, memahami, dan menyetujui seluruh ketentuan layanan konseling UC PSC.</p>
                                                    </div>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Waktu Pengisian Form</label>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center justify-between gap-2 text-sm font-medium text-black">
                                                        <div x-text="formatFormSubmissionDate(selectedForm.created_at || selectedForm.consent_agreed_at)"></div>
                                                        <div x-text="formatFormSubmissionTime(selectedForm.created_at || selectedForm.consent_agreed_at)"></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        {{-- KARTU: DATA DIRI ANDA (PENDAFTAR) --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Data Diri Anda (Pendaftar)</span>
                                                </h4>
                                                <div class="flex items-center gap-2">
                                                    <button type="button" 
                                                            x-show="canEditClientDossier && editingFormCard !== 'pernikahan_pendaftar'" 
                                                            @click="startEditFormCard('pernikahan_pendaftar')"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold backdrop-blur-md transition shadow-xs cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                        <span>Ubah</span>
                                                    </button>
                                                    <template x-if="editingFormCard === 'pernikahan_pendaftar'">
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" 
                                                                    @click="cancelEditFormCard()"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep text-xs font-semibold border border-[#D9C2F0] transition shadow-xs cursor-pointer">
                                                                Batal
                                                            </button>
                                                            <button type="button" 
                                                                    @click="saveFormCard('pernikahan_pendaftar')"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold border border-white/30 transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                                <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan'"></span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-4">
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Nama Lengkap</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_pendaftar'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.nama_lengkap || selectedForm.client_name || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_pendaftar'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.nama_lengkap" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Jenis Kelamin</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_pendaftar'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.jenis_kelamin || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_pendaftar'" x-cloak>
                                                            <select x-model="editFormAnswers.jenis_kelamin" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
    <option value="">-- Pilih Jenis Kelamin --</option>
    <option value="Laki-Laki">Laki-Laki</option>
    <option value="Perempuan">Perempuan</option>
</select>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Tempat, Tanggal Lahir</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_pendaftar'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="formatBirthPlaceDate(selectedForm.answers.tempat_lahir, selectedForm.answers.tanggal_lahir, selectedForm.answers.tempat_tanggal_lahir) || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_pendaftar'" x-cloak>
                                                            <div class="grid grid-cols-2 gap-2">
    <input type="text" x-model="editFormAnswers.tempat_lahir" placeholder="Kota Kelahiran" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
    <input type="date" x-model="editFormAnswers.tanggal_lahir" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
</div>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Urutan Kelahiran</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_pendaftar'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.urutan_kelahiran || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_pendaftar'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.urutan_kelahiran" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Alamat Tempat Tinggal Saat Ini</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_pendaftar'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.alamat || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_pendaftar'" x-cloak>
                                                            <textarea x-model="editFormAnswers.alamat" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">No. Telepon / WhatsApp</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_pendaftar'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.phone || selectedForm.client_phone || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_pendaftar'" x-cloak>
                                                            <input type="tel" x-model="editFormAnswers.phone" inputmode="numeric" pattern="[0-9]*" title="Hanya boleh diisi angka (0-9)" @input="editFormAnswers.phone = $el.value.replace(/[^0-9]/g, ''); $el.value = editFormAnswers.phone" @keydown="if (!/[0-9]/.test($event.key) && !['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab', 'Home', 'End', 'Enter'].includes($event.key) && !$event.ctrlKey && !$event.metaKey) $event.preventDefault()" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Alamat Email</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_pendaftar'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.email || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_pendaftar'" x-cloak>
                                                            <input type="email" x-model="editFormAnswers.email" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Agama / Kepercayaan</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_pendaftar'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.agama || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_pendaftar'" x-cloak>
                                                            <select x-model="editFormAnswers.agama" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                <option value="">-- Pilih Agama --</option>
                                                                @foreach(config('form_options.id.religion') as $opt)
                                                                    <option value="{{ $opt }}">{{ $opt }}</option>
                                                                @endforeach
                                                                <template x-if="editFormAnswers.agama && !@js(config('form_options.id.religion')).includes(editFormAnswers.agama)">
                                                                    <option :value="editFormAnswers.agama" x-text="editFormAnswers.agama"></option>
                                                                </template>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Suku Bangsa</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_pendaftar'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.suku_bangsa || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_pendaftar'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.suku_bangsa" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Pendidikan Terakhir</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_pendaftar'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.pendidikan_terakhir || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_pendaftar'" x-cloak>
                                                            <select x-model="editFormAnswers.pendidikan_terakhir" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                <option value="">-- Pilih Pendidikan --</option>
                                                                @foreach(config('form_options.id.education_adult') as $opt)
                                                                    <option value="{{ $opt }}">{{ $opt }}</option>
                                                                @endforeach
                                                                <template x-if="editFormAnswers.pendidikan_terakhir && !@js(config('form_options.id.education_adult')).includes(editFormAnswers.pendidikan_terakhir)">
                                                                    <option :value="editFormAnswers.pendidikan_terakhir" x-text="editFormAnswers.pendidikan_terakhir"></option>
                                                                </template>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Pekerjaan Saat Ini</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_pendaftar'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.pekerjaan || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_pendaftar'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.pekerjaan" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Pernikahan Ini Adalah Ke-</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_pendaftar'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.pernikahan_ke || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_pendaftar'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.pernikahan_ke" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Jumlah Anak yang Dimiliki</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_pendaftar'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.jumlah_anak || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_pendaftar'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.jumlah_anak" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Alasan Mengikuti Konseling Pernikahan</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_pendaftar'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.alasan_konseling || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_pendaftar'" x-cloak>
                                                            <textarea x-model="editFormAnswers.alasan_konseling" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                            <div x-show="editingFormCard === 'pernikahan_pendaftar'" x-cloak class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                                                    <button type="button" 
                                                            @click="cancelEditFormCard()"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs transition cursor-pointer shadow-xs">
                                                        Batal
                                                    </button>
                                                    <button type="button" 
                                                            @click="saveFormCard('pernikahan_pendaftar')"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                        <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        {{-- KARTU: DATA DIRI PASANGAN --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Data Diri Pasangan</span>
                                                </h4>
                                                <div class="flex items-center gap-2">
                                                    <button type="button" 
                                                            x-show="canEditClientDossier && editingFormCard !== 'pernikahan_pasangan'" 
                                                            @click="startEditFormCard('pernikahan_pasangan')"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold backdrop-blur-md transition shadow-xs cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                        <span>Ubah</span>
                                                    </button>
                                                    <template x-if="editingFormCard === 'pernikahan_pasangan'">
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" 
                                                                    @click="cancelEditFormCard()"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep text-xs font-semibold border border-[#D9C2F0] transition shadow-xs cursor-pointer">
                                                                Batal
                                                            </button>
                                                            <button type="button" 
                                                                    @click="saveFormCard('pernikahan_pasangan')"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold border border-white/30 transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                                <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan'"></span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-4">
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Nama Lengkap Pasangan</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_pasangan'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.nama_pasangan || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_pasangan'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.nama_pasangan" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Jenis Kelamin Pasangan</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_pasangan'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.jenis_kelamin_pasangan || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_pasangan'" x-cloak>
                                                            <select x-model="editFormAnswers.jenis_kelamin_pasangan" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
    <option value="">-- Pilih Jenis Kelamin --</option>
    <option value="Laki-Laki">Laki-Laki</option>
    <option value="Perempuan">Perempuan</option>
</select>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Tempat, Tanggal Lahir Pasangan</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_pasangan'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="formatBirthPlaceDate(selectedForm.answers.tempat_lahir_pasangan, selectedForm.answers.tanggal_lahir_pasangan, selectedForm.answers.tempat_tanggal_lahir_pasangan) || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_pasangan'" x-cloak>
                                                            <div class="grid grid-cols-2 gap-2">
    <input type="text" x-model="editFormAnswers.tempat_lahir_pasangan" placeholder="Kota Kelahiran" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
    <input type="date" x-model="editFormAnswers.tanggal_lahir_pasangan" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
</div>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Urutan Kelahiran Pasangan</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_pasangan'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.urutan_kelahiran_pasangan || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_pasangan'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.urutan_kelahiran_pasangan" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Alamat Tempat Tinggal Pasangan</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_pasangan'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.alamat_pasangan || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_pasangan'" x-cloak>
                                                            <textarea x-model="editFormAnswers.alamat_pasangan" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">No. Telepon Pasangan</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_pasangan'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.phone_pasangan || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_pasangan'" x-cloak>
                                                            <input type="tel" x-model="editFormAnswers.phone_pasangan" inputmode="numeric" pattern="[0-9]*" title="Hanya boleh diisi angka (0-9)" @input="editFormAnswers.phone_pasangan = $el.value.replace(/[^0-9]/g, ''); $el.value = editFormAnswers.phone_pasangan" @keydown="if (!/[0-9]/.test($event.key) && !['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab', 'Home', 'End', 'Enter'].includes($event.key) && !$event.ctrlKey && !$event.metaKey) $event.preventDefault()" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Alamat Email Pasangan</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_pasangan'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.email_pasangan || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_pasangan'" x-cloak>
                                                            <input type="email" x-model="editFormAnswers.email_pasangan" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Agama Pasangan</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_pasangan'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.agama_pasangan || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_pasangan'" x-cloak>
                                                            <select x-model="editFormAnswers.agama_pasangan" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                <option value="">-- Pilih Agama --</option>
                                                                @foreach(config('form_options.id.religion') as $opt)
                                                                    <option value="{{ $opt }}">{{ $opt }}</option>
                                                                @endforeach
                                                                <template x-if="editFormAnswers.agama_pasangan && !@js(config('form_options.id.religion')).includes(editFormAnswers.agama_pasangan)">
                                                                    <option :value="editFormAnswers.agama_pasangan" x-text="editFormAnswers.agama_pasangan"></option>
                                                                </template>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Suku Bangsa Pasangan</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_pasangan'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.suku_bangsa_pasangan || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_pasangan'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.suku_bangsa_pasangan" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Pendidikan Terakhir Pasangan</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_pasangan'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.pendidikan_terakhir_pasangan || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_pasangan'" x-cloak>
                                                            <select x-model="editFormAnswers.pendidikan_terakhir_pasangan" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                <option value="">-- Pilih Pendidikan --</option>
                                                                @foreach(config('form_options.id.education_adult') as $opt)
                                                                    <option value="{{ $opt }}">{{ $opt }}</option>
                                                                @endforeach
                                                                <template x-if="editFormAnswers.pendidikan_terakhir_pasangan && !@js(config('form_options.id.education_adult')).includes(editFormAnswers.pendidikan_terakhir_pasangan)">
                                                                    <option :value="editFormAnswers.pendidikan_terakhir_pasangan" x-text="editFormAnswers.pendidikan_terakhir_pasangan"></option>
                                                                </template>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Pekerjaan Pasangan</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_pasangan'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.pekerjaan_pasangan || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_pasangan'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.pekerjaan_pasangan" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Bagi Pasangan, Pernikahan Ini Adalah Ke-</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_pasangan'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.pernikahan_pasangan_ke || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_pasangan'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.pernikahan_pasangan_ke" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                            <div x-show="editingFormCard === 'pernikahan_pasangan'" x-cloak class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                                                    <button type="button" 
                                                            @click="cancelEditFormCard()"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs transition cursor-pointer shadow-xs">
                                                        Batal
                                                    </button>
                                                    <button type="button" 
                                                            @click="saveFormCard('pernikahan_pasangan')"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                        <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        {{-- KARTU: DATA PERNIKAHAN & RIWAYAT HUBUNGAN --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Data Pernikahan & Riwayat Hubungan</span>
                                                </h4>
                                                <div class="flex items-center gap-2">
                                                    <button type="button" 
                                                            x-show="canEditClientDossier && editingFormCard !== 'pernikahan_riwayat'" 
                                                            @click="startEditFormCard('pernikahan_riwayat')"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold backdrop-blur-md transition shadow-xs cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                        <span>Ubah</span>
                                                    </button>
                                                    <template x-if="editingFormCard === 'pernikahan_riwayat'">
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" 
                                                                    @click="cancelEditFormCard()"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep text-xs font-semibold border border-[#D9C2F0] transition shadow-xs cursor-pointer">
                                                                Batal
                                                            </button>
                                                            <button type="button" 
                                                                    @click="saveFormCard('pernikahan_riwayat')"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold border border-white/30 transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                                <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan'"></span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-4">
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Tempat, Tanggal Pernikahan</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_riwayat'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.tempat_tanggal_pernikahan || selectedForm.answers.tanggal_pernikahan || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_riwayat'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.tempat_tanggal_pernikahan" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Lama Pernikahan</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_riwayat'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.lama_pernikahan || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_riwayat'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.lama_pernikahan" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Lama Berkenalan Sebelum Berpacaran</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_riwayat'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.lama_berkenalan || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_riwayat'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.lama_berkenalan" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Lama Berpacaran Sebelum Menikah</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_riwayat'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.lama_berpacaran || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_riwayat'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.lama_berpacaran" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Keluhan Utama dalam Pernikahan</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_riwayat'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.keluhan_utama || selectedForm.answers.keluhan_hubungan || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_riwayat'" x-cloak>
                                                            <textarea x-model="editFormAnswers.keluhan_utama" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Kemungkinan Perbaikan Pernikahan</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_riwayat'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.kemungkinan_perbaikan || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_riwayat'" x-cloak>
                                                            <textarea x-model="editFormAnswers.kemungkinan_perbaikan" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Hal-Hal dalam Pernikahan yang Ingin Ditingkatkan</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_riwayat'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.hal_ingin_ditingkatkan || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_riwayat'" x-cloak>
                                                            <textarea x-model="editFormAnswers.hal_ingin_ditingkatkan" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Kelebihan-Kelebihan dalam Peran sebagai Suami/Istri</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_riwayat'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.kelebihan_peran || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_riwayat'" x-cloak>
                                                            <textarea x-model="editFormAnswers.kelebihan_peran" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Kekurangan-Kekurangan dalam Peran sebagai Suami/Istri</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_riwayat'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.kekurangan_peran || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_riwayat'" x-cloak>
                                                            <textarea x-model="editFormAnswers.kekurangan_peran" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Riwayat Hidup yang Menimbulkan Trauma</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_riwayat'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.riwayat_trauma || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_riwayat'" x-cloak>
                                                            <textarea x-model="editFormAnswers.riwayat_trauma" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Riwayat Kesehatan</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_riwayat'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.riwayat_kesehatan || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_riwayat'" x-cloak>
                                                            <textarea x-model="editFormAnswers.riwayat_kesehatan" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                            <div x-show="editingFormCard === 'pernikahan_riwayat'" x-cloak class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                                                    <button type="button" 
                                                            @click="cancelEditFormCard()"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs transition cursor-pointer shadow-xs">
                                                        Batal
                                                    </button>
                                                    <button type="button" 
                                                            @click="saveFormCard('pernikahan_riwayat')"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                        <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        {{-- KARTU: DATA ANAK (1 S.D. 3) --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Data Anak</span>
                                                </h4>
                                                <div class="flex items-center gap-2">
                                                    <button type="button" 
                                                            x-show="canEditClientDossier && editingFormCard !== 'pernikahan_anak'" 
                                                            @click="startEditFormCard('pernikahan_anak')"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold backdrop-blur-md transition shadow-xs cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                        <span>Ubah</span>
                                                    </button>
                                                    <template x-if="editingFormCard === 'pernikahan_anak'">
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" 
                                                                    @click="cancelEditFormCard()"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep text-xs font-semibold border border-[#D9C2F0] transition shadow-xs cursor-pointer">
                                                                Batal
                                                            </button>
                                                            <button type="button" 
                                                                    @click="saveFormCard('pernikahan_anak')"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold border border-white/30 transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                                <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan'"></span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-4">
                                                @foreach(range(1, 3) as $ankNum)
                                                <div class="p-4 sm:p-5 bg-slate-50 rounded-xl border border-slate-100 space-y-3"
                                                     x-show="editingFormCard === 'pernikahan_anak' || selectedForm.answers['anak_{{ $ankNum }}_jenis_kelamin'] || selectedForm.answers['anak_{{ $ankNum }}_usia'] || selectedForm.answers['anak_{{ $ankNum }}_alamat'] || selectedForm.answers['anak_{{ $ankNum }}_pendidikan']">
                                                    <span class="text-xs font-semibold text-slate-600 uppercase tracking-wider block">Data Anak {{ $ankNum }}</span>
                                                    <div class="grid grid-cols-1 gap-3">
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">Jenis Kelamin Anak {{ $ankNum }}</label>
                                                            <div x-show="editingFormCard !== 'pernikahan_anak'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['anak_{{ $ankNum }}_jenis_kelamin'] || '-'"></div>
                                                            <div x-show="editingFormCard === 'pernikahan_anak'" x-cloak>
                                                                <select x-model="editFormAnswers['anak_{{ $ankNum }}_jenis_kelamin']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                    <option value="">-- Pilih Jenis Kelamin --</option>
                                                                    <option value="Laki-Laki">Laki-Laki</option>
                                                                    <option value="Perempuan">Perempuan</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">Usia Anak {{ $ankNum }}</label>
                                                            <div x-show="editingFormCard !== 'pernikahan_anak'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['anak_{{ $ankNum }}_usia'] || '-'"></div>
                                                            <div x-show="editingFormCard === 'pernikahan_anak'" x-cloak>
                                                                <input type="text" x-model="editFormAnswers['anak_{{ $ankNum }}_usia']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">Alamat Anak {{ $ankNum }}</label>
                                                            <div x-show="editingFormCard !== 'pernikahan_anak'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers['anak_{{ $ankNum }}_alamat'] || '-'"></div>
                                                            <div x-show="editingFormCard === 'pernikahan_anak'" x-cloak>
                                                                <textarea x-model="editFormAnswers['anak_{{ $ankNum }}_alamat']" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">Pendidikan/Pekerjaan Anak {{ $ankNum }}</label>
                                                            <div x-show="editingFormCard !== 'pernikahan_anak'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['anak_{{ $ankNum }}_pendidikan'] || '-'"></div>
                                                            <div x-show="editingFormCard === 'pernikahan_anak'" x-cloak>
                                                                <input type="text" x-model="editFormAnswers['anak_{{ $ankNum }}_pendidikan']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                @endforeach
                                                <div x-show="editingFormCard !== 'pernikahan_anak' && !selectedForm.answers.anak_1_jenis_kelamin && !selectedForm.answers.anak_1_usia && !selectedForm.answers.anak_1_alamat && !selectedForm.answers.anak_1_pendidikan && !selectedForm.answers.anak_2_jenis_kelamin && !selectedForm.answers.anak_2_usia && !selectedForm.answers.anak_3_jenis_kelamin && !selectedForm.answers.anak_3_usia"
                                                     class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-slate-500">
                                                    Tidak ada data anak yang diisi.
                                                </div>
                                                <div x-show="editingFormCard === 'pernikahan_anak'" x-cloak class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                                                    <button type="button" 
                                                            @click="cancelEditFormCard()"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs transition cursor-pointer shadow-xs">
                                                        Batal
                                                    </button>
                                                    <button type="button" 
                                                            @click="saveFormCard('pernikahan_anak')"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                        <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        {{-- KARTU: LAIN-LAIN & PREFERENSI LAYANAN --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Lain-Lain & Preferensi Layanan</span>
                                                </h4>
                                                <div class="flex items-center gap-2">
                                                    <button type="button" 
                                                            x-show="canEditClientDossier && editingFormCard !== 'pernikahan_lain'" 
                                                            @click="startEditFormCard('pernikahan_lain')"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold backdrop-blur-md transition shadow-xs cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                        <span>Ubah</span>
                                                    </button>
                                                    <template x-if="editingFormCard === 'pernikahan_lain'">
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" 
                                                                    @click="cancelEditFormCard()"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep text-xs font-semibold border border-[#D9C2F0] transition shadow-xs cursor-pointer">
                                                                Batal
                                                            </button>
                                                            <button type="button" 
                                                                    @click="saveFormCard('pernikahan_lain')"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold border border-white/30 transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                                <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan'"></span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-4">
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Pernah Konseling Sebelumnya?</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_lain'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.pernah_konseling || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_lain'" x-cloak>
                                                            @include('clients.partials.dossier-edit-radio', [
                                                                'model' => 'editFormAnswers.pernah_konseling',
                                                                'name' => 'dossier_pernikahan_pernah_konseling',
                                                                'options' => ['Ya', 'Tidak'],
                                                            ])
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Nama Konselor yang Menangani</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_lain'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.nama_konselor || selectedForm.answers.nama_konselor_lama || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_lain'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.nama_konselor" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Kontak Darurat</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_lain'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.kontak_darurat || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_lain'" x-cloak>
                                                            <textarea x-model="editFormAnswers.kontak_darurat" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Sumber Mengetahui UC PSC</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_lain'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.sumber_info || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_lain'" x-cloak>
                                                            @include('clients.partials.dossier-edit-sumber-info')
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Preferensi Proses Konseling</label>
                                                        <div x-show="editingFormCard !== 'pernikahan_lain'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.preferensi_konseling || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'pernikahan_lain'" x-cloak>
                                                            @include('clients.partials.dossier-edit-radio', [
                                                                'model' => 'editFormAnswers.preferensi_konseling',
                                                                'name' => 'dossier_pernikahan_preferensi_konseling',
                                                                'options' => ['Online melalui Zoom', 'Offline di UCPSC'],
                                                            ])
                                                        </div>
                                                    </div>
                                            <div x-show="editingFormCard === 'pernikahan_lain'" x-cloak class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                                                    <button type="button" 
                                                            @click="cancelEditFormCard()"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs transition cursor-pointer shadow-xs">
                                                        Batal
                                                    </button>
                                                    <button type="button" 
                                                            @click="saveFormCard('pernikahan_lain')"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                        <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                {{-- VIEW DOSSIER: FORMULIR KONSELING ANAK --}}
                                <template x-if="selectedForm.form_type === 'anak'">
                                    <div class="space-y-6">
                                        {{-- KARTU: LEMBAR PERSETUJUAN (INFORMED CONSENT) --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA]">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Lembar Persetujuan (Informed Consent)</span>
                                                </h4>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-4">
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Status Persetujuan</label>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex flex-col justify-center">
                                                        <div class="flex items-center gap-2 mt-1">
                                                        <svg class="w-4 h-4 text-emerald-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                                            <polyline points="20 6 9 17 4 12"></polyline>
                                                        </svg>
                                                        <span class="text-black text-sm font-medium whitespace-pre-wrap break-words" x-text="selectedForm.consent_agreed ? 'Setuju' : (selectedForm.answers.consent_agree || 'Setuju')"></span>
                                                    </div>
                                                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">Klien menyatakan telah membaca, memahami, dan menyetujui seluruh ketentuan layanan konseling UC PSC.</p>
                                                    </div>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Waktu Pengisian Form</label>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center justify-between gap-2 text-sm font-medium text-black">
                                                        <div x-text="formatFormSubmissionDate(selectedForm.created_at || selectedForm.consent_agreed_at)"></div>
                                                        <div x-text="formatFormSubmissionTime(selectedForm.created_at || selectedForm.consent_agreed_at)"></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        {{-- KARTU: DATA DIRI ANAK --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Data Diri Anak</span>
                                                </h4>
                                                <div class="flex items-center gap-2">
                                                    <button type="button" 
                                                            x-show="canEditClientDossier && editingFormCard !== 'anak_datadiri'" 
                                                            @click="startEditFormCard('anak_datadiri')"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold backdrop-blur-md transition shadow-xs cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                        <span>Ubah</span>
                                                    </button>
                                                    <template x-if="editingFormCard === 'anak_datadiri'">
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" 
                                                                    @click="cancelEditFormCard()"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep text-xs font-semibold border border-[#D9C2F0] transition shadow-xs cursor-pointer">
                                                                Batal
                                                            </button>
                                                            <button type="button" 
                                                                    @click="saveFormCard('anak_datadiri')"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold border border-white/30 transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                                <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan'"></span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-4">
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Nama Lengkap Anak</label>
                                                        <div x-show="editingFormCard !== 'anak_datadiri'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.nama_lengkap || selectedForm.client_name || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'anak_datadiri'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.nama_lengkap" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Jenis Kelamin Anak</label>
                                                        <div x-show="editingFormCard !== 'anak_datadiri'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.jenis_kelamin || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'anak_datadiri'" x-cloak>
                                                            <select x-model="editFormAnswers.jenis_kelamin" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                <option value="">-- Pilih Jenis Kelamin --</option>
                                                                <option value="Laki-Laki">Laki-Laki</option>
                                                                <option value="Perempuan">Perempuan</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Tempat, Tanggal Lahir</label>
                                                        <div x-show="editingFormCard !== 'anak_datadiri'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="formatBirthPlaceDate(selectedForm.answers.tempat_lahir, selectedForm.answers.tanggal_lahir, selectedForm.answers.tempat_tanggal_lahir) || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'anak_datadiri'" x-cloak>
                                                            <div class="grid grid-cols-2 gap-2">
                                                                <input type="text" x-model="editFormAnswers.tempat_lahir" placeholder="Kota Kelahiran" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                <input type="date" x-model="editFormAnswers.tanggal_lahir" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Urutan Kelahiran</label>
                                                        <div x-show="editingFormCard !== 'anak_datadiri'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.urutan_kelahiran || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'anak_datadiri'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.urutan_kelahiran" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Alamat Anak Sekarang</label>
                                                        <div x-show="editingFormCard !== 'anak_datadiri'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.alamat || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'anak_datadiri'" x-cloak>
                                                            <textarea x-model="editFormAnswers.alamat" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">No. Telp/HP</label>
                                                        <div x-show="editingFormCard !== 'anak_datadiri'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.phone || selectedForm.client_phone || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'anak_datadiri'" x-cloak>
                                                            <input type="tel" x-model="editFormAnswers.phone" inputmode="numeric" pattern="[0-9]*" title="Hanya boleh diisi angka (0-9)" @input="editFormAnswers.phone = $el.value.replace(/[^0-9]/g, ''); $el.value = editFormAnswers.phone" @keydown="if (!/[0-9]/.test($event.key) && !['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab', 'Home', 'End', 'Enter'].includes($event.key) && !$event.ctrlKey && !$event.metaKey) $event.preventDefault()" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Alamat Email</label>
                                                        <div x-show="editingFormCard !== 'anak_datadiri'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.email || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'anak_datadiri'" x-cloak>
                                                            <input type="email" x-model="editFormAnswers.email" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Agama/Kepercayaan</label>
                                                        <div x-show="editingFormCard !== 'anak_datadiri'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.agama || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'anak_datadiri'" x-cloak>
                                                            <select x-model="editFormAnswers.agama" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                <option value="">-- Pilih Agama --</option>
                                                                @foreach(config('form_options.id.religion') as $opt)
                                                                    <option value="{{ $opt }}">{{ $opt }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Suku Bangsa</label>
                                                        <div x-show="editingFormCard !== 'anak_datadiri'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.suku_bangsa || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'anak_datadiri'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.suku_bangsa" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Pendidikan Terakhir</label>
                                                        <div x-show="editingFormCard !== 'anak_datadiri'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.pendidikan_terakhir || selectedForm.answers.sekolah || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'anak_datadiri'" x-cloak>
                                                            <select x-model="editFormAnswers.pendidikan_terakhir" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                <option value="">-- Pilih Pendidikan --</option>
                                                                @foreach(config('form_options.id.education_child') as $opt)
                                                                    <option value="{{ $opt }}">{{ $opt }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Status Pernikahan Orang Tua</label>
                                                        <div x-show="editingFormCard !== 'anak_datadiri'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.status_pernikahan_ortu || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'anak_datadiri'" x-cloak>
                                                            <select x-model="editFormAnswers.status_pernikahan_ortu" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                <option value="">-- Pilih Status --</option>
                                                                @foreach(config('form_options.id.parent_marital_status') as $opt)
                                                                    <option value="{{ $opt }}">{{ $opt }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Alasan Anak Anda Membutuhkan Konseling</label>
                                                        <div x-show="editingFormCard !== 'anak_datadiri'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.alasan_konseling || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'anak_datadiri'" x-cloak>
                                                            <textarea x-model="editFormAnswers.alasan_konseling" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                            <div x-show="editingFormCard === 'anak_datadiri'" x-cloak class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                                                    <button type="button" 
                                                            @click="cancelEditFormCard()"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs transition cursor-pointer shadow-xs">
                                                        Batal
                                                    </button>
                                                    <button type="button" 
                                                            @click="saveFormCard('anak_datadiri')"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                        <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        {{-- KARTU: DATA ORANG TUA (AYAH & IBU) --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Data Orang Tua</span>
                                                </h4>
                                                <div class="flex items-center gap-2">
                                                    <button type="button" 
                                                            x-show="canEditClientDossier && editingFormCard !== 'anak_orangtua'" 
                                                            @click="startEditFormCard('anak_orangtua')"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold backdrop-blur-md transition shadow-xs cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                        <span>Ubah</span>
                                                    </button>
                                                    <template x-if="editingFormCard === 'anak_orangtua'">
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" 
                                                                    @click="cancelEditFormCard()"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep text-xs font-semibold border border-[#D9C2F0] transition shadow-xs cursor-pointer">
                                                                Batal
                                                            </button>
                                                            <button type="button" 
                                                                    @click="saveFormCard('anak_orangtua')"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold border border-white/30 transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                                <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan'"></span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-6">
                                                @foreach([['prefix' => 'ayah', 'label' => 'Ayah'], ['prefix' => 'ibu', 'label' => 'Ibu']] as $parent)
                                                @php $pr = $parent['prefix']; $pl = $parent['label']; @endphp
                                                <div class="space-y-4 {{ $pr === 'ibu' ? 'pt-4 border-t border-[#F3EAFB]' : '' }}">
                                                    <span class="text-sm font-bold text-slate-700 uppercase tracking-wider block">Data {{ $pl }}</span>
                                                    <div class="grid grid-cols-1 gap-4">
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">Nama {{ $pl }}</label>
                                                            <div x-show="editingFormCard !== 'anak_orangtua'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['nama_{{ $pr }}'] || '-'"></div>
                                                            <div x-show="editingFormCard === 'anak_orangtua'" x-cloak>
                                                                <input type="text" x-model="editFormAnswers['nama_{{ $pr }}']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">Jenis Kelamin {{ $pl }}</label>
                                                            <div x-show="editingFormCard !== 'anak_orangtua'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['jenis_kelamin_{{ $pr }}'] || '-'"></div>
                                                            <div x-show="editingFormCard === 'anak_orangtua'" x-cloak>
                                                                <select x-model="editFormAnswers['jenis_kelamin_{{ $pr }}']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                    <option value="">-- Pilih Jenis Kelamin --</option>
                                                                    <option value="Laki-Laki">Laki-Laki</option>
                                                                    <option value="Perempuan">Perempuan</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">Usia {{ $pl }}</label>
                                                            <div x-show="editingFormCard !== 'anak_orangtua'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['usia_{{ $pr }}'] || '-'"></div>
                                                            <div x-show="editingFormCard === 'anak_orangtua'" x-cloak>
                                                                <input type="text" x-model="editFormAnswers['usia_{{ $pr }}']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">Pendidikan Terakhir {{ $pl }}</label>
                                                            <div x-show="editingFormCard !== 'anak_orangtua'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['pendidikan_{{ $pr }}'] || '-'"></div>
                                                            <div x-show="editingFormCard === 'anak_orangtua'" x-cloak>
                                                                <select x-model="editFormAnswers['pendidikan_{{ $pr }}']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                    <option value="">-- Pilih Pendidikan --</option>
                                                                    @foreach(config('form_options.id.education_adult') as $opt)
                                                                        <option value="{{ $opt }}">{{ $opt }}</option>
                                                                    @endforeach
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">Pekerjaan {{ $pl }}</label>
                                                            <div x-show="editingFormCard !== 'anak_orangtua'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['pekerjaan_{{ $pr }}'] || '-'"></div>
                                                            <div x-show="editingFormCard === 'anak_orangtua'" x-cloak>
                                                                <input type="text" x-model="editFormAnswers['pekerjaan_{{ $pr }}']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">Agama/Kepercayaan {{ $pl }}</label>
                                                            <div x-show="editingFormCard !== 'anak_orangtua'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['agama_{{ $pr }}'] || '-'"></div>
                                                            <div x-show="editingFormCard === 'anak_orangtua'" x-cloak>
                                                                <select x-model="editFormAnswers['agama_{{ $pr }}']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                    <option value="">-- Pilih Agama --</option>
                                                                    @foreach(config('form_options.id.religion') as $opt)
                                                                        <option value="{{ $opt }}">{{ $opt }}</option>
                                                                    @endforeach
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">Urutan Kelahiran {{ $pl }}</label>
                                                            <div x-show="editingFormCard !== 'anak_orangtua'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['urutan_kelahiran_{{ $pr }}'] || '-'"></div>
                                                            <div x-show="editingFormCard === 'anak_orangtua'" x-cloak>
                                                                <input type="text" x-model="editFormAnswers['urutan_kelahiran_{{ $pr }}']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">No. Telp/HP {{ $pl }}</label>
                                                            <div x-show="editingFormCard !== 'anak_orangtua'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['phone_{{ $pr }}'] || '-'"></div>
                                                            <div x-show="editingFormCard === 'anak_orangtua'" x-cloak>
                                                                <input type="tel" x-model="editFormAnswers['phone_{{ $pr }}']" inputmode="numeric" pattern="[0-9]*" title="Hanya boleh diisi angka (0-9)" @input="editFormAnswers['phone_{{ $pr }}'] = $el.value.replace(/[^0-9]/g, ''); $el.value = editFormAnswers['phone_{{ $pr }}']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">Alamat {{ $pl }}</label>
                                                            <div x-show="editingFormCard !== 'anak_orangtua'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers['alamat_{{ $pr }}'] || '-'"></div>
                                                            <div x-show="editingFormCard === 'anak_orangtua'" x-cloak>
                                                                <textarea x-model="editFormAnswers['alamat_{{ $pr }}']" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">Pernikahan {{ $pl }} ke-</label>
                                                            <div x-show="editingFormCard !== 'anak_orangtua'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['pernikahan_{{ $pr }}_ke'] || '-'"></div>
                                                            <div x-show="editingFormCard === 'anak_orangtua'" x-cloak>
                                                                <input type="text" x-model="editFormAnswers['pernikahan_{{ $pr }}_ke']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">Jumlah Anak {{ $pl }}</label>
                                                            <div x-show="editingFormCard !== 'anak_orangtua'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['jumlah_anak_{{ $pr }}'] || '-'"></div>
                                                            <div x-show="editingFormCard === 'anak_orangtua'" x-cloak>
                                                                <input type="text" x-model="editFormAnswers['jumlah_anak_{{ $pr }}']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">Status Pernikahan {{ $pl }}</label>
                                                            <div x-show="editingFormCard !== 'anak_orangtua'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['status_nikah_{{ $pr }}'] || '-'"></div>
                                                            <div x-show="editingFormCard === 'anak_orangtua'" x-cloak>
                                                                <select x-model="editFormAnswers['status_nikah_{{ $pr }}']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                    <option value="">-- Pilih Status --</option>
                                                                    @foreach(config('form_options.id.parent_marital_status') as $opt)
                                                                        <option value="{{ $opt }}">{{ $opt }}</option>
                                                                    @endforeach
                                                                </select>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                @endforeach
                                                <template x-if="selectedForm.answers.keterangan_orang_tua">
                                                    <div class="pt-4 border-t border-[#F3EAFB]">
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Keterangan Tambahan Orang Tua (Arsip)</label>
                                                        <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.keterangan_orang_tua"></div>
                                                    </div>
                                                </template>
                                                <div x-show="editingFormCard === 'anak_orangtua'" x-cloak class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                                                    <button type="button" 
                                                            @click="cancelEditFormCard()"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs transition cursor-pointer shadow-xs">
                                                        Batal
                                                    </button>
                                                    <button type="button" 
                                                            @click="saveFormCard('anak_orangtua')"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                        <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        {{-- KARTU: DATA KONDISI PSIKOLOGIS ANAK --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Data Kondisi Psikologis Anak</span>
                                                </h4>
                                                <div class="flex items-center gap-2">
                                                    <button type="button" 
                                                            x-show="canEditClientDossier && editingFormCard !== 'anak_psikologis'" 
                                                            @click="startEditFormCard('anak_psikologis')"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold backdrop-blur-md transition shadow-xs cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                        <span>Ubah</span>
                                                    </button>
                                                    <template x-if="editingFormCard === 'anak_psikologis'">
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" 
                                                                    @click="cancelEditFormCard()"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep text-xs font-semibold border border-[#D9C2F0] transition shadow-xs cursor-pointer">
                                                                Batal
                                                            </button>
                                                            <button type="button" 
                                                                    @click="saveFormCard('anak_psikologis')"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold border border-white/30 transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                                <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan'"></span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-4">
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Gambarkan Kondisi Anak Anda Saat Ini</label>
                                                        <div x-show="editingFormCard !== 'anak_psikologis'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.kondisi_anak_saat_ini || selectedForm.answers.kondisi_saat_ini || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'anak_psikologis'" x-cloak>
                                                            <textarea x-model="editFormAnswers.kondisi_anak_saat_ini" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Hal-Hal dalam Hidup Anak Anda yang Ingin Ditingkatkan</label>
                                                        <div x-show="editingFormCard !== 'anak_psikologis'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.hal_ingin_ditingkatkan || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'anak_psikologis'" x-cloak>
                                                            <textarea x-model="editFormAnswers.hal_ingin_ditingkatkan" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Karakter Kepribadian Anak</label>
                                                        <div x-show="editingFormCard !== 'anak_psikologis'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.karakter_anak || selectedForm.answers.karakter_kepribadian || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'anak_psikologis'" x-cloak>
                                                            <textarea x-model="editFormAnswers.karakter_anak" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Prestasi Anak</label>
                                                        <div x-show="editingFormCard !== 'anak_psikologis'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.prestasi_anak || selectedForm.answers.prestasi || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'anak_psikologis'" x-cloak>
                                                            <textarea x-model="editFormAnswers.prestasi_anak" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Ketakutan atau Phobia yang Dimiliki Anak</label>
                                                        <div x-show="editingFormCard !== 'anak_psikologis'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.ketakutan_phobia || selectedForm.answers.ketakutan_anak || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'anak_psikologis'" x-cloak>
                                                            <textarea x-model="editFormAnswers.ketakutan_phobia" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Riwayat Hidup Anak yang Menimbulkan Trauma</label>
                                                        <div x-show="editingFormCard !== 'anak_psikologis'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.riwayat_trauma || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'anak_psikologis'" x-cloak>
                                                            <textarea x-model="editFormAnswers.riwayat_trauma" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Riwayat Kesehatan Anak</label>
                                                        <div x-show="editingFormCard !== 'anak_psikologis'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.riwayat_kesehatan || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'anak_psikologis'" x-cloak>
                                                            <textarea x-model="editFormAnswers.riwayat_kesehatan" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                            <div x-show="editingFormCard === 'anak_psikologis'" x-cloak class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                                                    <button type="button" 
                                                            @click="cancelEditFormCard()"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs transition cursor-pointer shadow-xs">
                                                        Batal
                                                    </button>
                                                    <button type="button" 
                                                            @click="saveFormCard('anak_psikologis')"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                        <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        {{-- KARTU: GAMBARAN RELASI ANAK --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Gambaran Relasi Anak</span>
                                                </h4>
                                                <div class="flex items-center gap-2">
                                                    <button type="button" 
                                                            x-show="canEditClientDossier && editingFormCard !== 'anak_relasi'" 
                                                            @click="startEditFormCard('anak_relasi')"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold backdrop-blur-md transition shadow-xs cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                        <span>Ubah</span>
                                                    </button>
                                                    <template x-if="editingFormCard === 'anak_relasi'">
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" 
                                                                    @click="cancelEditFormCard()"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep text-xs font-semibold border border-[#D9C2F0] transition shadow-xs cursor-pointer">
                                                                Batal
                                                            </button>
                                                            <button type="button" 
                                                                    @click="saveFormCard('anak_relasi')"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold border border-white/30 transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                                <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan'"></span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-4">
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Relasi Anak dengan Ayah</label>
                                                        <div x-show="editingFormCard !== 'anak_relasi'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.relasi_ayah || selectedForm.answers.relasi_dengan_ayah || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'anak_relasi'" x-cloak>
                                                            <textarea x-model="editFormAnswers.relasi_ayah" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Relasi Anak dengan Ibu</label>
                                                        <div x-show="editingFormCard !== 'anak_relasi'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.relasi_ibu || selectedForm.answers.relasi_dengan_ibu || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'anak_relasi'" x-cloak>
                                                            <textarea x-model="editFormAnswers.relasi_ibu" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Relasi Anak dengan Saudara</label>
                                                        <div x-show="editingFormCard !== 'anak_relasi'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.relasi_saudara || selectedForm.answers.relasi_dengan_saudara || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'anak_relasi'" x-cloak>
                                                            <textarea x-model="editFormAnswers.relasi_saudara" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Relasi Anak dengan Teman Sebaya / Sekolah</label>
                                                        <div x-show="editingFormCard !== 'anak_relasi'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.relasi_teman || selectedForm.answers.relasi_dengan_teman || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'anak_relasi'" x-cloak>
                                                            <textarea x-model="editFormAnswers.relasi_teman" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                            <div x-show="editingFormCard === 'anak_relasi'" x-cloak class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                                                    <button type="button" 
                                                            @click="cancelEditFormCard()"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs transition cursor-pointer shadow-xs">
                                                        Batal
                                                    </button>
                                                    <button type="button" 
                                                            @click="saveFormCard('anak_relasi')"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                        <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        {{-- KARTU: LAIN-LAIN & PREFERENSI LAYANAN --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Lain-Lain & Preferensi Layanan</span>
                                                </h4>
                                                <div class="flex items-center gap-2">
                                                    <button type="button" 
                                                            x-show="canEditClientDossier && editingFormCard !== 'anak_lain'" 
                                                            @click="startEditFormCard('anak_lain')"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold backdrop-blur-md transition shadow-xs cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                        <span>Ubah</span>
                                                    </button>
                                                    <template x-if="editingFormCard === 'anak_lain'">
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" 
                                                                    @click="cancelEditFormCard()"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep text-xs font-semibold border border-[#D9C2F0] transition shadow-xs cursor-pointer">
                                                                Batal
                                                            </button>
                                                            <button type="button" 
                                                                    @click="saveFormCard('anak_lain')"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold border border-white/30 transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                                <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan'"></span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-4">
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Pernah Konseling Sebelumnya?</label>
                                                        <div x-show="editingFormCard !== 'anak_lain'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.pernah_konseling || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'anak_lain'" x-cloak>
                                                            @include('clients.partials.dossier-edit-radio', [
                                                                'model' => 'editFormAnswers.pernah_konseling',
                                                                'name' => 'dossier_anak_pernah_konseling',
                                                                'options' => ['Ya', 'Tidak'],
                                                            ])
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Nama Konselor yang Menangani</label>
                                                        <div x-show="editingFormCard !== 'anak_lain'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.nama_konselor_lama || selectedForm.answers.nama_konselor || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'anak_lain'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.nama_konselor_lama" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Kontak Darurat (Nama, Relasi, No. Telepon)</label>
                                                        <div x-show="editingFormCard !== 'anak_lain'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.kontak_darurat || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'anak_lain'" x-cloak>
                                                            <textarea x-model="editFormAnswers.kontak_darurat" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Sumber Mengetahui UC PSC</label>
                                                        <div x-show="editingFormCard !== 'anak_lain'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.sumber_info || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'anak_lain'" x-cloak>
                                                            @include('clients.partials.dossier-edit-sumber-info')
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Preferensi Proses Konseling</label>
                                                        <div x-show="editingFormCard !== 'anak_lain'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.preferensi_konseling || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'anak_lain'" x-cloak>
                                                            @include('clients.partials.dossier-edit-radio', [
                                                                'model' => 'editFormAnswers.preferensi_konseling',
                                                                'name' => 'dossier_anak_preferensi_konseling',
                                                                'options' => ['Online melalui Zoom', 'Offline di UCPSC'],
                                                            ])
                                                        </div>
                                                    </div>
                                            <div x-show="editingFormCard === 'anak_lain'" x-cloak class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                                                    <button type="button" 
                                                            @click="cancelEditFormCard()"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs transition cursor-pointer shadow-xs">
                                                        Batal
                                                    </button>
                                                    <button type="button" 
                                                            @click="saveFormCard('anak_lain')"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                        <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                {{-- VIEW DOSSIER: FORMULIR NON-INDUSTRI --}}
                                <template x-if="selectedForm.form_type === 'non_industri'">
                                    <div class="space-y-6">
                                        {{-- KARTU: LEMBAR PERNYATAAN KEJUJURAN --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA]">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Lembar Pernyataan Kejujuran</span>
                                                </h4>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-4">
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Status Persetujuan</label>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex flex-col justify-center">
                                                        <div class="flex items-center gap-2 mt-1">
                                                        <svg class="w-4 h-4 text-emerald-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                                            <polyline points="20 6 9 17 4 12"></polyline>
                                                        </svg>
                                                        <span class="text-black text-sm font-medium whitespace-pre-wrap break-words" x-text="selectedForm.consent_agreed ? 'Setuju' : (selectedForm.answers.consent_agree || 'Setuju')"></span>
                                                    </div>
                                                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">"Semua keterangan yang saya berikan dalam Formulir Riwayat Hidup ini, saya buat dengan jujur dan sungguh-sungguh."</p>
                                                    </div>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Waktu Pengisian Form</label>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center justify-between gap-2 text-sm font-medium text-black">
                                                        <div x-text="formatFormSubmissionDate(selectedForm.created_at || selectedForm.consent_agreed_at)"></div>
                                                        <div x-text="formatFormSubmissionTime(selectedForm.created_at || selectedForm.consent_agreed_at)"></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        {{-- KARTU: DATA IDENTITAS & DIRI KLIEN --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Data Identitas & Diri Klien</span>
                                                </h4>
                                                <div class="flex items-center gap-2">
                                                    <button type="button" 
                                                            x-show="canEditClientDossier && editingFormCard !== 'non_industri_identitas'" 
                                                            @click="startEditFormCard('non_industri_identitas')"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold backdrop-blur-md transition shadow-xs cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                        <span>Ubah</span>
                                                    </button>
                                                    <template x-if="editingFormCard === 'non_industri_identitas'">
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" 
                                                                    @click="cancelEditFormCard()"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep text-xs font-semibold border border-[#D9C2F0] transition shadow-xs cursor-pointer">
                                                                Batal
                                                            </button>
                                                            <button type="button" 
                                                                    @click="saveFormCard('non_industri_identitas')"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold border border-white/30 transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                                <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan'"></span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-4">
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Nama Lengkap</label>
                                                        <div x-show="editingFormCard !== 'non_industri_identitas'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.nama_lengkap || selectedForm.client_name || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'non_industri_identitas'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.nama_lengkap" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Jenis Kelamin</label>
                                                        <div x-show="editingFormCard !== 'non_industri_identitas'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.jenis_kelamin || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'non_industri_identitas'" x-cloak>
                                                            <select x-model="editFormAnswers.jenis_kelamin" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
    <option value="">-- Pilih Jenis Kelamin --</option>
    <option value="Laki-Laki">Laki-Laki</option>
    <option value="Perempuan">Perempuan</option>
</select>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Tempat, Tanggal Lahir</label>
                                                        <div x-show="editingFormCard !== 'non_industri_identitas'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="formatBirthPlaceDate(selectedForm.answers.tempat_lahir, selectedForm.answers.tanggal_lahir, selectedForm.answers.tempat_tanggal_lahir) || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'non_industri_identitas'" x-cloak>
                                                            <div class="grid grid-cols-2 gap-2">
    <input type="text" x-model="editFormAnswers.tempat_lahir" placeholder="Kota Kelahiran" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
    <input type="date" x-model="editFormAnswers.tanggal_lahir" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
</div>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Urutan Kelahiran</label>
                                                        <div x-show="editingFormCard !== 'non_industri_identitas'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.urutan_kelahiran || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'non_industri_identitas'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.urutan_kelahiran" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Asal Kota</label>
                                                        <div x-show="editingFormCard !== 'non_industri_identitas'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.asal_kota || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'non_industri_identitas'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.asal_kota" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Alamat Sekarang</label>
                                                        <div x-show="editingFormCard !== 'non_industri_identitas'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.alamat_sekarang || selectedForm.answers.alamat || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'non_industri_identitas'" x-cloak>
                                                            <textarea x-model="editFormAnswers.alamat_sekarang" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">No. Telp/HP</label>
                                                        <div x-show="editingFormCard !== 'non_industri_identitas'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.phone || selectedForm.client_phone || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'non_industri_identitas'" x-cloak>
                                                            <input type="tel" x-model="editFormAnswers.phone" inputmode="numeric" pattern="[0-9]*" title="Hanya boleh diisi angka (0-9)" @input="editFormAnswers.phone = $el.value.replace(/[^0-9]/g, ''); $el.value = editFormAnswers.phone" @keydown="if (!/[0-9]/.test($event.key) && !['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab', 'Home', 'End', 'Enter'].includes($event.key) && !$event.ctrlKey && !$event.metaKey) $event.preventDefault()" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Alamat Email</label>
                                                        <div x-show="editingFormCard !== 'non_industri_identitas'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.email || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'non_industri_identitas'" x-cloak>
                                                            <input type="email" x-model="editFormAnswers.email" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Agama/Kepercayaan</label>
                                                        <div x-show="editingFormCard !== 'non_industri_identitas'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.agama || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'non_industri_identitas'" x-cloak>
                                                            <select x-model="editFormAnswers.agama" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                <option value="">-- Pilih Agama --</option>
                                                                @foreach(config('form_options.id.religion') as $opt)
                                                                    <option value="{{ $opt }}">{{ $opt }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Suku Bangsa</label>
                                                        <div x-show="editingFormCard !== 'non_industri_identitas'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.suku_bangsa || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'non_industri_identitas'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.suku_bangsa" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Pendidikan Terakhir</label>
                                                        <div x-show="editingFormCard !== 'non_industri_identitas'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.pendidikan_terakhir || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'non_industri_identitas'" x-cloak>
                                                            <select x-model="editFormAnswers.pendidikan_terakhir" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                <option value="">-- Pilih Pendidikan --</option>
                                                                @foreach(config('form_options.id.education_child') as $opt)
                                                                    <option value="{{ $opt }}">{{ $opt }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    </div>
                                            <div x-show="editingFormCard === 'non_industri_identitas'" x-cloak class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                                                    <button type="button" 
                                                            @click="cancelEditFormCard()"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs transition cursor-pointer shadow-xs">
                                                        Batal
                                                    </button>
                                                    <button type="button" 
                                                            @click="saveFormCard('non_industri_identitas')"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                        <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        {{-- KARTU: DATA KELUARGA (ORANG TUA & SAUDARA) --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Susunan Anggota Keluarga</span>
                                                </h4>
                                                <div class="flex items-center gap-2">
                                                    <button type="button" 
                                                            x-show="canEditClientDossier && editingFormCard !== 'non_industri_keluarga'" 
                                                            @click="startEditFormCard('non_industri_keluarga')"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold backdrop-blur-md transition shadow-xs cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                        <span>Ubah</span>
                                                    </button>
                                                    <template x-if="editingFormCard === 'non_industri_keluarga'">
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" 
                                                                    @click="cancelEditFormCard()"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep text-xs font-semibold border border-[#D9C2F0] transition shadow-xs cursor-pointer">
                                                                Batal
                                                            </button>
                                                            <button type="button" 
                                                                    @click="saveFormCard('non_industri_keluarga')"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold border border-white/30 transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                                <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan'"></span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-6">
                                                @foreach([['pr' => 'ayah', 'lbl' => 'Ayah'], ['pr' => 'ibu', 'lbl' => 'Ibu']] as $par)
                                                <div class="space-y-4 {{ $par['pr'] === 'ibu' ? 'pt-4 border-t border-[#F3EAFB]' : '' }}">
                                                    <span class="text-sm font-bold text-slate-700 uppercase tracking-wider block">Profil {{ $par['lbl'] }}</span>
                                                    <div class="grid grid-cols-1 gap-4">
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">Nama {{ $par['lbl'] }}</label>
                                                            <div x-show="editingFormCard !== 'non_industri_keluarga'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['{{ $par['pr'] }}_nama'] || selectedForm.answers['nama_{{ $par['pr'] }}'] || '-'"></div>
                                                            <div x-show="editingFormCard === 'non_industri_keluarga'" x-cloak>
                                                                <input type="text" x-model="editFormAnswers['{{ $par['pr'] }}_nama']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">Jenis Kelamin {{ $par['lbl'] }}</label>
                                                            <div x-show="editingFormCard !== 'non_industri_keluarga'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['{{ $par['pr'] }}_jenis_kelamin'] || '-'"></div>
                                                            <div x-show="editingFormCard === 'non_industri_keluarga'" x-cloak>
                                                                <select x-model="editFormAnswers['{{ $par['pr'] }}_jenis_kelamin']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                    <option value="">-- Pilih Jenis Kelamin --</option>
                                                                    <option value="Laki-Laki">Laki-Laki</option>
                                                                    <option value="Perempuan">Perempuan</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">Usia {{ $par['lbl'] }}</label>
                                                            <div x-show="editingFormCard !== 'non_industri_keluarga'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['{{ $par['pr'] }}_usia'] || selectedForm.answers['usia_{{ $par['pr'] }}'] || '-'"></div>
                                                            <div x-show="editingFormCard === 'non_industri_keluarga'" x-cloak>
                                                                <input type="text" x-model="editFormAnswers['{{ $par['pr'] }}_usia']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">Pendidikan {{ $par['lbl'] }}</label>
                                                            <div x-show="editingFormCard !== 'non_industri_keluarga'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['{{ $par['pr'] }}_pendidikan'] || selectedForm.answers['pendidikan_{{ $par['pr'] }}'] || '-'"></div>
                                                            <div x-show="editingFormCard === 'non_industri_keluarga'" x-cloak>
                                                                <select x-model="editFormAnswers['{{ $par['pr'] }}_pendidikan']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                    <option value="">-- Pilih Pendidikan --</option>
                                                                    @foreach(config('form_options.id.education_adult') as $opt)
                                                                        <option value="{{ $opt }}">{{ $opt }}</option>
                                                                    @endforeach
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">Pekerjaan {{ $par['lbl'] }}</label>
                                                            <div x-show="editingFormCard !== 'non_industri_keluarga'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['{{ $par['pr'] }}_pekerjaan'] || selectedForm.answers['pekerjaan_{{ $par['pr'] }}'] || '-'"></div>
                                                            <div x-show="editingFormCard === 'non_industri_keluarga'" x-cloak>
                                                                <input type="text" x-model="editFormAnswers['{{ $par['pr'] }}_pekerjaan']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                @endforeach

                                                <div class="space-y-4 pt-4 border-t border-[#F3EAFB]">
                                                    <span class="text-sm font-bold text-slate-700 uppercase tracking-wider block">Saudara Kandung (1 s.d. 5)</span>
                                                    @foreach(range(1, 5) as $sdrNum)
                                                    <div class="p-4 sm:p-5 bg-slate-50 rounded-xl border border-slate-100 space-y-3"
                                                         x-show="editingFormCard === 'non_industri_keluarga' || selectedForm.answers['saudara_{{ $sdrNum }}_nama']">
                                                        <span class="text-xs font-semibold text-slate-600 uppercase block">Saudara {{ $sdrNum }}</span>
                                                        <div class="grid grid-cols-1 gap-3">
                                                            <div>
                                                                <label class="block text-xs font-medium text-slate-500 mb-1">Nama</label>
                                                                <div x-show="editingFormCard !== 'non_industri_keluarga'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['saudara_{{ $sdrNum }}_nama'] || '-'"></div>
                                                                <div x-show="editingFormCard === 'non_industri_keluarga'" x-cloak>
                                                                    <input type="text" x-model="editFormAnswers['saudara_{{ $sdrNum }}_nama']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] text-sm font-medium text-black min-h-[42px] bg-white">
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <label class="block text-xs font-medium text-slate-500 mb-1">Jenis Kelamin & Usia</label>
                                                                <div x-show="editingFormCard !== 'non_industri_keluarga'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="(selectedForm.answers['saudara_{{ $sdrNum }}_jenis_kelamin'] || '-') + ' | ' + (selectedForm.answers['saudara_{{ $sdrNum }}_usia'] || '-')"></div>
                                                                <div x-show="editingFormCard === 'non_industri_keluarga'" x-cloak class="grid grid-cols-2 gap-2">
                                                                    <select x-model="editFormAnswers['saudara_{{ $sdrNum }}_jenis_kelamin']" class="w-full px-3 py-2.5 rounded-lg border border-[#D9C2F0] text-sm font-medium text-black min-h-[42px] bg-white">
                                                                        <option value="">-- Pilih --</option>
                                                                        <option value="Laki-Laki">Laki-Laki</option>
                                                                        <option value="Perempuan">Perempuan</option>
                                                                    </select>
                                                                    <input type="text" x-model="editFormAnswers['saudara_{{ $sdrNum }}_usia']" placeholder="Usia" class="w-full px-3 py-2.5 rounded-lg border border-[#D9C2F0] text-sm font-medium text-black min-h-[42px] bg-white">
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <label class="block text-xs font-medium text-slate-500 mb-1">Pendidikan</label>
                                                                <div x-show="editingFormCard !== 'non_industri_keluarga'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['saudara_{{ $sdrNum }}_pendidikan'] || '-'"></div>
                                                                <div x-show="editingFormCard === 'non_industri_keluarga'" x-cloak>
                                                                    <select x-model="editFormAnswers['saudara_{{ $sdrNum }}_pendidikan']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                        <option value="">-- Pilih Pendidikan --</option>
                                                                        @foreach(config('form_options.id.education_child') as $opt)
                                                                            <option value="{{ $opt }}">{{ $opt }}</option>
                                                                        @endforeach
                                                                        <template x-if="editFormAnswers['saudara_{{ $sdrNum }}_pendidikan'] && !@js(config('form_options.id.education_child')).includes(editFormAnswers['saudara_{{ $sdrNum }}_pendidikan'])">
                                                                            <option :value="editFormAnswers['saudara_{{ $sdrNum }}_pendidikan']" x-text="editFormAnswers['saudara_{{ $sdrNum }}_pendidikan']"></option>
                                                                        </template>
                                                                    </select>
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <label class="block text-xs font-medium text-slate-500 mb-1">Pekerjaan</label>
                                                                <div x-show="editingFormCard !== 'non_industri_keluarga'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['saudara_{{ $sdrNum }}_pekerjaan'] || '-'"></div>
                                                                <div x-show="editingFormCard === 'non_industri_keluarga'" x-cloak>
                                                                    <input type="text" x-model="editFormAnswers['saudara_{{ $sdrNum }}_pekerjaan']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] text-sm font-medium text-black min-h-[42px] bg-white">
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    @endforeach
                                                    <div x-show="editingFormCard !== 'non_industri_keluarga' && !selectedForm.answers.saudara_1_nama && !selectedForm.answers.saudara_2_nama"
                                                         class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-slate-500">
                                                        Tidak ada catatan saudara kandung.
                                                    </div>
                                                </div>

                                                <div x-show="editingFormCard === 'non_industri_keluarga'" x-cloak class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                                                    <button type="button" @click="cancelEditFormCard()" :disabled="isSavingFormCard" class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs transition cursor-pointer shadow-xs">Batal</button>
                                                    <button type="button" @click="saveFormCard('non_industri_keluarga')" :disabled="isSavingFormCard" class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                        <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- KARTU: RIWAYAT PENDIDIKAN FORMAL, NON-FORMAL, ORGANISASI & PRESTASI --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Riwayat Pendidikan, Organisasi & Prestasi</span>
                                                </h4>
                                                <div class="flex items-center gap-2">
                                                    <button type="button" x-show="canEditClientDossier && editingFormCard !== 'non_industri_pendidikan'" @click="startEditFormCard('non_industri_pendidikan')" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold backdrop-blur-md transition shadow-xs cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                        <span>Ubah</span>
                                                    </button>
                                                    <template x-if="editingFormCard === 'non_industri_pendidikan'">
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" @click="cancelEditFormCard()" :disabled="isSavingFormCard" class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep text-xs font-semibold border border-[#D9C2F0] transition shadow-xs cursor-pointer">Batal</button>
                                                            <button type="button" @click="saveFormCard('non_industri_pendidikan')" :disabled="isSavingFormCard" class="px-3 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold border border-white/30 transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                                <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan'"></span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-5">
                                                <div class="space-y-3">
                                                    <span class="text-sm font-bold text-slate-700 uppercase tracking-wider block">Pendidikan Formal (Sekolah 1 s.d. 5)</span>
                                                    @foreach(range(1, 5) as $eduNum)
                                                    <div class="p-4 bg-slate-50 rounded-xl border border-slate-100 space-y-3"
                                                         x-show="editingFormCard === 'non_industri_pendidikan' || selectedForm.answers['nama_sekolah_{{ $eduNum }}']">
                                                        <span class="text-xs font-semibold text-slate-600 uppercase block">Sekolah {{ $eduNum }}</span>
                                                        <div class="grid grid-cols-1 gap-3">
                                                            <div>
                                                                <label class="block text-xs font-medium text-slate-500 mb-1">Nama Sekolah</label>
                                                                <div x-show="editingFormCard !== 'non_industri_pendidikan'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['nama_sekolah_{{ $eduNum }}'] || '-'"></div>
                                                                <div x-show="editingFormCard === 'non_industri_pendidikan'" x-cloak>
                                                                    <input type="text" x-model="editFormAnswers['nama_sekolah_{{ $eduNum }}']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] text-sm font-medium text-black min-h-[42px] bg-white">
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <label class="block text-xs font-medium text-slate-500 mb-1">Kota</label>
                                                                <div x-show="editingFormCard !== 'non_industri_pendidikan'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['kota_sekolah_{{ $eduNum }}'] || '-'"></div>
                                                                <div x-show="editingFormCard === 'non_industri_pendidikan'" x-cloak>
                                                                    <input type="text" x-model="editFormAnswers['kota_sekolah_{{ $eduNum }}']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] text-sm font-medium text-black min-h-[42px] bg-white">
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <label class="block text-xs font-medium text-slate-500 mb-1">Tahun Masuk - Keluar</label>
                                                                <div x-show="editingFormCard !== 'non_industri_pendidikan'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="(selectedForm.answers['tahun_masuk_sekolah_{{ $eduNum }}'] || '-') + ' - ' + (selectedForm.answers['tahun_keluar_sekolah_{{ $eduNum }}'] || '-')"></div>
                                                                <div x-show="editingFormCard === 'non_industri_pendidikan'" x-cloak class="grid grid-cols-2 gap-2">
                                                                    <input type="text" x-model="editFormAnswers['tahun_masuk_sekolah_{{ $eduNum }}']" placeholder="Masuk" class="w-full px-3 py-2.5 rounded-lg border border-[#D9C2F0] text-sm font-medium text-black min-h-[42px] bg-white">
                                                                    <input type="text" x-model="editFormAnswers['tahun_keluar_sekolah_{{ $eduNum }}']" placeholder="Keluar" class="w-full px-3 py-2.5 rounded-lg border border-[#D9C2F0] text-sm font-medium text-black min-h-[42px] bg-white">
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <label class="block text-xs font-medium text-slate-500 mb-1">Keterangan / Jurusan</label>
                                                                <div x-show="editingFormCard !== 'non_industri_pendidikan'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['keterangan_sekolah_{{ $eduNum }}'] || '-'"></div>
                                                                <div x-show="editingFormCard === 'non_industri_pendidikan'" x-cloak>
                                                                    <input type="text" x-model="editFormAnswers['keterangan_sekolah_{{ $eduNum }}']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] text-sm font-medium text-black min-h-[42px] bg-white">
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    @endforeach
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Pernah Tidak Naik Kelas & Alasan</label>
                                                        <div x-show="editingFormCard !== 'non_industri_pendidikan'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.tidak_naik_kelas_alasan || '-'"></div>
                                                        <div x-show="editingFormCard === 'non_industri_pendidikan'" x-cloak>
                                                            <textarea x-model="editFormAnswers.tidak_naik_kelas_alasan" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] text-sm font-medium text-black min-h-[42px] bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="space-y-3 pt-4 border-t border-[#F3EAFB]">
                                                    <span class="text-sm font-bold text-slate-700 uppercase tracking-wider block">Pendidikan Non-Formal / Kursus (1 s.d. 3)</span>
                                                    @foreach(range(1, 3) as $krsNum)
                                                    <div class="p-4 bg-slate-50 rounded-xl border border-slate-100 space-y-3"
                                                         x-show="editingFormCard === 'non_industri_pendidikan' || selectedForm.answers['jenis_kursus_{{ $krsNum }}']">
                                                        <span class="text-xs font-semibold text-slate-600 uppercase block">Kursus {{ $krsNum }}</span>
                                                        <div class="grid grid-cols-1 gap-3">
                                                            <div>
                                                                <label class="block text-xs font-medium text-slate-500 mb-1">Jenis Kursus</label>
                                                                <div x-show="editingFormCard !== 'non_industri_pendidikan'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['jenis_kursus_{{ $krsNum }}'] || '-'"></div>
                                                                <div x-show="editingFormCard === 'non_industri_pendidikan'" x-cloak>
                                                                    <input type="text" x-model="editFormAnswers['jenis_kursus_{{ $krsNum }}']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] text-sm font-medium text-black min-h-[42px] bg-white">
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <label class="block text-xs font-medium text-slate-500 mb-1">Tempat</label>
                                                                <div x-show="editingFormCard !== 'non_industri_pendidikan'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['tempat_kursus_{{ $krsNum }}'] || '-'"></div>
                                                                <div x-show="editingFormCard === 'non_industri_pendidikan'" x-cloak>
                                                                    <input type="text" x-model="editFormAnswers['tempat_kursus_{{ $krsNum }}']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] text-sm font-medium text-black min-h-[42px] bg-white">
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <label class="block text-xs font-medium text-slate-500 mb-1">Lama</label>
                                                                <div x-show="editingFormCard !== 'non_industri_pendidikan'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['lama_kursus_{{ $krsNum }}'] || '-'"></div>
                                                                <div x-show="editingFormCard === 'non_industri_pendidikan'" x-cloak>
                                                                    <input type="text" x-model="editFormAnswers['lama_kursus_{{ $krsNum }}']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] text-sm font-medium text-black min-h-[42px] bg-white">
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    @endforeach
                                                </div>

                                                <div class="space-y-3 pt-4 border-t border-[#F3EAFB]">
                                                    <span class="text-sm font-bold text-slate-700 uppercase tracking-wider block">Pengalaman Organisasi (1 s.d. 3) & Prestasi</span>
                                                    @foreach(range(1, 3) as $orgNum)
                                                    <div class="p-4 bg-slate-50 rounded-xl border border-slate-100 space-y-3"
                                                         x-show="editingFormCard === 'non_industri_pendidikan' || selectedForm.answers['organisasi_{{ $orgNum }}_nama']">
                                                        <span class="text-xs font-semibold text-slate-600 uppercase block">Organisasi {{ $orgNum }}</span>
                                                        <div class="grid grid-cols-1 gap-3">
                                                            <div>
                                                                <label class="block text-xs font-medium text-slate-500 mb-1">Nama Organisasi</label>
                                                                <div x-show="editingFormCard !== 'non_industri_pendidikan'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['organisasi_{{ $orgNum }}_nama'] || '-'"></div>
                                                                <div x-show="editingFormCard === 'non_industri_pendidikan'" x-cloak>
                                                                    <input type="text" x-model="editFormAnswers['organisasi_{{ $orgNum }}_nama']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] text-sm font-medium text-black min-h-[42px] bg-white">
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <label class="block text-xs font-medium text-slate-500 mb-1">Jabatan</label>
                                                                <div x-show="editingFormCard !== 'non_industri_pendidikan'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['organisasi_{{ $orgNum }}_jabatan'] || '-'"></div>
                                                                <div x-show="editingFormCard === 'non_industri_pendidikan'" x-cloak>
                                                                    <input type="text" x-model="editFormAnswers['organisasi_{{ $orgNum }}_jabatan']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] text-sm font-medium text-black min-h-[42px] bg-white">
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <label class="block text-xs font-medium text-slate-500 mb-1">Lama Berorganisasi</label>
                                                                <div x-show="editingFormCard !== 'non_industri_pendidikan'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['organisasi_{{ $orgNum }}_lama'] || '-'"></div>
                                                                <div x-show="editingFormCard === 'non_industri_pendidikan'" x-cloak>
                                                                    <input type="text" x-model="editFormAnswers['organisasi_{{ $orgNum }}_lama']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] text-sm font-medium text-black min-h-[42px] bg-white">
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    @endforeach
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Prestasi yang Pernah Diraih</label>
                                                        <div x-show="editingFormCard !== 'non_industri_pendidikan'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.prestasi || '-'"></div>
                                                        <div x-show="editingFormCard === 'non_industri_pendidikan'" x-cloak>
                                                            <textarea x-model="editFormAnswers.prestasi" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] text-sm font-medium text-black min-h-[42px] bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div x-show="editingFormCard === 'non_industri_pendidikan'" x-cloak class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                                                    <button type="button" @click="cancelEditFormCard()" :disabled="isSavingFormCard" class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs transition cursor-pointer shadow-xs">Batal</button>
                                                    <button type="button" @click="saveFormCard('non_industri_pendidikan')" :disabled="isSavingFormCard" class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                        <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- KARTU: DESKRIPSI DIRI, AKADEMIK, MINAT & CITA-CITA --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Deskripsi Diri, Akademik, Minat & Cita-Cita</span>
                                                </h4>
                                                <div class="flex items-center gap-2">
                                                    <button type="button" 
                                                            x-show="canEditClientDossier && editingFormCard !== 'non_industri_minat'" 
                                                            @click="startEditFormCard('non_industri_minat')"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold backdrop-blur-md transition shadow-xs cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                        <span>Ubah</span>
                                                    </button>
                                                    <template x-if="editingFormCard === 'non_industri_minat'">
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" @click="cancelEditFormCard()" :disabled="isSavingFormCard" class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep text-xs font-semibold border border-[#D9C2F0] transition shadow-xs cursor-pointer">Batal</button>
                                                            <button type="button" @click="saveFormCard('non_industri_minat')" :disabled="isSavingFormCard" class="px-3 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold border border-white/30 transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                                <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan'"></span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-4">
                                                @php
                                                $niFields = [
                                                    'kelebihan_1' => 'Kelebihan 1', 'kelebihan_2' => 'Kelebihan 2', 'kelebihan_3' => 'Kelebihan 3',
                                                    'kelemahan_1' => 'Kelemahan 1', 'kelemahan_2' => 'Kelemahan 2', 'kelemahan_3' => 'Kelemahan 3',
                                                    'mapel_nilai_tertinggi' => 'Mata Pelajaran Nilai Tertinggi',
                                                    'mapel_nilai_terendah' => 'Mata Pelajaran Nilai Terendah',
                                                    'mata_pelajaran_disukai' => 'Mata Pelajaran yang Disukai',
                                                    'mata_pelajaran_tidak_disukai' => 'Mata Pelajaran yang Tidak Disukai',
                                                    'gaya_belajar' => 'Gaya Belajar',
                                                    'kegiatan_disenangi' => 'Kegiatan yang Disenangi',
                                                    'kegiatan_tidak_disenangi' => 'Kegiatan yang Tidak Disenangi',
                                                    'cita_cita' => 'Cita-Cita',
                                                    'usaha_cita_cita' => 'Usaha yang Telah Dilakukan untuk Cita-Cita',
                                                    'rencana_cita_cita' => 'Hal yang Akan Dilakukan untuk Cita-Cita',
                                                    'bidang_pekerjaan_disukai' => 'Bidang Pekerjaan yang Disukai',
                                                    'bidang_pekerjaan_tidak_disukai' => 'Bidang Pekerjaan yang Tidak Disukai',
                                                    'aktivitas_disukai_kurang_mahir' => 'Aktivitas yang Disukai namun Kurang Mahir',
                                                    'aktivitas_tidak_disukai_cukup_mahir' => 'Aktivitas yang Tidak Disukai namun Cukup Mahir',
                                                    'riwayat_penyakit_opname' => 'Riwayat Penyakit / Opname',
                                                    'konsultasi_psikolog' => 'Riwayat Konsultasi Psikolog',
                                                    'riwayat_trauma' => 'Riwayat Peristiwa Trauma',
                                                    'deskripsi_diri_bebas' => 'Deskripsi Diri Bebas',
                                                ];
                                                @endphp
                                                @foreach($niFields as $fKey => $fLbl)
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">{{ $fLbl }}</label>
                                                    <div x-show="editingFormCard !== 'non_industri_minat'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                        <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers['{{ $fKey }}'] || '-'"></p>
                                                    </div>
                                                    <div x-show="editingFormCard === 'non_industri_minat'" x-cloak>
                                                        <textarea x-model="editFormAnswers['{{ $fKey }}']" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                    </div>
                                                </div>
                                                @endforeach
                                                <div x-show="editingFormCard === 'non_industri_minat'" x-cloak class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                                                    <button type="button" @click="cancelEditFormCard()" :disabled="isSavingFormCard" class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs transition cursor-pointer shadow-xs">Batal</button>
                                                    <button type="button" @click="saveFormCard('non_industri_minat')" :disabled="isSavingFormCard" class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                        <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                {{-- VIEW DOSSIER: BIOGRAPHY FORM (ENGLISH) --}}
                                <template x-if="selectedForm.form_type === 'biography_en'">
                                    <div class="space-y-6">
                                        {{-- KARTU: DECLARATION OF AUTHENTICITY --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA]">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Declaration of Authenticity</span>
                                                </h4>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-4">
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Declaration Status</label>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                        <div class="flex items-center gap-2 ">
                                                        <svg class="w-4 h-4 text-emerald-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                                            <polyline points="20 6 9 17 4 12"></polyline>
                                                        </svg>
                                                        <span class="text-black text-sm font-medium whitespace-pre-wrap break-words" x-text="selectedForm.consent_agreed ? 'Agreed' : (selectedForm.answers.consent_agree || 'Agreed')"></span>
                                                    </div>
                                                    <p class="text-sm text-slate-500 leading-relaxed">"I declare that all information provided in this Biography Form is true, accurate, and filled with full honesty."</p>
                                                    </div>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Submission Timestamp</label>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                        <div class="flex items-center justify-between gap-2">
                                                        <div class="text-black text-sm font-medium" x-text="formatFormSubmissionDate(selectedForm.created_at || selectedForm.consent_agreed_at)"></div>
                                                        <div class="text-black text-sm font-medium" x-text="formatFormSubmissionTime(selectedForm.created_at || selectedForm.consent_agreed_at)"></div>
                                                    </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        {{-- KARTU: PERSONAL INFORMATION --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Personal Information</span>
                                                </h4>
                                                <div class="flex items-center gap-2">
                                                    <button type="button" 
                                                            x-show="canEditClientDossier && editingFormCard !== 'biography_en_personal'" 
                                                            @click="startEditFormCard('biography_en_personal')"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold backdrop-blur-md transition shadow-xs cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                        <span>Ubah</span>
                                                    </button>
                                                    <template x-if="editingFormCard === 'biography_en_personal'">
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" 
                                                                    @click="cancelEditFormCard()"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep text-xs font-semibold border border-[#D9C2F0] transition shadow-xs cursor-pointer">
                                                                Batal
                                                            </button>
                                                            <button type="button" 
                                                                    @click="saveFormCard('biography_en_personal')"
                                                                    :disabled="isSavingFormCard"
                                                                    class="px-3 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold border border-white/30 transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                                <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan'"></span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-4">
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Full Name</label>
                                                        <div x-show="editingFormCard !== 'biography_en_personal'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.full_name || selectedForm.client_name || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'biography_en_personal'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.full_name" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Gender</label>
                                                        <div x-show="editingFormCard !== 'biography_en_personal'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.gender || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'biography_en_personal'" x-cloak>
                                                            <select x-model="editFormAnswers.gender" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                <option value="">-- Select Gender --</option>
                                                                @foreach(config('form_options.en.gender') as $opt)
                                                                    <option value="{{ $opt }}">{{ $opt }}</option>
                                                                @endforeach
                                                                <template x-if="editFormAnswers.gender && !@js(config('form_options.en.gender')).includes(editFormAnswers.gender)">
                                                                    <option :value="editFormAnswers.gender" x-text="editFormAnswers.gender"></option>
                                                                </template>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Place &amp; Date of Birth</label>
                                                        <div x-show="editingFormCard !== 'biography_en_personal'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="formatBirthPlaceDate(selectedForm.answers.birth_place, selectedForm.answers.birth_date, selectedForm.answers.birth_place_date) || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'biography_en_personal'" x-cloak class="grid grid-cols-2 gap-2">
                                                            <input type="text" x-model="editFormAnswers.birth_place" placeholder="Birth Place" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                            <input type="date" x-model="editFormAnswers.birth_date" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Order of Birth</label>
                                                        <div x-show="editingFormCard !== 'biography_en_personal'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.birth_order || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'biography_en_personal'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.birth_order" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">City of Origin</label>
                                                        <div x-show="editingFormCard !== 'biography_en_personal'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.city_of_origin || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'biography_en_personal'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.city_of_origin" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Current Address</label>
                                                        <div x-show="editingFormCard !== 'biography_en_personal'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers.current_address || selectedForm.answers.alamat || '-'"></p>
                                                        </div>
                                                        <div x-show="editingFormCard === 'biography_en_personal'" x-cloak>
                                                            <textarea x-model="editFormAnswers.current_address" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Phone / WhatsApp</label>
                                                        <div x-show="editingFormCard !== 'biography_en_personal'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.phone || selectedForm.client_phone || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'biography_en_personal'" x-cloak>
                                                            <input type="tel" x-model="editFormAnswers.phone" inputmode="numeric" pattern="[0-9]*" title="Hanya boleh diisi angka (0-9)" @input="editFormAnswers.phone = $el.value.replace(/[^0-9]/g, ''); $el.value = editFormAnswers.phone" @keydown="if (!/[0-9]/.test($event.key) && !['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab', 'Home', 'End', 'Enter'].includes($event.key) && !$event.ctrlKey && !$event.metaKey) $event.preventDefault()" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Active Email Address</label>
                                                        <div x-show="editingFormCard !== 'biography_en_personal'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.email || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'biography_en_personal'" x-cloak>
                                                            <input type="email" x-model="editFormAnswers.email" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Religion / Belief</label>
                                                        <div x-show="editingFormCard !== 'biography_en_personal'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.religion || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'biography_en_personal'" x-cloak>
                                                            <select x-model="editFormAnswers.religion" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                <option value="">-- Select Religion --</option>
                                                                @foreach(config('form_options.en.religion') as $opt)
                                                                    <option value="{{ $opt }}">{{ $opt }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Ethnicity</label>
                                                        <div x-show="editingFormCard !== 'biography_en_personal'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.ethnicity || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'biography_en_personal'" x-cloak>
                                                            <input type="text" x-model="editFormAnswers.ethnicity" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Last Education</label>
                                                        <div x-show="editingFormCard !== 'biography_en_personal'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                                                            <span class="text-black text-sm font-medium block whitespace-pre-wrap break-words" x-text="selectedForm.answers.last_education || selectedForm.answers.pendidikan_terakhir || '-'"></span>
                                                        </div>
                                                        <div x-show="editingFormCard === 'biography_en_personal'" x-cloak>
                                                            <select x-model="editFormAnswers.last_education" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white">
                                                                <option value="">-- Select Education --</option>
                                                                @foreach(config('form_options.en.education') as $opt)
                                                                    <option value="{{ $opt }}">{{ $opt }}</option>
                                                                @endforeach
                                                                <template x-if="editFormAnswers.last_education && !@js(config('form_options.en.education')).includes(editFormAnswers.last_education)">
                                                                    <option :value="editFormAnswers.last_education" x-text="editFormAnswers.last_education"></option>
                                                                </template>
                                                            </select>
                                                        </div>
                                                    </div>
                                            <div x-show="editingFormCard === 'biography_en_personal'" x-cloak class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                                                    <button type="button" 
                                                            @click="cancelEditFormCard()"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs transition cursor-pointer shadow-xs">
                                                        Batal
                                                    </button>
                                                    <button type="button" 
                                                            @click="saveFormCard('biography_en_personal')"
                                                            :disabled="isSavingFormCard"
                                                            class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                        <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        {{-- KARTU: FAMILY INFORMATION --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Family Information</span>
                                                </h4>
                                                <div class="flex items-center gap-2">
                                                    <button type="button" 
                                                            x-show="canEditClientDossier && editingFormCard !== 'biography_en_family'" 
                                                            @click="startEditFormCard('biography_en_family')"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold backdrop-blur-md transition shadow-xs cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                        <span>Ubah</span>
                                                    </button>
                                                    <template x-if="editingFormCard === 'biography_en_family'">
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" @click="cancelEditFormCard()" :disabled="isSavingFormCard" class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep text-xs font-semibold border border-[#D9C2F0] transition shadow-xs cursor-pointer">Batal</button>
                                                            <button type="button" @click="saveFormCard('biography_en_family')" :disabled="isSavingFormCard" class="px-3 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold border border-white/30 transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                                <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan'"></span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-6">
                                                @foreach([['pr' => 'father', 'lbl' => 'Father'], ['pr' => 'mother', 'lbl' => 'Mother']] as $par)
                                                <div class="space-y-4 {{ $par['pr'] === 'mother' ? 'pt-4 border-t border-[#F3EAFB]' : '' }}">
                                                    <span class="text-sm font-bold text-slate-700 uppercase tracking-wider block">{{ $par['lbl'] }}'s Profile</span>
                                                    <div class="grid grid-cols-1 gap-4">
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">{{ $par['lbl'] }}'s Name</label>
                                                            <div x-show="editingFormCard !== 'biography_en_family'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['{{ $par['pr'] }}_name'] || '-'"></div>
                                                            <div x-show="editingFormCard === 'biography_en_family'" x-cloak>
                                                                <input type="text" x-model="editFormAnswers['{{ $par['pr'] }}_name']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] text-sm font-medium text-black min-h-[42px] bg-white">
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">{{ $par['lbl'] }}'s Gender</label>
                                                            <div x-show="editingFormCard !== 'biography_en_family'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['{{ $par['pr'] }}_gender'] || '-'"></div>
                                                            <div x-show="editingFormCard === 'biography_en_family'" x-cloak>
                                                                <select x-model="editFormAnswers['{{ $par['pr'] }}_gender']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] text-sm font-medium text-black min-h-[42px] bg-white">
                                                                    <option value="">-- Select --</option>
                                                                    <option value="Male">Male</option>
                                                                    <option value="Female">Female</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">{{ $par['lbl'] }}'s Age</label>
                                                            <div x-show="editingFormCard !== 'biography_en_family'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['{{ $par['pr'] }}_age'] || '-'"></div>
                                                            <div x-show="editingFormCard === 'biography_en_family'" x-cloak>
                                                                <input type="text" x-model="editFormAnswers['{{ $par['pr'] }}_age']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] text-sm font-medium text-black min-h-[42px] bg-white">
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">{{ $par['lbl'] }}'s Education</label>
                                                            <div x-show="editingFormCard !== 'biography_en_family'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['{{ $par['pr'] }}_education'] || '-'"></div>
                                                            <div x-show="editingFormCard === 'biography_en_family'" x-cloak>
                                                                <select x-model="editFormAnswers['{{ $par['pr'] }}_education']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] bg-white">
                                                                    <option value="">-- Select Education --</option>
                                                                    @foreach(config('form_options.en.education') as $opt)
                                                                        <option value="{{ $opt }}">{{ $opt }}</option>
                                                                    @endforeach
                                                                    <template x-if="editFormAnswers['{{ $par['pr'] }}_education'] && !@js(config('form_options.en.education')).includes(editFormAnswers['{{ $par['pr'] }}_education'])">
                                                                        <option :value="editFormAnswers['{{ $par['pr'] }}_education']" x-text="editFormAnswers['{{ $par['pr'] }}_education']"></option>
                                                                    </template>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs font-medium text-slate-500 mb-1">{{ $par['lbl'] }}'s Occupation</label>
                                                            <div x-show="editingFormCard !== 'biography_en_family'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['{{ $par['pr'] }}_occupation'] || '-'"></div>
                                                            <div x-show="editingFormCard === 'biography_en_family'" x-cloak>
                                                                <input type="text" x-model="editFormAnswers['{{ $par['pr'] }}_occupation']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] text-sm font-medium text-black min-h-[42px] bg-white">
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                @endforeach

                                                <div class="space-y-4 pt-4 border-t border-[#F3EAFB]">
                                                    <span class="text-sm font-bold text-slate-700 uppercase tracking-wider block">Siblings (1 - 5)</span>
                                                    @foreach(range(1, 5) as $sibNum)
                                                    <div class="p-4 bg-slate-50 rounded-xl border border-slate-100 space-y-3"
                                                         x-show="editingFormCard === 'biography_en_family' || selectedForm.answers['sibling_{{ $sibNum }}_name']">
                                                        <span class="text-xs font-semibold text-slate-600 uppercase block">Sibling {{ $sibNum }}</span>
                                                        <div class="grid grid-cols-1 gap-3">
                                                            <div>
                                                                <label class="block text-xs font-medium text-slate-500 mb-1">Name</label>
                                                                <div x-show="editingFormCard !== 'biography_en_family'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['sibling_{{ $sibNum }}_name'] || '-'"></div>
                                                                <div x-show="editingFormCard === 'biography_en_family'" x-cloak>
                                                                    <input type="text" x-model="editFormAnswers['sibling_{{ $sibNum }}_name']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] text-sm font-medium text-black min-h-[42px] bg-white">
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <label class="block text-xs font-medium text-slate-500 mb-1">Gender &amp; Age</label>
                                                                <div x-show="editingFormCard !== 'biography_en_family'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="(selectedForm.answers['sibling_{{ $sibNum }}_gender'] || '-') + ' | ' + (selectedForm.answers['sibling_{{ $sibNum }}_age'] ? selectedForm.answers['sibling_{{ $sibNum }}_age'] + ' yrs' : '-')"></div>
                                                                <div x-show="editingFormCard === 'biography_en_family'" x-cloak class="grid grid-cols-2 gap-2">
                                                                    <select x-model="editFormAnswers['sibling_{{ $sibNum }}_gender']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] text-sm font-medium text-black min-h-[42px] bg-white">
                                                                        <option value="">-- Select --</option>
                                                                        <option value="Male">Male</option>
                                                                        <option value="Female">Female</option>
                                                                    </select>
                                                                    <input type="text" x-model="editFormAnswers['sibling_{{ $sibNum }}_age']" placeholder="Age" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] text-sm font-medium text-black min-h-[42px] bg-white">
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <label class="block text-xs font-medium text-slate-500 mb-1">Education</label>
                                                                <div x-show="editingFormCard !== 'biography_en_family'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['sibling_{{ $sibNum }}_education'] || '-'"></div>
                                                                <div x-show="editingFormCard === 'biography_en_family'" x-cloak>
                                                                    <select x-model="editFormAnswers['sibling_{{ $sibNum }}_education']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] bg-white">
                                                                        <option value="">-- Select Education --</option>
                                                                        @foreach(config('form_options.en.education') as $opt)
                                                                            <option value="{{ $opt }}">{{ $opt }}</option>
                                                                        @endforeach
                                                                        <template x-if="editFormAnswers['sibling_{{ $sibNum }}_education'] && !@js(config('form_options.en.education')).includes(editFormAnswers['sibling_{{ $sibNum }}_education'])">
                                                                            <option :value="editFormAnswers['sibling_{{ $sibNum }}_education']" x-text="editFormAnswers['sibling_{{ $sibNum }}_education']"></option>
                                                                        </template>
                                                                    </select>
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <label class="block text-xs font-medium text-slate-500 mb-1">Occupation</label>
                                                                <div x-show="editingFormCard !== 'biography_en_family'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['sibling_{{ $sibNum }}_occupation'] || '-'"></div>
                                                                <div x-show="editingFormCard === 'biography_en_family'" x-cloak>
                                                                    <input type="text" x-model="editFormAnswers['sibling_{{ $sibNum }}_occupation']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] text-sm font-medium text-black min-h-[42px] bg-white">
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    @endforeach
                                                    <div x-show="editingFormCard !== 'biography_en_family' && !selectedForm.answers.sibling_1_name && !selectedForm.answers.sibling_2_name"
                                                         class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-slate-500">
                                                        No siblings recorded.
                                                    </div>
                                                </div>

                                                <div x-show="editingFormCard === 'biography_en_family'" x-cloak class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                                                    <button type="button" @click="cancelEditFormCard()" :disabled="isSavingFormCard" class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs transition cursor-pointer shadow-xs">Batal</button>
                                                    <button type="button" @click="saveFormCard('biography_en_family')" :disabled="isSavingFormCard" class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                        <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- KARTU: EDUCATION, ORGANIZATIONAL EXPERIENCE & ACHIEVEMENTS --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Education, Organizations &amp; Achievements</span>
                                                </h4>
                                                <div class="flex items-center gap-2">
                                                    <button type="button" x-show="canEditClientDossier && editingFormCard !== 'biography_en_career'" @click="startEditFormCard('biography_en_career')" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold backdrop-blur-md transition shadow-xs cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                        <span>Ubah</span>
                                                    </button>
                                                    <template x-if="editingFormCard === 'biography_en_career'">
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" @click="cancelEditFormCard()" :disabled="isSavingFormCard" class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep text-xs font-semibold border border-[#D9C2F0] transition shadow-xs cursor-pointer">Batal</button>
                                                            <button type="button" @click="saveFormCard('biography_en_career')" :disabled="isSavingFormCard" class="px-3 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold border border-white/30 transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                                <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan'"></span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-5">
                                                <div class="space-y-3">
                                                    <span class="text-sm font-bold text-slate-700 uppercase tracking-wider block">Formal Education (Schools 1 - 4)</span>
                                                    @foreach(range(1, 5) as $schNum)
                                                    <div class="p-4 bg-slate-50 rounded-xl border border-slate-100 space-y-3"
                                                         x-show="editingFormCard === 'biography_en_career' || selectedForm.answers['school_{{ $schNum }}_name']">
                                                        <span class="text-xs font-semibold text-slate-600 uppercase block">School {{ $schNum }}</span>
                                                        <div class="grid grid-cols-1 gap-3">
                                                            <div>
                                                                <label class="block text-xs font-medium text-slate-500 mb-1">School Name</label>
                                                                <div x-show="editingFormCard !== 'biography_en_career'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['school_{{ $schNum }}_name'] || '-'"></div>
                                                                <div x-show="editingFormCard === 'biography_en_career'" x-cloak>
                                                                    <input type="text" x-model="editFormAnswers['school_{{ $schNum }}_name']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] text-sm font-medium text-black min-h-[42px] bg-white">
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <label class="block text-xs font-medium text-slate-500 mb-1">City</label>
                                                                <div x-show="editingFormCard !== 'biography_en_career'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['school_{{ $schNum }}_city'] || '-'"></div>
                                                                <div x-show="editingFormCard === 'biography_en_career'" x-cloak>
                                                                    <input type="text" x-model="editFormAnswers['school_{{ $schNum }}_city']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] text-sm font-medium text-black min-h-[42px] bg-white">
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <label class="block text-xs font-medium text-slate-500 mb-1">Year Entry - Graduation</label>
                                                                <div x-show="editingFormCard !== 'biography_en_career'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="(selectedForm.answers['school_{{ $schNum }}_year_entry'] || '-') + ' - ' + (selectedForm.answers['school_{{ $schNum }}_year_graduation'] || '-')"></div>
                                                                <div x-show="editingFormCard === 'biography_en_career'" x-cloak class="grid grid-cols-2 gap-2">
                                                                    <input type="text" x-model="editFormAnswers['school_{{ $schNum }}_year_entry']" placeholder="Entry" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] text-sm font-medium text-black min-h-[42px] bg-white">
                                                                    <input type="text" x-model="editFormAnswers['school_{{ $schNum }}_year_graduation']" placeholder="Graduation" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] text-sm font-medium text-black min-h-[42px] bg-white">
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <label class="block text-xs font-medium text-slate-500 mb-1">Major / Info</label>
                                                                <div x-show="editingFormCard !== 'biography_en_career'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['school_{{ $schNum }}_info'] || '-'"></div>
                                                                <div x-show="editingFormCard === 'biography_en_career'" x-cloak>
                                                                    <input type="text" x-model="editFormAnswers['school_{{ $schNum }}_info']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] text-sm font-medium text-black min-h-[42px] bg-white">
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    @endforeach
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Failed Grade Reason</label>
                                                        <div x-show="editingFormCard !== 'biography_en_career'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.failed_grade_reason || '-'"></div>
                                                        <div x-show="editingFormCard === 'biography_en_career'" x-cloak>
                                                            <textarea x-model="editFormAnswers.failed_grade_reason" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] text-sm font-medium text-black min-h-[42px] bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="space-y-3 pt-4 border-t border-[#F3EAFB]">
                                                    <span class="text-sm font-bold text-slate-700 uppercase tracking-wider block">Non-Formal Education (1 - 3)</span>
                                                    @foreach(range(1, 3) as $nfNum)
                                                    <div class="p-4 bg-slate-50 rounded-xl border border-slate-100 space-y-3"
                                                         x-show="editingFormCard === 'biography_en_career' || selectedForm.answers['non_formal_{{ $nfNum }}_type']">
                                                        <span class="text-xs font-semibold text-slate-600 uppercase block">Course {{ $nfNum }}</span>
                                                        <div class="grid grid-cols-1 gap-3">
                                                            <div>
                                                                <label class="block text-xs font-medium text-slate-500 mb-1">Type</label>
                                                                <div x-show="editingFormCard !== 'biography_en_career'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['non_formal_{{ $nfNum }}_type'] || '-'"></div>
                                                                <div x-show="editingFormCard === 'biography_en_career'" x-cloak>
                                                                    <input type="text" x-model="editFormAnswers['non_formal_{{ $nfNum }}_type']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] text-sm font-medium text-black min-h-[42px] bg-white">
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <label class="block text-xs font-medium text-slate-500 mb-1">Organizer</label>
                                                                <div x-show="editingFormCard !== 'biography_en_career'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['non_formal_{{ $nfNum }}_organizer'] || '-'"></div>
                                                                <div x-show="editingFormCard === 'biography_en_career'" x-cloak>
                                                                    <input type="text" x-model="editFormAnswers['non_formal_{{ $nfNum }}_organizer']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] text-sm font-medium text-black min-h-[42px] bg-white">
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <label class="block text-xs font-medium text-slate-500 mb-1">Duration</label>
                                                                <div x-show="editingFormCard !== 'biography_en_career'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['non_formal_{{ $nfNum }}_duration'] || '-'"></div>
                                                                <div x-show="editingFormCard === 'biography_en_career'" x-cloak>
                                                                    <input type="text" x-model="editFormAnswers['non_formal_{{ $nfNum }}_duration']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] text-sm font-medium text-black min-h-[42px] bg-white">
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    @endforeach
                                                </div>

                                                <div class="space-y-3 pt-4 border-t border-[#F3EAFB]">
                                                    <span class="text-sm font-bold text-slate-700 uppercase tracking-wider block">Organizational Experience (1 - 3) &amp; Achievements</span>
                                                    @foreach(range(1, 3) as $orgNum)
                                                    <div class="p-4 bg-slate-50 rounded-xl border border-slate-100 space-y-3"
                                                         x-show="editingFormCard === 'biography_en_career' || selectedForm.answers['org_{{ $orgNum }}_name']">
                                                        <span class="text-xs font-semibold text-slate-600 uppercase block">Organization {{ $orgNum }}</span>
                                                        <div class="grid grid-cols-1 gap-3">
                                                            <div>
                                                                <label class="block text-xs font-medium text-slate-500 mb-1">Organization Name</label>
                                                                <div x-show="editingFormCard !== 'biography_en_career'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['org_{{ $orgNum }}_name'] || '-'"></div>
                                                                <div x-show="editingFormCard === 'biography_en_career'" x-cloak>
                                                                    <input type="text" x-model="editFormAnswers['org_{{ $orgNum }}_name']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] text-sm font-medium text-black min-h-[42px] bg-white">
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <label class="block text-xs font-medium text-slate-500 mb-1">Position</label>
                                                                <div x-show="editingFormCard !== 'biography_en_career'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['org_{{ $orgNum }}_position'] || '-'"></div>
                                                                <div x-show="editingFormCard === 'biography_en_career'" x-cloak>
                                                                    <input type="text" x-model="editFormAnswers['org_{{ $orgNum }}_position']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] text-sm font-medium text-black min-h-[42px] bg-white">
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <label class="block text-xs font-medium text-slate-500 mb-1">Period</label>
                                                                <div x-show="editingFormCard !== 'biography_en_career'" class="px-3.5 py-2.5 bg-white rounded-lg border border-slate-200 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words" x-text="selectedForm.answers['org_{{ $orgNum }}_period'] || '-'"></div>
                                                                <div x-show="editingFormCard === 'biography_en_career'" x-cloak>
                                                                    <input type="text" x-model="editFormAnswers['org_{{ $orgNum }}_period']" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] text-sm font-medium text-black min-h-[42px] bg-white">
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    @endforeach
                                                    <div>
                                                        <label class="block text-xs font-medium text-slate-500 mb-1">Achievements</label>
                                                        <div x-show="editingFormCard !== 'biography_en_career'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black whitespace-pre-wrap" x-text="selectedForm.answers.achievements || '-'"></div>
                                                        <div x-show="editingFormCard === 'biography_en_career'" x-cloak>
                                                            <textarea x-model="editFormAnswers.achievements" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] text-sm font-medium text-black min-h-[42px] bg-white"></textarea>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div x-show="editingFormCard === 'biography_en_career'" x-cloak class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                                                    <button type="button" @click="cancelEditFormCard()" :disabled="isSavingFormCard" class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs transition cursor-pointer shadow-xs">Batal</button>
                                                    <button type="button" @click="saveFormCard('biography_en_career')" :disabled="isSavingFormCard" class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                        <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- KARTU: SELF DESCRIPTION & OTHER INFORMATION --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA] flex items-center justify-between">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Self Description &amp; Other Information</span>
                                                </h4>
                                                <div class="flex items-center gap-2">
                                                    <button type="button" x-show="canEditClientDossier && editingFormCard !== 'biography_en_additional'" @click="startEditFormCard('biography_en_additional')" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold backdrop-blur-md transition shadow-xs cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                        <span>Ubah</span>
                                                    </button>
                                                    <template x-if="editingFormCard === 'biography_en_additional'">
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" @click="cancelEditFormCard()" :disabled="isSavingFormCard" class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep text-xs font-semibold border border-[#D9C2F0] transition shadow-xs cursor-pointer">Batal</button>
                                                            <button type="button" @click="saveFormCard('biography_en_additional')" :disabled="isSavingFormCard" class="px-3 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold border border-white/30 transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                                <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan'"></span>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-4">
                                                @php
                                                $bioFields = [
                                                    'strength_1' => 'Strength 1', 'strength_2' => 'Strength 2', 'strength_3' => 'Strength 3',
                                                    'weakness_1' => 'Weakness 1', 'weakness_2' => 'Weakness 2', 'weakness_3' => 'Weakness 3',
                                                    'highest_score_subject' => 'Subject with Highest Score',
                                                    'lowest_score_subject' => 'Subject with Lowest Score',
                                                    'favorite_subject' => 'Favorite Subject',
                                                    'disliked_subject' => 'Disliked Subject',
                                                    'learning_style' => 'Learning Style',
                                                    'liked_activities' => 'Liked Activities',
                                                    'disliked_activities' => 'Disliked Activities',
                                                    'dream_job' => 'Dream Job',
                                                    'dream_job_done' => 'What Have You Done to Achieve Your Dream Job',
                                                    'dream_job_future' => 'What Will You Do to Achieve Your Dream Job',
                                                    'liked_field' => 'Liked Field of Work',
                                                    'disliked_field' => 'Disliked Field of Work',
                                                    'liked_unskilled_activity' => 'Liked Activity (Not Good At)',
                                                    'disliked_skilled_activity' => 'Disliked Activity (Good At)',
                                                    'serious_illness' => 'Serious Illness / Hospitalization',
                                                    'psychological_consultation' => 'Psychological Consultation History',
                                                    'traumatic_experience' => 'Traumatic Experience',
                                                    'self_description_essay' => 'Self Description (1-2 Paragraphs)',
                                                ];
                                                @endphp
                                                @foreach($bioFields as $bKey => $bLbl)
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">{{ $bLbl }}</label>
                                                    <div x-show="editingFormCard !== 'biography_en_additional'" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                        <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="selectedForm.answers['{{ $bKey }}'] {{ $bKey === 'self_description_essay' ? '|| selectedForm.answers.life_highlights ' : '' }}|| '-'"></p>
                                                    </div>
                                                    <div x-show="editingFormCard === 'biography_en_additional'" x-cloak>
                                                        <textarea x-model="editFormAnswers['{{ $bKey }}']" rows="2" class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs bg-white"></textarea>
                                                    </div>
                                                </div>
                                                @endforeach
                                                <div x-show="editingFormCard === 'biography_en_additional'" x-cloak class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                                                    <button type="button" @click="cancelEditFormCard()" :disabled="isSavingFormCard" class="px-4 py-2 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs transition cursor-pointer shadow-xs">Batal</button>
                                                    <button type="button" @click="saveFormCard('biography_en_additional')" :disabled="isSavingFormCard" class="px-4 py-2 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                                        <span x-text="isSavingFormCard ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                {{-- VIEW DOSSIER: FALLBACK GENERIC --}}
                                <template x-if="!['industri', 'pra_nikah', 'dewasa', 'pernikahan', 'anak', 'non_industri', 'biography_en'].includes(selectedForm.form_type)">
                                    <div class="space-y-6">
                                        {{-- KARTU: LEMBAR PERSETUJUAN (INFORMED CONSENT) --}}
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA]">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Lembar Persetujuan (Informed Consent)</span>
                                                </h4>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-4">
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Status Persetujuan</label>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex flex-col justify-center">
                                                        <div class="flex items-center gap-2 mt-1">
                                                        <svg class="w-4 h-4 text-emerald-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                                            <polyline points="20 6 9 17 4 12"></polyline>
                                                        </svg>
                                                        <span class="text-black text-sm font-medium whitespace-pre-wrap break-words" x-text="selectedForm.consent_agreed ? 'Setuju' : (selectedForm.answers.consent_agree || 'Setuju')"></span>
                                                    </div>
                                                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">Klien menyatakan telah membaca, memahami, dan menyetujui seluruh ketentuan layanan konseling UC PSC.</p>
                                                    </div>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-500 mb-1">Waktu Pengisian Form</label>
                                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center justify-between gap-2 text-sm font-medium text-black">
                                                        <div x-text="formatFormSubmissionDate(selectedForm.created_at || selectedForm.consent_agreed_at)"></div>
                                                        <div x-text="formatFormSubmissionTime(selectedForm.created_at || selectedForm.consent_agreed_at)"></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                                            <div class="px-5 sm:px-6 py-4 bg-purple-deep/95 border-b border-[#EDE1FA]">
                                                <h4 class="font-bold text-white text-sm sm:text-base uppercase tracking-wider">
                                                    <span>Data Formulir</span>
                                                </h4>
                                            </div>
                                            <div class="p-5 sm:p-6 space-y-4">
                                                <template x-for="(val, key) in selectedForm.answers" :key="key">
                                                    <div x-show="typeof val === 'string' && val.trim() !== '' && key !== 'consent_agree'">
                                                        <label class="block text-xs font-medium text-slate-500 mb-1" x-text="key.replace(/_/g, ' ').toUpperCase() + ':'"></label>
                                                        <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed">
                                                            <p class="text-black text-sm font-medium block leading-relaxed whitespace-pre-wrap" x-text="val"></p>
                                                        </div>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>
