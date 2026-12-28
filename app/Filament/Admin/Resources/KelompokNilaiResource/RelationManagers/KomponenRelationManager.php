<?php

namespace App\Filament\Admin\Resources\KelompokNilaiResource\RelationManagers;

use App\Models\Komponen;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class KomponenRelationManager extends RelationManager
{
    protected static string $relationship = 'komponen';

    protected static ?string $title = 'Daftar Mata Pelajaran / Komponen';

    /** @return array<string, string> */
    public static function tingkatOptions(): array
    {
        return [
            '1 MDW' => '1 MDW',
            '2 MDW' => '2 MDW',
            '3 MDW' => '3 MDW',
            '1 MDU' => '1 MDU',
            '2 MDU' => '2 MDU',
            '3 MDU' => '3 MDU',
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nama')->label('Nama (Indonesia)')->required(),
            TextInput::make('nama_arab')->label('Nama (Arab)')->extraInputAttributes(['dir' => 'rtl']),
            Select::make('tingkat')
                ->label('Tingkat')
                ->options(self::tingkatOptions())
                ->placeholder('Semua Tingkat')
                ->nullable()
                ->helperText('Kosongkan jika berlaku untuk semua tingkat.'),
            TextInput::make('kkm')->label('KKM')->numeric()->minValue(1)->maxValue(10)->step(0.1),
            TextInput::make('urutan')->label('Urutan')->numeric()->default(1)->required(),
            Toggle::make('is_aktif')->label('Aktif')->default(true),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('urutan')->label('#')->sortable(),
                TextColumn::make('nama')->label('Nama')->searchable(),
                TextColumn::make('nama_arab')->label('Arab'),
                TextColumn::make('tingkat')
                    ->label('Tingkat')
                    ->badge()
                    ->color('primary')
                    ->placeholder('Semua'),
                TextColumn::make('kkm')->label('KKM')->placeholder('-'),
                IconColumn::make('is_aktif')->label('Aktif')->boolean(),
            ])
            ->filters([
                SelectFilter::make('tingkat')
                    ->label('Tingkat')
                    ->options(self::tingkatOptions()),
            ])
            ->defaultSort('urutan')
            ->headerActions([CreateAction::make()])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->hidden(fn (Komponen $record) => $record->nilai()->exists())
                    ->tooltip('Komponen yang sudah bernilai hanya bisa dinonaktifkan.'),
            ]);
    }
}
