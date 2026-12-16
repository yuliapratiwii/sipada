<?php

namespace App\Filament\Resources;

use App\Filament\Resources\KodeArsipResource\Pages\ManageKodeArsip;
use App\Models\KodeArsip;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class KodeArsipResource extends Resource
{
    protected static ?string $model = KodeArsip::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static ?string $navigationLabel = 'Kode Arsip';

    protected static ?string $modelLabel = 'Kode Arsip';

    protected static ?string $pluralModelLabel = 'Kode Arsip';

    protected static string|\UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('kode')
                ->label('Kode Arsip')
                ->placeholder('VS.600')
                ->required()
                ->unique(ignoreRecord: true)
                ->maxLength(30),
            TextInput::make('kategori')
                ->label('Kategori')
                ->placeholder('VS')
                ->maxLength(100),
            Textarea::make('uraian')
                ->label('Uraian')
                ->required()
                ->rows(3),
            Toggle::make('aktif')
                ->label('Aktif')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('kode')
            ->paginated([25, 50, 100])
            ->columns([
                TextColumn::make('kode')
                    ->label('Kode')
                    ->searchable()
                    ->sortable()
                    ->extraAttributes(['class' => 'font-mono-nomor font-semibold']),
                TextColumn::make('kategori')
                    ->label('Kategori')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('uraian')
                    ->label('Uraian')
                    ->searchable()
                    ->wrap(),
                IconColumn::make('aktif')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make()->label('Ubah'),
                DeleteAction::make()->label('Hapus'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageKodeArsip::route('/'),
        ];
    }
}
