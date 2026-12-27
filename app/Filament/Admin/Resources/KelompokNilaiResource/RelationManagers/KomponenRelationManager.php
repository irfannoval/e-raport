<?php

namespace App\Filament\Admin\Resources\KelompokNilaiResource\RelationManagers;

use App\Models\Komponen;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class KomponenRelationManager extends RelationManager
{
    protected static string $relationship = 'komponen';

    protected static ?string $title = 'Daftar Mata Pelajaran / Komponen';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nama')->label('Nama (Indonesia)')->required(),
            TextInput::make('nama_arab')->label('Nama (Arab)')->extraInputAttributes(['dir' => 'rtl']),
            TextInput::make('tingkat')->label('Tingkat')->placeholder('Kosong = semua tingkat')->maxLength(30),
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
                TextColumn::make('tingkat')->label('Tingkat')->placeholder('Semua'),
                TextColumn::make('kkm')->label('KKM')->placeholder('-'),
                IconColumn::make('is_aktif')->label('Aktif')->boolean(),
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
