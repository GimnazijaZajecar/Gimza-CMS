<?php

namespace App\Filament\Resources\Tags\Pages;

use App\Filament\Resources\Tags\TagResource;
use Filament\Resources\Pages\ListRecords;

class ListTags extends ListRecords
{
    protected static string $resource = TagResource::class;

    protected ?string $subheading = 'Нови тагови се додају у формулару чланка, из падајуће листе „Тагови“.';
}
