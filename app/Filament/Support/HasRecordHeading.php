<?php

namespace App\Filament\Support;

use Illuminate\Contracts\Support\Htmlable;

/**
 * Страница за уређивање: наслов је само назив записа, а „Уређивање“ стоји
 * изнад њега у путањи (нпр. Чланци › Уређивање). Без овога би наслов био
 * „Уреди Успех ученице...“, па реч „Уреди“ изгледа као део наслова.
 */
trait HasRecordHeading
{
    public function getHeading(): string|Htmlable
    {
        return $this->getRecordTitle();
    }

    public function getBreadcrumb(): string
    {
        return 'Уређивање';
    }
}
