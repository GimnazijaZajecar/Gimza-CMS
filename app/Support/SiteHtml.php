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

        $html = (string) preg_replace_callback('/<img\b([^>]*?)\s*\/?>/i', function (array $match): string {
            $attributes = $match[1];

            if (! preg_match('/\sloading=/i', $attributes)) {
                $attributes .= ' loading="lazy"';
            }

            if (! preg_match('/\sdecoding=/i', $attributes)) {
                $attributes .= ' decoding="async"';
            }

            // Празан опис санитајзер пише као само „alt“, без вредности.
            if (! preg_match('/\salt(?=[\s=]|$)/i', $attributes)) {
                $attributes .= ' alt=""';
            }

            return '<img'.$attributes.'>';
        }, $safe);

        // Линк око слике без описа (у пренетим вестима) иначе нема назив за читач екрана.
        return (string) preg_replace_callback('~<a\b([^>]*)>((?:(?!</a>).)*)</a>~is', function (array $match): string {
            [$link, $attributes, $inner] = $match;

            if (! str_contains($inner, '<img') || trim(html_entity_decode(strip_tags($inner))) !== ''
                || preg_match('/\salt="[^"]*\S/i', $inner) || preg_match('/\saria-label=/i', $attributes)) {
                return $link;
            }

            return '<a'.$attributes.' aria-label="Погледајте слику у пуној величини">'.$inner.'</a>';
        }, $html);
    }
}
