<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\TahunAjaranResource\Pages;
use App\Filament\Admin\Resources\TahunAjaranResource\RelationManagers\PeriodeRelationManager;
use App\Models\TahunAjaran;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class TahunAjaranResource extends Resource
{
    protected static ?string $model = TahunAjaran::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $navigationLabel = 'Tahun Ajaran';

    protected static string|UnitEnum|null $navigationGroup = 'Data Master';

    protected static ?string $pluralModelLabel = 'Tahun Ajaran';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nama')
                ->label('Tahun Ajaran')
                ->placeholder('Contoh: 2026/2027')
                ->required()
                ->maxLength(20)
                ->unique(ignoreRecord: true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama')->label('Tahun Ajaran')->searchable()->sortable(),
                TextColumn::make('periode_count')->label('Jumlah Periode')->counts('periode'),
                TextColumn::make('kelas_count')->label('Jumlah Kelas')->counts('kelas'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->before(function (DeleteAction $action, TahunAjaran $record): void {
                        $reason = $record->deleteRestrictionReason();
                        if ($reason !== null) {
                            Notification::make()
                                ->title('Tidak Dapat Menghapus Tahun Ajaran')
                                ->body($reason)
                                ->danger()
                                ->send();

                            $action->halt();
                        }
                    }),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            PeriodeRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTahunAjarans::route('/'),
            'create' => Pages\CreateTahunAjaran::route('/create'),
            'edit' => Pages\EditTahunAjaran::route('/{record}/edit'),
        ];
    }
}
