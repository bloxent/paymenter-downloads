<?php

namespace Paymenter\Extensions\Others\BloxentDownloads\Admin\Resources;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Paymenter\Extensions\Others\BloxentDownloads\Models\File;
use Paymenter\Extensions\Others\BloxentDownloads\Models\Version;
use Paymenter\Extensions\Others\BloxentDownloads\Shelf;

class VersionResource extends Resource
{
    protected static ?string $model = Version::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-history-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Downloads';

    protected static ?string $modelLabel = 'version';

    protected static ?string $slug = 'bloxent-downloads-versions';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        $new = fn (string $operation): bool => $operation === 'create';

        return $schema->columns(1)->components([
            Select::make('file_id')->label('Of which file')->options(fn (): array => File::orderBy('name')->pluck('name', 'id')->all())->required()->disabledOn('edit'),
            TextInput::make('name')->label('Version')->required()->maxLength(40)->placeholder('1.4.0'),
            Textarea::make('notes')->label('What is new')->rows(4)->maxLength(5000),
            FileUpload::make('upload')->label('Send it here')->disk('local')->directory(Version::FOLDER)->visibility('private')->getUploadedFileNameForStorageUsing(fn (TemporaryUploadedFile $file): string => Version::keep($file->getClientOriginalName()))->visible($new)->helperText('At most '.self::most().' MB, as your server is set up.')->requiredWithout('lies'),
            Select::make('lies')->label('Or take one that is on the server')->options(fn (): array => collect(Storage::disk('local')->files(Version::INBOX))->mapWithKeys(fn (string $one): array => [$one => basename($one)])->all())->visible($new)->helperText('For large ones: put it into storage/app/'.Version::INBOX.' first.'),
        ]);
    }

    /** Three limits, the smallest counts: PHP has two, Livewire takes 12 MB if nobody changed it. */
    private static function most(): int
    {
        $rule = collect((array) (config('livewire.temporary_file_upload.rules') ?? 'max:12288'))->flatMap(fn ($one): array => is_string($one) ? explode('|', $one) : [])->map(fn (string $one): ?int => str_starts_with($one, 'max:') ? (int) ((int) substr($one, 4) / 1024) : null)->filter()->min();

        return (int) collect([$rule, ...array_map(fn (string $one): int => (int) (ini_parse_quantity((string) ini_get($one)) / 1048576), ['upload_max_filesize', 'post_max_size'])])->filter()->min();
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->modifyQueryUsing(fn ($query) => $query->with('file'))->emptyStateHeading('No versions yet')
            ->columns([
                TextColumn::make('file.name')->label('File')->searchable(),
                TextColumn::make('name')->label('Version')->description(fn (Version $record): string => "$record->called, ".$record->large()),
                TextColumn::make('sha256')->label('SHA-256')->limit(12)->copyable()->copyableState(fn (Version $record): string => (string) $record->sha256),
                TextColumn::make('loads')->label('Loaded')->sortable(),
                TextColumn::make('created_at')->label('Since')->since()->sortable(),
            ])
            ->filters([SelectFilter::make('file_id')->label('File')->relationship('file', 'name')])
            ->recordActions([
                Action::make('tell')->label('Send letters')->authorize('update')->visible(fn (Version $record): bool => $record->told_at === null)->requiresConfirmation()
                    ->modalDescription(fn (Version $record): string => 'To everybody with an active service it comes with: '.Shelf::buyers($record)->count().'. They read what is new.')->action(fn (Version $record) => Notification::make()->title('Letters: '.Shelf::tell($record))->success()->send()),
                EditAction::make(), DeleteAction::make()->modalDescription('It is deleted from the disk too.'),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => VersionResource\Pages\ManageVersions::route('/')];
    }
}
