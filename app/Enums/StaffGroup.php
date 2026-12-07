<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Групе на страници „Колектив“, редом којим се приказују.
 */
enum StaffGroup: string implements HasColor, HasLabel
{
    case Administracija = 'administracija';
    case StrucniSaradnici = 'strucni_saradnici';
    case Nastavnici = 'nastavnici';
    case PomocnoOsoblje = 'pomocno_osoblje';
    case SkolskiOdbor = 'skolski_odbor';

    public function getLabel(): string
    {
        return match ($this) {
            self::Administracija => 'Администрација школе',
            self::StrucniSaradnici => 'Стручни сарадници',
            self::Nastavnici => 'Наставници',
            self::PomocnoOsoblje => 'Помоћно особље',
            self::SkolskiOdbor => 'Школски одбор',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Administracija => 'primary',
            self::StrucniSaradnici => 'info',
            self::Nastavnici => 'success',
            self::PomocnoOsoblje => 'gray',
            self::SkolskiOdbor => 'warning',
        };
    }

    /**
     * Адреса одељка на страници „Колектив“ (нпр. /kolektiv#skolski-odbor).
     */
    public function anchor(): string
    {
        return str_replace('_', '-', $this->value);
    }
}
