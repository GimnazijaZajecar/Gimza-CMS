<?php

namespace App\Filament\Resources\StaffMembers\Pages;

use App\Filament\Resources\StaffMembers\StaffMemberResource;
use App\Filament\Support\HasRecordHeading;
use App\Filament\Support\SiteLink;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditStaffMember extends EditRecord
{
    use HasRecordHeading;

    protected static string $resource = StaffMemberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            SiteLink::action(fn (): string => route('kolektiv').'#'.$this->getRecord()->group->anchor()),
            DeleteAction::make(),
        ];
    }
}
