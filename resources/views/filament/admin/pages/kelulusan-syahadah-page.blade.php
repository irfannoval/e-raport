<x-filament-panels::page>
    <div class="er-stack">
        <form wire:submit="terbitkan" class="er-card er-stack">
            <div class="er-card-header" style="margin-bottom: 0;">
                <div>
                    <h3 class="er-card-title">Terbitkan Syahadah Kelulusan</h3>
                    <p class="er-card-subtitle">Status santri otomatis diubah menjadi Lulus dan sertifikat siap dicetak dalam format PDF Arab RTL.</p>
                </div>
            </div>
            <div class="er-grid-3">
                <div class="er-field">
                    <label for="santriId">Santri</label>
                    <select id="santriId" wire:model="santriId" class="er-select">
                        <option value="">-- Pilih Santri --</option>
                        @foreach($this->santriList as $santri)
                            <option value="{{ $santri->id }}">{{ $santri->no_induk }} · {{ $santri->nama }} ({{ $santri->status->label() }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="er-field">
                    <label for="nomor">Nomor Syahadah</label>
                    <input id="nomor" type="text" wire:model="nomor" placeholder="SYH/2026/001" class="er-input" required />
                </div>
                <div class="er-field">
                    <label for="tanggalLulus">Tanggal Lulus</label>
                    <input id="tanggalLulus" type="date" wire:model="tanggalLulus" class="er-input" required />
                </div>
            </div>
            <div>
                <x-filament::button type="submit" icon="heroicon-o-check-badge">
                    Tetapkan Lulus &amp; Terbitkan Syahadah
                </x-filament::button>
            </div>
        </form>

        <div class="er-table-wrap">
            <table class="er-table">
                <thead>
                    <tr>
                        <th>Nomor Syahadah</th>
                        <th>Santri</th>
                        <th>Tanggal Lulus</th>
                        <th style="width: 10rem;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($this->syahadahList as $item)
                        <tr>
                            <td class="er-mono">{{ $item->nomor }}</td>
                            <td><strong>{{ $item->santri->nama }}</strong></td>
                            <td>{{ $item->tanggal_lulus->format('d M Y') }}</td>
                            <td>
                                <a href="{{ route('pdf.syahadah', $item) }}" target="_blank" class="er-btn-link">
                                    Cetak PDF
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="text-align: center; padding: 2rem;" class="er-text-muted">
                                Belum ada syahadah yang diterbitkan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>
