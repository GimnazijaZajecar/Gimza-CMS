<?php

namespace App\Filament\Resources\Subjects\Pages;

use App\Filament\Resources\Subjects\SubjectResource;
use App\Filament\Support\HasRecordHeading;
use App\Models\Subject;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSubject extends EditRecord
{
    use HasRecordHeading;

    protected static string $resource = SubjectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Предмет који већ има заказане провере не може да се обрише.
            DeleteAction::make()
                ->hidden(fn (Subject $record): bool => $record->exams()->exists()),
        ];
    }
}
