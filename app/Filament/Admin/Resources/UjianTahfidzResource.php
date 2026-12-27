<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\UjianTahfidzResource\Pages;
use App\Models\UjianTahfidz;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class UjianTahfidzResource extends Resource
{
    protected static ?string $model = UjianTahfidz::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?string $navigationLabel = 'Ujian Tahfidz';

    protected static string|UnitEnum|null $navigationGroup = 'Akademik';

    protected static ?string $pluralModelLabel = 'Ujian Tahfidz';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('santri_id')
                ->label('Santri')
                ->relationship('santri', 'nama')
                ->searchable()
                ->preload()
                ->required(),
            Select::make('penguji_id')
                ->label('Penguji (Ustadz)')
                ->relationship('penguji', 'nama')
                ->searchable()
                ->preload()
                ->required(),
            DatePicker::make('tanggal')->label('Tanggal Ujian')->default(now())->required(),
            Select::make('jenis')
                ->label('Jenis Ujian')
                ->options([
                    'Ujian Juz' => 'Ujian Juz',
                    'Tasmi\'' => 'Tasmi\'',
                    'Khatam' => 'Khatam',
                    'Wisuda' => 'Wisuda',
                ])
                ->required(),
            TextInput::make('nilai')->label('Nilai / Predikat')->placeholder('Mis. Mumtaz / 9.5')->maxLength(30),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('tanggal')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('santri.nama')->label('Santri')->searchable()->sortable(),
                TextColumn::make('jenis')->label('Jenis')->badge(),
                TextColumn::make('penguji.nama')->label('Penguji'),
                TextColumn::make('nilai')->label('Nilai')->placeholder('-'),
            ])
            ->defaultSort('tanggal', 'desc')
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUjianTahfidzs::route('/'),
            'create' => Pages\CreateUjianTahfidz::route('/create'),
            'edit' => Pages\EditUjianTahfidz::route('/{record}/edit'),
        ];
    }
}
