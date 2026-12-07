<?php

namespace App\Filament\Resources\Galleries\Pages;

use App\Filament\Resources\Galleries\GalleryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListGalleries extends ListRecords
{
    protected static string $resource = GalleryResource::class;

    protected ?string $subheading = 'Свака галерија има своје фотографије или линк ка спољном албуму. Најновије галерије се виде на почетној страни сајта.';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Нова галерија'),
        ];
    }
}
