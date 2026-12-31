<?php

namespace Paymenter\Extensions\Others\BloxentDownloads\Admin\Resources;

use App\Models\Product;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Paymenter\Extensions\Others\BloxentDownloads\Models\File;

class FileResource extends Resource
{
    protected static ?string $model = File::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-folder-download-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Downloads';

    protected static ?string $modelLabel = 'file';

    protected static ?string $slug = 'bloxent-downloads-files';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')->label('Name')->required()->maxLength(100)->placeholder('Rust map pack'),
            Textarea::make('about')->label('How to use it')->rows(3)->maxLength(3000),
            Select::make('products')->label('Comes with these products')->multiple()->options(fn (): array => Product::orderBy('name')->pluck('name', 'id')->all()),
            TextInput::make('updates_days')->label('New versions for so many days after buying')->integer()->minValue(0)->placeholder('Always')->helperText('Empty: as long as the service is active.'),
            Toggle::make('keeps')->label('Stays after the service ends')->default(true)->helperText('With the versions of that time, when it was paid for and not paid back.'),
            Toggle::make('is_on')->label('Can be loaded')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('sort')->reorderable('sort')->modifyQueryUsing(fn ($query) => $query->with('versions'))->emptyStateHeading('No files yet')
            ->columns([
                TextColumn::make('name')->label('File')->searchable(),
                TextColumn::make('version')->label('Newest version')->state(fn (File $record): ?string => $record->versions->first()?->name)->placeholder('Put one in under Versions')->description(fn (File $record): ?string => $record->versions->first()?->large()),
                TextColumn::make('products')->label('Comes with')->state(fn (File $record): string => Product::whereIn('id', $record->products ?? [])->pluck('name')->join(', ') ?: 'No product yet')->wrap(),
                TextColumn::make('loads')->label('Loaded')->state(fn (File $record): int => (int) $record->versions->sum('loads')),
                TextColumn::make('is_on')->label('State')->formatStateUsing(fn (bool $state): string => $state ? 'On' : 'Off'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()->modalDescription('All versions of it are deleted from the disk too. Customers can no longer load them.')]);
    }

    public static function getPages(): array
    {
        return ['index' => FileResource\Pages\ManageFiles::route('/')];
    }
}
