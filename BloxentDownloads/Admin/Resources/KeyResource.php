<?php

namespace Paymenter\Extensions\Others\BloxentDownloads\Admin\Resources;

use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Paymenter\Extensions\Others\BloxentDownloads\Keys;
use Paymenter\Extensions\Others\BloxentDownloads\License;
use Paymenter\Extensions\Others\BloxentDownloads\Models\Key;

class KeyResource extends Resource
{
    public const array STATES = ['free' => 'Not given yet', 'given' => 'Given', 'blocked' => 'Blocked'];

    protected static ?string $model = Key::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-door-lock-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Downloads';

    protected static ?string $modelLabel = 'key';

    protected static ?string $slug = 'bloxent-downloads-keys';

    protected static ?int $navigationSort = 4;

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->modifyQueryUsing(fn ($query) => $query->with(['set', 'user', 'service'])->withCount('machines'))->emptyStateHeading('No keys yet')
            ->description('Your programs ask at '.route('bxdownloads.check').' and check the signature with this public key: '.License::pair()->public)
            ->searchable()->searchUsing(fn ($query, string $search) => $query->where(fn ($one) => $one->where('hash', Keys::hash($search))->orWhereHas('user', fn ($user) => $user->where('email', 'like', "%$search%"))))->searchPlaceholder('Whole key or e-mail')
            ->columns([
                TextColumn::make('end')->label('Key')->state(fn (Key $record): string => '…'.mb_substr($record->code, -4))->description(fn (Key $record): string => $record->set->name),
                TextColumn::make('user.email')->label('Customer')->placeholder('Nobody')->description(fn (Key $record): ?string => $record->service?->label),
                TextColumn::make('state')->label('State')->formatStateUsing(fn (string $state): string => self::STATES[$state] ?? $state)->description(fn (Key $record): ?string => $record->seen_at ? 'Opened '.$record->seen_at->diffForHumans() : ($record->state === 'given' ? 'Not opened yet' : null)),
                TextColumn::make('machines_count')->label('Machines'),
                TextColumn::make('given_at')->label('Given')->since()->placeholder('Not yet')->sortable(),
            ])
            ->filters([SelectFilter::make('set_id')->label('Kind')->relationship('set', 'name'), SelectFilter::make('state')->label('State')->options(self::STATES)])
            ->recordActions([
                Action::make('read')->label('Read')->authorize('update')->modalHeading('The whole key')->modalDescription(fn (Key $record): string => $record->code)->modalSubmitAction(false),
                Action::make('block')->label('Block')->color('danger')->authorize('update')->visible(fn (Key $record): bool => $record->state !== 'blocked')->requiresConfirmation()->modalDescription('The customer no longer sees it, and programs get a no. A key of somebody else still works there: block it with them too.')->action(fn (Key $record) => $record->update(['state' => 'blocked'])),
                Action::make('open')->label('Allow again')->authorize('update')->visible(fn (Key $record): bool => $record->state === 'blocked' && $record->user_id !== null)->action(fn (Key $record) => $record->update(['state' => 'given'])),
                Action::make('machines')->label('Forget machines')->authorize('update')->visible(fn (Key $record): bool => $record->machines_count > 0)->requiresConfirmation()->action(fn (Key $record) => $record->machines()->delete()),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => KeyResource\Pages\ManageKeys::route('/')];
    }
}
