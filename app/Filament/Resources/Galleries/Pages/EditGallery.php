<?php

namespace App\Filament\Resources\Galleries\Pages;

use App\Filament\Resources\Galleries\GalleryResource;
use App\Filament\Support\HasRecordHeading;
use App\Filament\Support\SiteLink;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditGallery extends EditRecord
{
    use HasRecordHeading;

    protected static string $resource = GalleryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            SiteLink::action(fn (): string => $this->getRecord()->url),
            DeleteAction::make(),
        ];
    }
}
