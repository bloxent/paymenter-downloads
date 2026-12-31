<?php

namespace Paymenter\Extensions\Others\BloxentDownloads\Admin\Resources\SetResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Paymenter\Extensions\Others\BloxentDownloads\Admin\Resources\SetResource;

class ManageSets extends ManageRecords
{
    protected static string $resource = SetResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('New')];
    }
}
