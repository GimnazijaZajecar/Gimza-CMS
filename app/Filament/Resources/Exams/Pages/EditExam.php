<?php

namespace App\Filament\Resources\Exams\Pages;

use App\Filament\Resources\Exams\ExamResource;
use App\Filament\Support\HasRecordHeading;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditExam extends EditRecord
{
    use HasRecordHeading;

    protected static string $resource = ExamResource::class;

    public function getTitle(): string
    {
        $exam = $this->getRecord();

        return "{$exam->type->getLabel()} – {$exam->schoolClass?->name}, {$exam->date->format('d.m.Y.')}";
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
