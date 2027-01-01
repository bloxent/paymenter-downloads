<?php

namespace Paymenter\Extensions\Others\BloxentDownloads\Admin\Resources\FileResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Collection;
use Paymenter\Extensions\Others\BloxentDownloads\Admin\Resources\FileResource;
use Paymenter\Extensions\Others\BloxentDownloads\Marks;
use Paymenter\Extensions\Others\BloxentDownloads\Models\Mark;

class ManageFiles extends ManageRecords
{
    protected static string $resource = FileResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('whose')->label('Whose copy is this?')->color('gray')->modalHeading('Whose copy is this?')->modalDescription('For a file of yours that turned up somewhere else. It is only looked through, never kept.')->modalSubmitActionLabel('Look')
                ->schema([
                    FileUpload::make('file')->label('The file')->storeFiles(false)->maxSize(524288),
                    TextInput::make('text')->label('Or its mark')->maxLength(5000)->placeholder('bx...')->helperText('It stands in '.Marks::NOTE.'. For a file that is too large to send.'),
                ])
                ->action(function (array $data, Action $action): void {
                    $file = $data['file'] ?? null;
                    try {
                        $found = Marks::find($file?->getRealPath(), $data['text'] ?? null);
                    } finally {
                        $file?->delete();
                    }
                    self::said($found)->send();
                }),
            CreateAction::make()->label('New'),
        ];
    }

    /** @param Collection<int, Mark> $found */
    public static function said(Collection $found): Notification
    {
        $said = $found->take(20)->map(fn (Mark $one): string => e($one->what).': '.($one->user ? e($one->user->name.', '.$one->user->email) : 'an account that was deleted').($one->service_id ? ', service '.$one->service_id : '').', first loaded on '.$one->created_at->isoFormat('LL'));
        $note = Notification::make()->persistent()->title($found->isEmpty() ? 'No mark of this shop in it' : ($found->count() > 1 ? $found->count().' marks found' : 'Found'))->body($found->isEmpty() ? 'It was loaded before marks were on, or somebody took them out.' : $said->join('<br>'));

        return $found->isEmpty() ? $note->warning() : $note->success();
    }
}
