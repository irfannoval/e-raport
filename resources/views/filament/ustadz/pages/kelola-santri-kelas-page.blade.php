<x-filament-panels::page>
    <div class="er-stack">
        <div class="er-card">
            <div class="er-field">
                <label for="kelasId">Pilih Kelas yang Anda Ajar / Wali Kelas</label>
                <select id="kelasId" wire:model.live="kelasId" class="er-select">
                    <option value="">-- Pilih Kelas --</option>
                    @foreach($this->kelasList as $kelas)
                        @php
                            $roles = [];
                            if ($kelas->wali_kelas_id === auth()->user()?->ustadz?->id) {
                                $roles[] = 'Wali Kelas';
                            }
                            if ($kelas->pengajarMapel->isNotEmpty()) {
                                $roles[] = 'Mapel: ' . $kelas->pengajarMapel->pluck('komponen.nama')->implode(', ');
                            }
                        @endphp
                        <option value="{{ $kelas->id }}">
                            {{ $kelas->tahunAjaran->nama }} · {{ $kelas->nama }} — {{ implode(' | ', $roles) }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        @if($this->selectedKelas)
            <div class="er-grid-2">
                <form wire:submit="tambahSantriAda" class="er-card er-stack">
                    <div class="er-card-header" style="margin-bottom: 0;">
                        <div>
                            <h3 class="er-card-title">Tambahkan Santri yang Sudah Ada</h3>
                            <p class="er-card-subtitle">Pilih dari data santri aktif pesantren</p>
                        </div>
                    </div>
                    <div class="er-field">
                        <label for="existingSantriId">Santri</label>
                        <select id="existingSantriId" wire:model="existingSantriId" class="er-select" required>
                            <option value="">-- Pilih Santri --</option>
                            @foreach($this->availableSantri as $santri)
                                <option value="{{ $santri->id }}">{{ $santri->no_induk }} · {{ $santri->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-filament::button type="submit" icon="heroicon-o-plus">
                            Masukkan ke Kelas
                        </x-filament::button>
                    </div>
                </form>

                <form wire:submit="tambahSantriBaru" class="er-card er-stack">
                    <div class="er-card-header" style="margin-bottom: 0;">
                        <div>
                            <h3 class="er-card-title">Tambah Santri Baru ke Kelas Ini</h3>
                            <p class="er-card-subtitle">Otomatis tersimpan ke master santri &amp; masuk kelas</p>
                        </div>
                    </div>
                    <div class="er-grid-2">
                        <div class="er-field">
                            <label>No. Induk</label>
                            <input type="text" wire:model.defer="newSantri.no_induk" class="er-input" placeholder="Mis. 2026001" required />
                        </div>
                        <div class="er-field">
                            <label>Nama Lengkap</label>
                            <input type="text" wire:model.defer="newSantri.nama" class="er-input" required />
                        </div>
                        <div class="er-field">
                            <label>Jenis Kelamin</label>
                            <select wire:model.defer="newSantri.jenis_kelamin" class="er-select" required>
                                <option value="L">Laki-laki</option>
                                <option value="P">Perempuan</option>
                            </select>
                        </div>
                        <div class="er-field">
                            <label>Tanggal Lahir (Opsional)</label>
                            <input type="date" wire:model.defer="newSantri.tanggal_lahir" class="er-input" />
                        </div>
                    </div>
                    <div>
                        <x-filament::button type="submit" color="success" icon="heroicon-o-user-plus">
                            Simpan &amp; Tambahkan
                        </x-filament::button>
                    </div>
                </form>
            </div>

            <form wire:submit="imporExcel" class="er-card er-stack">
                <div class="er-card-header" style="margin-bottom: 0;">
                    <div>
                        <h3 class="er-card-title">Impor Santri dari Excel / CSV</h3>
                        <p class="er-card-subtitle">Kolom: <code>no_induk</code>, <code>nama</code>, <code>jenis_kelamin</code> (L/P), <code>tanggal_lahir</code> (YYYY-MM-DD opsional). Otomatis masuk ke kelas <strong>{{ $this->selectedKelas->nama }}</strong>.</p>
                    </div>
                    <x-filament::button type="button" color="gray" wire:click="downloadTemplate" icon="heroicon-o-arrow-down-tray" size="sm">
                        Unduh Template Excel
                    </x-filament::button>
                </div>
                <div class="er-toolbar">
                    <div style="flex: 1; min-width: 240px;">
                        <input type="file" wire:model="importFile" accept=".xlsx,.csv,.txt" class="er-file-input" required />
                    </div>
                    <x-filament::button type="submit" color="info" icon="heroicon-o-arrow-up-tray">
                        Impor ke Kelas
                    </x-filament::button>
                </div>
            </form>

            <div class="er-table-wrap">
                <table class="er-table">
                    <thead>
                        <tr>
                            <th style="width: 3rem;">#</th>
                            <th>No. Induk</th>
                            <th>Nama Santri</th>
                            <th>JK</th>
                            <th>Status Rapor</th>
                            <th style="width: 10rem;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($this->anggotaList as $i => $anggota)
                            @php
                                $hasFinal = $anggota->rapor->contains(fn ($r) => $r->isFinal());
                            @endphp
                            <tr>
                                <td class="er-text-muted">{{ $i + 1 }}</td>
                                <td class="er-mono">{{ $anggota->santri->no_induk }}</td>
                                <td><strong>{{ $anggota->santri->nama }}</strong></td>
                                <td>{{ $anggota->santri->jenis_kelamin?->value ?? '-' }}</td>
                                <td>
                                    <span class="er-badge {{ $hasFinal ? 'er-badge-success' : 'er-badge-warning' }}">
                                        {{ $hasFinal ? 'Final' : 'Draf' }}
                                    </span>
                                </td>
                                <td>
                                    @if(!$hasFinal)
                                        <button type="button" wire:click="hapusDariKelas({{ $anggota->id }})" wire:confirm="Keluarkan santri ini dari kelas?" class="er-chip er-text-danger">
                                            Keluarkan
                                        </button>
                                    @else
                                        <span class="er-text-muted">Terkunci</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 2rem;" class="er-text-muted">
                                    Belum ada santri di kelas ini. Tambahkan santri lewat form di atas.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @else
            <div class="er-empty">
                Anda belum ditugaskan sebagai Wali Kelas atau Pengajar Mapel di kelas mana pun. Hubungi <strong>Admin</strong> untuk penugasan kelas.
            </div>
        @endif
    </div>
</x-filament-panels::page>
