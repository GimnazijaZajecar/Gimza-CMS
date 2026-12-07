<?php

namespace App\Filament\Resources\Files\Pages;

use App\Filament\Resources\Files\FileResource;
use App\Filament\Support\HasRecordHeading;
use App\Filament\Support\SiteLink;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditFile extends EditRecord
{
    use HasRecordHeading;

    protected static string $resource = FileResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Документ нема своју страницу: дугме води на чланак уз који је приложен.
            SiteLink::action(fn (): ?string => $this->getRecord()->article?->url, 'Погледај чланак на сајту'),
            DeleteAction::make(),
        ];
    }
}
