<x-filament-panels::page>
    <div class="space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-700">
            <div>
                <label class="block text-sm font-medium mb-1">Kelas</label>
                <select wire:model.live="kelasId" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800">
                    <option value="">-- Pilih Kelas --</option>
                    @foreach($this->kelasList as $kelas)
                        <option value="{{ $kelas->id }}">{{ $kelas->tahunAjaran->nama }} · {{ $kelas->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Periode / Semester</label>
                <select wire:model.live="periodeId" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800">
                    @foreach($this->periodeList as $periode)
                        <option value="{{ $periode->id }}">{{ $periode->tahunAjaran->nama }} · {{ $periode->nama }} {{ $periode->is_aktif ? '(Aktif)' : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Santri</label>
                <select wire:model.live="anggotaId" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800">
                    @foreach($this->anggotaList as $anggota)
                        <option value="{{ $anggota->id }}">{{ $anggota->santri->no_induk }} · {{ $anggota->santri->nama }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        @if($anggotaId && $periodeId)
            <div class="flex flex-wrap items-center justify-between gap-3 bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-700">
                <div class="flex items-center gap-3 text-sm">
                    <span class="px-2.5 py-1 rounded-full font-semibold {{ $isFinal ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800' }}">
                        Status: {{ $isFinal ? 'FINAL (Terkunci)' : 'DRAF' }}
                    </span>
                    <span class="text-gray-600 dark:text-gray-300">
                        Kelengkapan: <strong>{{ $kelengkapan['terisi'] }}/{{ $kelengkapan['total'] }}</strong> ({{ $kelengkapan['persen'] }}%)
                    </span>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('pdf.rapor.anggota', $anggotaId) }}" target="_blank" class="inline-flex items-center px-3 py-1.5 rounded-lg bg-sky-600 text-white text-sm font-medium hover:bg-sky-700">
                        Cetak PDF Rapor
                    </a>
                    @if(!$isFinal)
                        <x-filament::button wire:click="finalisasiKelas" color="warning" wire:confirm="Finalisasi seluruh rapor di kelas ini? Setelah Final, hanya Admin yang dapat membuka kunci." icon="heroicon-o-lock-closed">
                            Finalisasi Satu Kelas
                        </x-filament::button>
                    @endif
                </div>
            </div>

            <form wire:submit="save" class="space-y-6">
                <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-700 overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-800 text-left">
                            <tr>
                                <th class="px-4 py-3">#</th>
                                <th class="px-4 py-3">Mata Pelajaran / Komponen</th>
                                <th class="px-4 py-3">Arab</th>
                                <th class="px-4 py-3">KKM</th>
                                <th class="px-4 py-3">Nilai Harian (1–10)</th>
                                <th class="px-4 py-3">Nilai Ujian (1–10)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach($this->komponenList as $idx => $komponen)
                                @php
                                    $isAngka = $komponen->kelompokNilai?->jenis_isian === \App\Enums\JenisIsian::Angka;
                                    $h = $nilaiInputs[$komponen->id]['nilai_harian'] ?? null;
                                    $u = $nilaiInputs[$komponen->id]['nilai_ujian'] ?? null;
                                    $kkm = $komponen->kkm !== null ? (float) $komponen->kkm : null;
                                    $belowH = $kkm !== null && $h !== null && $h !== '' && (float) $h < $kkm;
                                    $belowU = $kkm !== null && $u !== null && $u !== '' && (float) $u < $kkm;
                                @endphp
                                <tr>
                                    <td class="px-4 py-2">{{ $idx + 1 }}</td>
                                    <td class="px-4 py-2 font-medium">{{ $komponen->nama }}</td>
                                    <td class="px-4 py-2 text-right font-serif" dir="rtl">{{ $komponen->nama_arab }}</td>
                                    <td class="px-4 py-2">{{ $kkm ?? '-' }}</td>
                                    @if($isAngka)
                                        <td class="px-4 py-2">
                                            <input type="number" step="0.1" min="1" max="10"
                                                wire:model.defer="nilaiInputs.{{ $komponen->id }}.nilai_harian"
                                                @disabled($isFinal)
                                                class="w-24 rounded-lg border {{ $belowH ? 'border-red-500 text-red-600 bg-red-50' : 'border-gray-300 dark:border-gray-700' }} dark:bg-gray-800" />
                                        </td>
                                        <td class="px-4 py-2">
                                            <input type="number" step="0.1" min="1" max="10"
                                                wire:model.defer="nilaiInputs.{{ $komponen->id }}.nilai_ujian"
                                                @disabled($isFinal)
                                                class="w-24 rounded-lg border {{ $belowU ? 'border-red-500 text-red-600 bg-red-50' : 'border-gray-300 dark:border-gray-700' }} dark:bg-gray-800" />
                                        </td>
                                    @else
                                        <td colspan="2" class="px-4 py-2">
                                            <select wire:model.defer="nilaiInputs.{{ $komponen->id }}.huruf" @disabled($isFinal) class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800">
                                                <option value="">-- Pilih --</option>
                                                @if($komponen->kelompokNilai?->jenis_isian === \App\Enums\JenisIsian::LulusBelum)
                                                    <option value="Lulus">Lulus</option>
                                                    <option value="Belum">Belum</option>
                                                @else
                                                    <option value="SB">SB (Sangat Baik)</option>
                                                    <option value="B">B (Baik)</option>
                                                    <option value="C">C (Cukup)</option>
                                                    <option value="PB">PB (Perlu Bimbingan)</option>
                                                @endif
                                            </select>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-700 space-y-3">
                        <h3 class="font-semibold">Capaian Tahfidz</h3>
                        <div class="grid grid-cols-3 gap-3 text-sm">
                            <div>
                                <label class="block mb-1">Juz Awal</label>
                                <input type="number" step="0.1" wire:model.defer="tahfidz.juz_awal" @disabled($isFinal) class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800" />
                            </div>
                            <div>
                                <label class="block mb-1">Surat Awal</label>
                                <input type="text" wire:model.defer="tahfidz.surat_awal" @disabled($isFinal) class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800" />
                            </div>
                            <div>
                                <label class="block mb-1">Ayat Awal</label>
                                <input type="number" wire:model.defer="tahfidz.ayat_awal" @disabled($isFinal) class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800" />
                            </div>
                            <div>
                                <label class="block mb-1">Jumlah Hafalan (Juz)</label>
                                <input type="number" step="0.1" wire:model.defer="tahfidz.jumlah_hafalan" @disabled($isFinal) class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800" />
                            </div>
                            <div>
                                <label class="block mb-1">Surat Akhir</label>
                                <input type="text" wire:model.defer="tahfidz.surat_akhir" @disabled($isFinal) class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800" />
                            </div>
                            <div>
                                <label class="block mb-1">Ayat Akhir</label>
                                <input type="number" wire:model.defer="tahfidz.ayat_akhir" @disabled($isFinal) class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800" />
                            </div>
                        </div>
                    </div>

                    <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-700 space-y-3">
                        <h3 class="font-semibold">Ketidakhadiran & Catatan Wali Kelas</h3>
                        <div class="grid grid-cols-3 gap-3 text-sm">
                            <div>
                                <label class="block mb-1">Sakit</label>
                                <input type="number" min="0" wire:model.defer="kehadiran.sakit" @disabled($isFinal) class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800" />
                            </div>
                            <div>
                                <label class="block mb-1">Izin</label>
                                <input type="number" min="0" wire:model.defer="kehadiran.izin" @disabled($isFinal) class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800" />
                            </div>
                            <div>
                                <label class="block mb-1">Alpa / Tanpa Izin</label>
                                <input type="number" min="0" wire:model.defer="kehadiran.alpa" @disabled($isFinal) class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800" />
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm mb-1">Catatan</label>
                            <textarea rows="3" wire:model.defer="kehadiran.catatan" @disabled($isFinal) class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm"></textarea>
                            @if(!$isFinal && $this->bankKalimat->isNotEmpty())
                                <div class="flex flex-wrap gap-1.5 mt-2">
                                    @foreach($this->bankKalimat as $bk)
                                        <button type="button" wire:click="applyBankKalimat({{ \Illuminate\Support\Js::from($bk->kalimat) }})" class="text-xs px-2 py-1 rounded bg-gray-100 dark:bg-gray-800 hover:bg-primary-100">
                                            + {{ $bk->kategori->label() }}
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                @if(!$isFinal)
                    <div>
                        <x-filament::button type="submit" icon="heroicon-o-check">
                            Simpan Nilai & Catatan
                        </x-filament::button>
                    </div>
                @endif
            </form>
        @else
            <div class="bg-white dark:bg-gray-900 p-8 rounded-xl border border-gray-200 dark:border-gray-700 text-center text-gray-500">
                Belum ada kelas / santri yang diampu atau periode aktif belum tersedia.
            </div>
        @endif
    </div>
</x-filament-panels::page>
