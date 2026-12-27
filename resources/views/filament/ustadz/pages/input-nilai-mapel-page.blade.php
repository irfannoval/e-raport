<x-filament-panels::page>
    <div class="er-stack">
        <div class="er-card">
            <div class="er-grid-2">
                <div class="er-field">
                    <label for="assignmentId">Kelas &amp; Mata Pelajaran yang Diampu</label>
                    <select id="assignmentId" wire:model.live="assignmentId" class="er-select">
                        <option value="">-- Pilih Kelas &amp; Mapel --</option>
                        @foreach($this->assignmentList as $a)
                            <option value="{{ $a->id }}">
                                {{ $a->kelas->tahunAjaran->nama }} · {{ $a->kelas->nama }} — {{ $a->komponen->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="er-field">
                    <label for="periodeId">Periode / Semester</label>
                    <select id="periodeId" wire:model.live="periodeId" class="er-select">
                        @foreach($this->periodeList as $periode)
                            <option value="{{ $periode->id }}">
                                {{ $periode->tahunAjaran->nama }} · {{ $periode->nama }} {{ $periode->is_aktif ? '(Aktif)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        @if($this->selectedAssignment && $periodeId)
            @php
                $komponen = $this->selectedAssignment->komponen;
                $isAngka = $komponen->kelompokNilai?->jenis_isian === \App\Enums\JenisIsian::Angka;
                $kkm = $komponen->kkm !== null ? (float) $komponen->kkm : null;
            @endphp

            <div class="er-card er-toolbar">
                <div>
                    <div style="font-size: 1rem; font-weight: 700;">
                        {{ $komponen->nama }}
                        @if($komponen->nama_arab)
                            <span class="er-arab" style="margin-right: 0.35rem; font-weight: 400;">({{ $komponen->nama_arab }})</span>
                        @endif
                    </div>
                    <div class="er-text-muted">
                        Kelas <strong>{{ $this->selectedAssignment->kelas->nama }}</strong> · KKM: <strong>{{ $kkm ?? '-' }}</strong> · Skala nilai 1–10
                    </div>
                </div>
                <span class="er-badge er-badge-neutral">{{ count($rows) }} Santri</span>
            </div>

            @if(count($rows) > 0)
                <form wire:submit="save" class="er-stack">
                    <div class="er-table-wrap">
                        <table class="er-table">
                            <thead>
                                <tr>
                                    <th style="width: 3rem;">#</th>
                                    <th>No. Induk</th>
                                    <th>Nama Santri</th>
                                    @if($isAngka)
                                        <th style="width: 10rem;">Nilai Harian</th>
                                        <th style="width: 10rem;">Nilai Ujian</th>
                                    @else
                                        <th style="width: 14rem;">Penilaian</th>
                                    @endif
                                    <th style="width: 7rem;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($rows as $i => $row)
                                    @php
                                        $h = $row['nilai_harian'];
                                        $u = $row['nilai_ujian'];
                                        $belowH = $kkm !== null && $h !== null && $h !== '' && (float) $h < $kkm;
                                        $belowU = $kkm !== null && $u !== null && $u !== '' && (float) $u < $kkm;
                                    @endphp
                                    <tr>
                                        <td class="er-text-muted">{{ $i + 1 }}</td>
                                        <td class="er-mono">{{ $row['no_induk'] }}</td>
                                        <td><strong>{{ $row['nama'] }}</strong></td>
                                        @if($isAngka)
                                            <td>
                                                <input type="number" step="0.1" min="1" max="10"
                                                    wire:model.defer="rows.{{ $i }}.nilai_harian"
                                                    @disabled($row['is_final'])
                                                    class="er-input er-input-score {{ $belowH ? 'er-input-low' : '' }}" />
                                            </td>
                                            <td>
                                                <input type="number" step="0.1" min="1" max="10"
                                                    wire:model.defer="rows.{{ $i }}.nilai_ujian"
                                                    @disabled($row['is_final'])
                                                    class="er-input er-input-score {{ $belowU ? 'er-input-low' : '' }}" />
                                            </td>
                                        @else
                                            <td>
                                                <select wire:model.defer="rows.{{ $i }}.huruf" @disabled($row['is_final']) class="er-select">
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
                                        <td>
                                            <span class="er-badge {{ $row['is_final'] ? 'er-badge-success' : 'er-badge-warning' }}">
                                                {{ $row['is_final'] ? 'Final' : 'Draf' }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div>
                        <x-filament::button type="submit" icon="heroicon-o-check">
                            Simpan Nilai Mapel
                        </x-filament::button>
                    </div>
                </form>
            @else
                <div class="er-empty">
                    Belum ada santri terdaftar di kelas ini.
                </div>
            @endif
        @else
            <div class="er-empty">
                Belum ada mata pelajaran yang ditugaskan kepada Anda. Hubungi <strong>Admin</strong> untuk penugasan pengajar mapel.
            </div>
        @endif
    </div>
</x-filament-panels::page>
