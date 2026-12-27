<?php

namespace App\Filament\Admin\Pages;

use App\Enums\KategoriKalimat;
use App\Models\BankKalimat;
use App\Models\ProfilLembaga;
use App\Models\SkalaPredikat;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use UnitEnum;

class KelolaProfilLembaga extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Profil & Pengaturan';

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $title = 'Profil Lembaga & Pengaturan Rapor';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.admin.pages.kelola-profil-lembaga';

    public ?array $data = [];

    public function mount(): void
    {
        $profil = ProfilLembaga::with(['skalaPredikat', 'bankKalimat'])->first();
        if (! $profil) {
            $profil = ProfilLembaga::create([
                'nama' => 'Pondok Pesantren',
            ]);
        }

        $this->form->fill([
            'nama' => $profil->nama,
            'alamat' => $profil->alamat,
            'pimpinan' => $profil->pimpinan,
            'logo' => $profil->logo,
            'skala_predikat' => $profil->skalaPredikat->map(fn ($s) => [
                'nilai_minimal' => (float) $s->nilai_minimal,
                'predikat' => $s->predikat,
                'arti' => $s->arti,
            ])->all(),
            'bank_kalimat' => $profil->bankKalimat->map(fn ($b) => [
                'kategori' => $b->kategori->value,
                'kalimat' => $b->kalimat,
            ])->all(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Identitas Pondok Pesantren')->schema([
                    TextInput::make('nama')->label('Nama Pondok / Lembaga')->required(),
                    TextInput::make('pimpinan')->label('Nama Pimpinan / Mudir'),
                    Textarea::make('alamat')->label('Alamat')->rows(2)->columnSpanFull(),
                    FileUpload::make('logo')
                        ->label('Logo Lembaga')
                        ->image()
                        ->disk('public')
                        ->directory('logo')
                        ->columnSpanFull(),
                ])->columns(2),
                Section::make('Skala Predikat Nilai (1–10)')->schema([
                    Repeater::make('skala_predikat')
                        ->label('')
                        ->schema([
                            TextInput::make('nilai_minimal')->label('Nilai Minimal')->numeric()->minValue(0)->maxValue(10)->step(0.1)->required(),
                            TextInput::make('predikat')->label('Predikat (Arab/Latin)')->required(),
                            TextInput::make('arti')->label('Arti')->required(),
                        ])
                        ->columns(3)
                        ->addActionLabel('Tambah Predikat'),
                ]),
                Section::make('Bank Kalimat Catatan')->schema([
                    Repeater::make('bank_kalimat')
                        ->label('')
                        ->schema([
                            Select::make('kategori')
                                ->label('Kategori')
                                ->options([
                                    KategoriKalimat::Tinggi->value => 'Tinggi',
                                    KategoriKalimat::Sedang->value => 'Sedang',
                                    KategoriKalimat::Rendah->value => 'Rendah',
                                ])
                                ->required(),
                            Textarea::make('kalimat')->label('Kalimat Catatan')->rows(2)->required()->columnSpan(2),
                        ])
                        ->columns(3)
                        ->addActionLabel('Tambah Kalimat'),
                ]),
            ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();

        DB::transaction(function () use ($state): void {
            $profil = ProfilLembaga::first() ?? new ProfilLembaga();
            $profil->fill([
                'nama' => $state['nama'],
                'alamat' => $state['alamat'] ?? null,
                'pimpinan' => $state['pimpinan'] ?? null,
                'logo' => $state['logo'] ?? null,
            ]);
            $profil->save();

            SkalaPredikat::where('profil_lembaga_id', $profil->id)->delete();
            foreach ($state['skala_predikat'] ?? [] as $item) {
                SkalaPredikat::create([
                    'profil_lembaga_id' => $profil->id,
                    'nilai_minimal' => $item['nilai_minimal'],
                    'predikat' => $item['predikat'],
                    'arti' => $item['arti'],
                ]);
            }

            BankKalimat::where('profil_lembaga_id', $profil->id)->delete();
            foreach ($state['bank_kalimat'] ?? [] as $item) {
                BankKalimat::create([
                    'profil_lembaga_id' => $profil->id,
                    'kategori' => $item['kategori'],
                    'kalimat' => $item['kalimat'],
                ]);
            }
        });

        Notification::make()->title('Profil dan pengaturan berhasil disimpan.')->success()->send();
    }
}
