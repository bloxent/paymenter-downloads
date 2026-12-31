<?php

namespace Paymenter\Extensions\Others\BloxentDownloads\Admin\Resources\VersionResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Paymenter\Extensions\Others\BloxentDownloads\Admin\Resources\VersionResource;
use Paymenter\Extensions\Others\BloxentDownloads\Models\Version;

class ManageVersions extends ManageRecords
{
    protected static string $resource = VersionResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('New')->mutateDataUsing(function (array $data): array {
            $path = $data['upload'] ?? null ?: $data['lies'];

            return ['path' => $path, 'called' => empty($data['upload']) ? mb_substr(basename($path), 0, 200) : Version::name($path)] + array_diff_key($data, ['upload' => 1, 'lies' => 1]);
        })];
    }
}
