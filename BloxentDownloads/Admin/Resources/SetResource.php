<?php

namespace Paymenter\Extensions\Others\BloxentDownloads\Admin\Resources;

use App\Models\Product;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Paymenter\Extensions\Others\BloxentDownloads\Keys;
use Paymenter\Extensions\Others\BloxentDownloads\Models\Set;

class SetResource extends Resource
{
    public const array KINDS = ['stock' => 'From a list you put in', 'made' => 'Licenses we make, for your own programs'];

    protected static ?string $model = Set::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-key-2-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Downloads';

    protected static ?string $modelLabel = 'kind of key';

    protected static ?string $pluralModelLabel = 'kinds of keys';

    protected static ?string $slug = 'bloxent-downloads-sets';

    protected static ?int $navigationSort = 3;

    /** Kinds of which somebody waits for one, or that run out. */
    public static function getNavigationBadge(): ?string
    {
        return (string) (Set::where('kind', 'stock')->get()->filter(fn (Set $one): bool => Keys::wanted($one) > 0 || $one->keys()->where('state', 'free')->count() < $one->low)->count() ?: '') ?: null;
    }

    public static function form(Schema $schema): Schema
    {
        $is = fn (string $kind) => fn (Get $get): bool => $get('kind') === $kind;

        return $schema->columns(1)->components([
            Select::make('kind')->label('Where they come from')->options(self::KINDS)->default('stock')->required()->live()->disabledOn('edit'),
            TextInput::make('name')->label('Name')->required()->maxLength(100),
            Textarea::make('about')->label('How to use them')->rows(3)->maxLength(3000)->helperText('Customers read it beside their key.'),
            Select::make('products')->label('Comes with these products')->multiple()->options(fn (): array => Product::orderBy('name')->pluck('name', 'id')->all())->helperText('One key for each piece somebody buys.'),
            TextInput::make('seats')->label('On how many machines at once')->integer()->minValue(1)->maxValue(1000)->placeholder('As many as they like')->visible($is('made')),
            Toggle::make('adds_stock')->label('Sell only as many as there are')->visible($is('stock'))->helperText('New keys are added to the stock of these products. Set that stock to 0 before you put in the first ones.'),
            TextInput::make('low')->label('Tell me when fewer are left than')->integer()->minValue(0)->default(5)->required()->visible($is('stock')),
        ]);
    }

    public static function table(Table $table): Table
    {
        $free = fn (Set $record): int => $record->keys()->where('state', 'free')->count();

        return $table->defaultSort('name')->emptyStateHeading('No keys yet')
            ->columns([
                TextColumn::make('name')->label('Name')->searchable()->description(fn (Set $record): string => self::KINDS[$record->kind]),
                TextColumn::make('products')->label('Comes with')->state(fn (Set $record): string => Product::whereIn('id', $record->products ?? [])->pluck('name')->join(', ') ?: 'No product yet')->wrap(),
                TextColumn::make('left')->label('Left')->state(fn (Set $record): string => $record->kind === 'made' ? 'Never run out' : (string) $free($record))->description(fn (Set $record): ?string => match (true) { $record->kind === 'made' => null, ($wanted = Keys::wanted($record)) > 0 => "Customers wait for $wanted", $free($record) < $record->low => 'Running out', default => null }),
                TextColumn::make('given')->label('Given')->state(fn (Set $record): int => $record->keys()->where('state', 'given')->count()),
            ])
            ->recordActions([
                Action::make('add')->label('Put in keys')->authorize('update')->visible(fn (Set $record): bool => $record->kind === 'stock')->schema([Textarea::make('list')->label('One on each line')->required()->rows(10)->extraInputAttributes(['autocomplete' => 'off', 'spellcheck' => 'false'])])
                    ->action(function (Set $record, array $data): void {
                        [$new, $had] = Keys::add($record, $data['list']);
                        Notification::make()->title("New: $new".($had ? ". We had these already: $had" : ''))->success()->send();
                    }),
                EditAction::make(), DeleteAction::make()->visible(fn (Set $record): bool => ! $record->keys()->exists()),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => SetResource\Pages\ManageSets::route('/')];
    }
}
