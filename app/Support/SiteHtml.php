<?php

namespace App\Support;

/**
 * Текст чланка за сајт: прочишћен (без скрипти и стилова), а слике у тексту се учитавају
 * тек кад читалац дође до њих и увек имају опис (alt), макар празан.
 */
class SiteHtml
{
    public static function content(?string $html): string
    {
        $safe = (string) str((string) $html)->sanitizeHtml();

        return (string) preg_replace_callback('/<img\b([^>]*?)\s*\/?>/i', function (array $match): string {
            $attributes = $match[1];

            if (! preg_match('/\sloading=/i', $attributes)) {
                $attributes .= ' loading="lazy"';
            }

            if (! preg_match('/\sdecoding=/i', $attributes)) {
                $attributes .= ' decoding="async"';
            }

            if (! preg_match('/\salt=/i', $attributes)) {
                $attributes .= ' alt=""';
            }

            return '<img'.$attributes.'>';
        }, $safe);
    }
}
