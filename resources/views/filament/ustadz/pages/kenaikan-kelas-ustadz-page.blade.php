<x-filament-panels::page>
    <div class="er-stack">
        <div class="er-card">
            <div class="er-card-header" style="margin-bottom: 0.75rem;">
                <div>
                    <h3 class="er-card-title">Cara Menaikkan Kelas Santri</h3>
                    <p class="er-card-subtitle">
                        1) Pastikan rapor <strong>Semester 2</strong> santri sudah <strong>Final</strong>. &nbsp;
                        2) Pastikan <strong>Tahun Ajaran berikutnya</strong> dan <strong>Kelas tujuan</strong> sudah dibuat Admin. &nbsp;
                        3) Pilih <strong>Kelas Tujuan</strong>, tentukan keputusan tiap santri, lalu klik <strong>Simpan &amp; Finalisasi Kenaikan Kelas</strong>.
                    </p>
                </div>
            </div>

            <div class="er-grid-2">
                <div class="er-field">
                    <label for="kelasAsalId">Kelas yang Anda Walikan</label>
                    <select id="kelasAsalId" wire:model.live="kelasAsalId" class="er-select">
                        <option value="">-- Pilih Kelas --</option>
                        @foreach($this->kelasAsalList as $kelas)
                            <option value="{{ $kelas->id }}">{{ $kelas->tahunAjaran->nama }} · {{ $kelas->nama }} (Tingkat {{ $kelas->tingkat }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="er-field">
                    <label for="kelasTujuanId">Kelas Tujuan (Wajib untuk Naik / Tinggal)</label>
                    <select id="kelasTujuanId" wire:model="kelasTujuanId" class="er-select" @disabled($this->kelasTujuanList->isEmpty())>
                        <option value="">
                            @if(!$kelasAsalId)
                                -- Pilih kelas asal dulu --
                            @elseif(!$hasNextTahunAjaran)
                                -- Tahun ajaran berikutnya belum dibuat Admin --
                            @elseif($this->kelasTujuanList->isEmpty())
                                -- Belum ada kelas di tahun ajaran {{ $nextTahunAjaranNama }} --
                            @else
                                -- Pilih Kelas Tujuan ({{ $nextTahunAjaranNama }}) --
                            @endif
                        </option>
                        @foreach($this->kelasTujuanList as $kelas)
                            <option value="{{ $kelas->id }}">{{ $kelas->tahunAjaran->nama }} · {{ $kelas->nama }} (Tingkat {{ $kelas->tingkat }})</option>
                        @endforeach
                    </select>
                    @if($kelasAsalId && !$hasNextTahunAjaran)
                        <p class="er-text-danger" style="font-size: 0.8rem; margin: 0.4rem 0 0;">
                            Tahun ajaran berikutnya belum ada. Minta <strong>Admin</strong> menambah Tahun Ajaran baru (mis. <code>2027/2028</code>) dan Kelas tujuannya terlebih dahulu.
                        </p>
                    @elseif($kelasAsalId && $hasNextTahunAjaran && $this->kelasTujuanList->isEmpty())
                        <p class="er-text-danger" style="font-size: 0.8rem; margin: 0.4rem 0 0;">
                            Tahun ajaran <strong>{{ $nextTahunAjaranNama }}</strong> sudah ada, tetapi belum memiliki kelas. Minta <strong>Admin</strong> membuat kelas tujuan di tahun ajaran tersebut.
                        </p>
                    @endif
                </div>
            </div>
        </div>

        @if($kelasAsalId && !$hasSemester2)
            <div class="er-card" style="border-color: #f59e0b;">
                <span class="er-badge er-badge-warning">Periode Semester 2 Belum Ada</span>
                <p class="er-text-muted" style="margin: 0.5rem 0 0;">
                    Kenaikan kelas hanya bisa diproses setelah <strong>Admin</strong> menambahkan periode kedua (<strong>Semester 2</strong>) pada tahun ajaran ini dan rapornya difinalisasi.
                </p>
            </div>
        @endif

        @if(count($rows) > 0)
            <div class="er-table-wrap">
                <table class="er-table">
                    <thead>
                        <tr>
                            <th style="width: 3rem;">#</th>
                            <th>No. Induk</th>
                            <th>Nama Santri</th>
                            <th style="width: 10rem;">Rapor Semester 2</th>
                            <th style="width: 14rem;">Keputusan Kenaikan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($rows as $i => $row)
                            <tr>
                                <td class="er-text-muted">{{ $i + 1 }}</td>
                                <td class="er-mono">{{ $row['no_induk'] }}</td>
                                <td><strong>{{ $row['nama'] }}</strong></td>
                                <td>
                                    @if($row['s2_final'] ?? false)
                                        <span class="er-badge er-badge-success">Final</span>
                                    @else
                                        <span class="er-badge er-badge-warning">Belum Final</span>
                                    @endif
                                </td>
                                <td>
                                    <select wire:model="rows.{{ $i }}.keputusan" class="er-select">
                                        <option value="naik">Naik Kelas</option>
                                        <option value="tinggal">Tinggal Kelas</option>
                                        <option value="lulus">Lulus</option>
                                        <option value="keluar">Keluar</option>
                                    </select>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="er-toolbar-group">
                <x-filament::button wire:click="proses" wire:confirm="Simpan & proses keputusan kenaikan kelas untuk seluruh santri di kelas ini?" icon="heroicon-o-check-circle">
                    Simpan &amp; Finalisasi Kenaikan Kelas
                </x-filament::button>
                @if($kelasAsalId)
                    <a href="{{ route('pdf.rapor.kelas', $kelasAsalId) }}" target="_blank" class="er-btn-link">
                        Cetak PDF Rapor Kelas
                    </a>
                @endif
            </div>
        @else
            <div class="er-empty">
                Anda belum ditetapkan sebagai Wali Kelas pada kelas mana pun (atau kelas belum memiliki santri).
            </div>
        @endif
    </div>
</x-filament-panels::page>
