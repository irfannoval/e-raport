<?php

namespace App\Filament\Admin\Resources\TahunAjaranResource\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PeriodeRelationManager extends RelationManager
{
    protected static string $relationship = 'periode';

    protected static ?string $title = 'Periode / Semester';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nama')
                ->label('Nama Periode')
                ->placeholder('Semester 1 / Semester 2')
                ->required()
                ->maxLength(50),
            DatePicker::make('tanggal_mulai')->label('Tanggal Mulai'),
            DatePicker::make('tanggal_selesai')->label('Tanggal Selesai')->afterOrEqual('tanggal_mulai'),
            DatePicker::make('tanggal_rapor')->label('Tanggal Rapor'),
            Toggle::make('is_aktif')->label('Periode Aktif')->helperText('Mengaktifkan periode ini otomatis menonaktifkan periode lain.'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama')->label('Periode')->sortable(),
                TextColumn::make('tanggal_mulai')->label('Mulai')->date('d M Y'),
                TextColumn::make('tanggal_selesai')->label('Selesai')->date('d M Y'),
                TextColumn::make('tanggal_rapor')->label('Tgl Rapor')->date('d M Y'),
                IconColumn::make('is_aktif')->label('Aktif')->boolean(),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
