<?php

namespace App\Filament\Support;

use Closure;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

/**
 * Дугме у панелу које отвара запис на јавном сајту, у новој картици.
 */
class SiteLink
{
    /**
     * @param  Closure(): ?string  $url  Адреса на сајту; ако је празна, дугме се не приказује.
     */
    public static function action(Closure $url, string $label = 'Погледај на сајту'): Action
    {
        return Action::make('viewOnSite')
            ->label($label)
            ->icon(Heroicon::OutlinedGlobeAlt)
            ->color('gray')
            ->url($url)
            ->openUrlInNewTab()
            ->visible(fn (): bool => filled($url()));
    }
}
