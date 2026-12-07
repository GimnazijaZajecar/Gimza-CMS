<?php

namespace App\Filament\Resources\Articles\Pages;

use App\Filament\Resources\Articles\ArticleResource;
use App\Filament\Support\HasRecordHeading;
use App\Filament\Support\SiteLink;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditArticle extends EditRecord
{
    use HasRecordHeading;

    protected static string $resource = ArticleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            SiteLink::action(fn (): ?string => $this->getRecord()->url),
            DeleteAction::make(),
        ];
    }
}
