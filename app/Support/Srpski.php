<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Помоћ за српски језик на сајту: ређање по азбуци и облици множине.
 */
class Srpski
{
    public const AZBUKA = 'АБВГДЂЕЖЗИЈКЛЉМНЊОПРСТЋУФХЦЧЏШ';

    /**
     * Облик речи уз број: 1 фотографија, 2 фотографије, 5 фотографија, 21 фотографија.
     *
     * Laravel-ов trans_choice() за sr_Cyrl користи енглеско правило („један / више“),
     * па се облик бира овде.
     */
    public static function plural(int $count, string $one, string $few, string $many, bool $withCount = true): string
    {
        $lastDigit = $count % 10;
        $lastTwoDigits = $count % 100;

        $word = match (true) {
            $lastDigit === 1 && $lastTwoDigits !== 11 => $one,
            $lastDigit >= 2 && $lastDigit <= 4 && ($lastTwoDigits < 12 || $lastTwoDigits > 14) => $few,
            default => $many,
        };

        return $withCount ? "{$count} {$word}" : $word;
    }

    /**
     * Ређање по српској азбуци (А, Б, В, Г, Д, Ђ, Е...).
     *
     * База ређа ћирилицу по Unicode табели, где су Ђ, Ј, Љ, Њ, Ћ и Џ пре слова А,
     * па би „Ђорђевић“ био први на списку. Зато се спискови ређају овде.
     *
     * @template T
     *
     * @param  Collection<int, T>  $items
     * @param  callable(T): string  $text
     * @return Collection<int, T>
     */
    public static function sort(Collection $items, callable $text): Collection
    {
        // SORT_STRING: кључ се састоји од цифара, а PHP би га иначе поредио као број.
        return $items->sortBy(fn ($item): string => static::sortKey($text($item)), SORT_STRING)->values();
    }

    /**
     * Кључ за поређење: свако слово постаје двоцифрени број по месту у азбуци.
     * Размак и цртица иду пре свих слова, остали знакови после њих.
     */
    public static function sortKey(?string $text): string
    {
        static $positions = null;

        $positions ??= array_flip(mb_str_split(self::AZBUKA));

        return collect(mb_str_split(mb_strtoupper(trim((string) $text))))
            ->map(fn (string $char): string => match (true) {
                isset($positions[$char]) => sprintf('%02d', $positions[$char] + 10),
                $char === ' ' || $char === '-' => '00',
                default => '9'.$char,
            })
            ->join('');
    }
}
