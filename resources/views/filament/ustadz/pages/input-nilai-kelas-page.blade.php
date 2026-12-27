<x-filament-panels::page>
    <div class="er-stack">
        <div class="er-card">
            <div class="er-grid-3">
                <div class="er-field">
                    <label for="kelasId">Kelas</label>
                    <select id="kelasId" wire:model.live="kelasId" class="er-select">
                        <option value="">-- Pilih Kelas --</option>
                        @foreach($this->kelasList as $kelas)
                            <option value="{{ $kelas->id }}">{{ $kelas->tahunAjaran->nama }} · {{ $kelas->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="er-field">
                    <label for="periodeId">Periode / Semester</label>
                    <select id="periodeId" wire:model.live="periodeId" class="er-select">
                        @foreach($this->periodeList as $periode)
                            <option value="{{ $periode->id }}">{{ $periode->tahunAjaran->nama }} · {{ $periode->nama }} {{ $periode->is_aktif ? '(Aktif)' : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="er-field">
                    <label for="anggotaId">Santri</label>
                    <select id="anggotaId" wire:model.live="anggotaId" class="er-select">
                        @foreach($this->anggotaList as $anggota)
                            <option value="{{ $anggota->id }}">{{ $anggota->santri->no_induk }} · {{ $anggota->santri->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        @if($anggotaId && $periodeId)
            <div class="er-card er-toolbar">
                <div class="er-toolbar-group">
                    <span class="er-badge {{ $isFinal ? 'er-badge-success' : 'er-badge-warning' }}">
                        Status: {{ $isFinal ? 'FINAL (Terkunci)' : 'DRAF' }}
                    </span>
                    <span class="er-text-muted">
                        Kelengkapan: <strong>{{ $kelengkapan['terisi'] }}/{{ $kelengkapan['total'] }}</strong> ({{ $kelengkapan['persen'] }}%)
                    </span>
                    <span class="er-progress">
                        <span class="er-progress-bar" style="width: {{ $kelengkapan['persen'] }}%;"></span>
                    </span>
                </div>
                <div class="er-toolbar-group">
                    <a href="{{ route('pdf.rapor.anggota', $anggotaId) }}" target="_blank" class="er-btn-link">
                        Cetak PDF Santri
                    </a>
                    @if($kelasId)
                        <a href="{{ route('pdf.rapor.kelas', $kelasId) }}" target="_blank" class="er-btn-link er-btn-link-primary">
                            Cetak PDF Satu Kelas
                        </a>
                    @endif
                    @if(!$isFinal)
                        <x-filament::button wire:click="finalisasiKelas" color="warning" wire:confirm="Finalisasi seluruh rapor di kelas ini? Setelah Final, hanya Admin yang dapat membuka kunci." icon="heroicon-o-lock-closed">
                            Finalisasi Satu Kelas
                        </x-filament::button>
                    @endif
                </div>
            </div>

            <form wire:submit="save" class="er-stack">
                <div class="er-table-wrap">
                    <table class="er-table">
                        <thead>
                            <tr>
                                <th style="width: 3rem;">#</th>
                                <th>Mata Pelajaran / Komponen</th>
                                <th style="text-align: right;">Arab</th>
                                <th style="width: 5rem; text-align: center;">KKM</th>
                                <th style="width: 9rem; text-align: center;">Nilai Harian</th>
                                <th style="width: 9rem; text-align: center;">Nilai Ujian</th>
                            </tr>
                        </thead>
                        <tbody>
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
                                    <td class="er-text-muted">{{ $idx + 1 }}</td>
                                    <td><strong>{{ $komponen->nama }}</strong></td>
                                    <td class="er-arab">{{ $komponen->nama_arab }}</td>
                                    <td style="text-align: center;" class="er-text-muted">{{ $kkm ?? '-' }}</td>
                                    @if($isAngka)
                                        <td style="text-align: center;">
                                            <input type="number" step="0.1" min="1" max="10"
                                                wire:model.defer="nilaiInputs.{{ $komponen->id }}.nilai_harian"
                                                @disabled($isFinal)
                                                class="er-input er-input-score {{ $belowH ? 'er-input-low' : '' }}" />
                                        </td>
                                        <td style="text-align: center;">
                                            <input type="number" step="0.1" min="1" max="10"
                                                wire:model.defer="nilaiInputs.{{ $komponen->id }}.nilai_ujian"
                                                @disabled($isFinal)
                                                class="er-input er-input-score {{ $belowU ? 'er-input-low' : '' }}" />
                                        </td>
                                    @else
                                        <td colspan="2">
                                            <select wire:model.defer="nilaiInputs.{{ $komponen->id }}.huruf" @disabled($isFinal) class="er-select">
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

                <div class="er-grid-2">
                    <div class="er-card er-stack">
                        <div class="er-card-header" style="margin-bottom: 0;">
                            <h3 class="er-card-title">Capaian Tahfidz</h3>
                        </div>
                        <div class="er-grid-3">
                            <div class="er-field">
                                <label>Juz Awal</label>
                                <input type="number" step="0.1" wire:model.defer="tahfidz.juz_awal" @disabled($isFinal) class="er-input" />
                            </div>
                            <div class="er-field">
                                <label>Surat Awal</label>
                                <input type="text" wire:model.defer="tahfidz.surat_awal" @disabled($isFinal) class="er-input" />
                            </div>
                            <div class="er-field">
                                <label>Ayat Awal</label>
                                <input type="number" wire:model.defer="tahfidz.ayat_awal" @disabled($isFinal) class="er-input" />
                            </div>
                            <div class="er-field">
                                <label>Jumlah (Juz)</label>
                                <input type="number" step="0.1" wire:model.defer="tahfidz.jumlah_hafalan" @disabled($isFinal) class="er-input" />
                            </div>
                            <div class="er-field">
                                <label>Surat Akhir</label>
                                <input type="text" wire:model.defer="tahfidz.surat_akhir" @disabled($isFinal) class="er-input" />
                            </div>
                            <div class="er-field">
                                <label>Ayat Akhir</label>
                                <input type="number" wire:model.defer="tahfidz.ayat_akhir" @disabled($isFinal) class="er-input" />
                            </div>
                        </div>
                    </div>

                    <div class="er-card er-stack">
                        <div class="er-card-header" style="margin-bottom: 0;">
                            <h3 class="er-card-title">Ketidakhadiran &amp; Catatan Wali Kelas</h3>
                        </div>
                        <div class="er-grid-3">
                            <div class="er-field">
                                <label>Sakit</label>
                                <input type="number" min="0" wire:model.defer="kehadiran.sakit" @disabled($isFinal) class="er-input" />
                            </div>
                            <div class="er-field">
                                <label>Izin</label>
                                <input type="number" min="0" wire:model.defer="kehadiran.izin" @disabled($isFinal) class="er-input" />
                            </div>
                            <div class="er-field">
                                <label>Alpa / Tanpa Izin</label>
                                <input type="number" min="0" wire:model.defer="kehadiran.alpa" @disabled($isFinal) class="er-input" />
                            </div>
                        </div>
                        <div class="er-field">
                            <label>Catatan Wali Kelas</label>
                            <textarea rows="3" wire:model.defer="kehadiran.catatan" @disabled($isFinal) class="er-textarea"></textarea>
                            @if(!$isFinal && $this->bankKalimat->isNotEmpty())
                                <div class="er-chip-list">
                                    @foreach($this->bankKalimat as $bk)
                                        <button type="button" wire:click="applyBankKalimat({{ \Illuminate\Support\Js::from($bk->kalimat) }})" class="er-chip">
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
                            Simpan Nilai &amp; Catatan
                        </x-filament::button>
                    </div>
                @endif
            </form>
        @else
            <div class="er-empty">
                Belum ada kelas / santri yang diampu atau periode aktif belum tersedia.
            </div>
        @endif
    </div>
</x-filament-panels::page>
