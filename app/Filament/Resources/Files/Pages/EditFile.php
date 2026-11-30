<?php

namespace App\Filament\Resources\Files\Pages;

use App\Filament\Resources\Files\FileResource;
use App\Filament\Support\SiteLink;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditFile extends EditRecord
{
    protected static string $resource = FileResource::class;

    protected function getHeaderActions(): array
    {
        return [
            SiteLink::action(fn (): string => route('dokumenta.show', $this->getRecord()->slug), 'Отвори на сајту'),
            DeleteAction::make(),
        ];
    }
}
