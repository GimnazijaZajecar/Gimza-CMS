<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use App\Filament\Support\HasRecordHeading;
use App\Filament\Support\SiteLink;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPage extends EditRecord
{
    use HasRecordHeading;

    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            SiteLink::action(fn (): string => url($this->getRecord()->path)),
            DeleteAction::make(),
        ];
    }
}
