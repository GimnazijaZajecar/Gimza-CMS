<?php

namespace App\Filament\Resources\StaffMembers\Pages;

use App\Filament\Resources\StaffMembers\StaffMemberResource;
use App\Filament\Support\SiteLink;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListStaffMembers extends ListRecords
{
    protected static string $resource = StaffMemberResource::class;

    protected ?string $subheading = 'Људи на страници „Колектив“ на сајту, по групама. Налози за пријаву у панел су одвојено, у „Корисници“.';

    protected function getHeaderActions(): array
    {
        return [
            SiteLink::action(fn (): string => route('kolektiv'), 'Погледај на сајту'),
            CreateAction::make()->label('Нови члан колектива'),
        ];
    }
}
