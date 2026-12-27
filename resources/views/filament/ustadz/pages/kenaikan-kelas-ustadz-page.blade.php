<x-filament-panels::page>
    <div class="er-stack">
        <div class="er-card">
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
                    <label for="kelasTujuanId">Kelas Tujuan (Opsional, untuk Naik/Tinggal)</label>
                    <select id="kelasTujuanId" wire:model="kelasTujuanId" class="er-select">
                        <option value="">-- Hanya Simpan Keputusan / Pilih Nanti --</option>
                        @foreach($this->kelasTujuanList as $kelas)
                            <option value="{{ $kelas->id }}">{{ $kelas->tahunAjaran->nama }} · {{ $kelas->nama }} (Tingkat {{ $kelas->tingkat }})</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        @if(count($rows) > 0)
            <div class="er-table-wrap">
                <table class="er-table">
                    <thead>
                        <tr>
                            <th style="width: 3rem;">#</th>
                            <th>No. Induk</th>
                            <th>Nama Santri</th>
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
