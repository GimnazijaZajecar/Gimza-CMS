<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Помоћ за српски језик на сајту: ређање по азбуци, облици множине и
 * претрага која не зависи од писма (ћирилица или латиница).
 */
class Srpski
{
    public const AZBUKA = 'АБВГДЂЕЖЗИЈКЛЉМНЊОПРСТЋУФХЦЧЏШ';

    /**
     * Ћирилица у латиницу (мала слова).
     */
    public const LATINICA = [
        'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'ђ' => 'đ', 'е' => 'e',
        'ж' => 'ž', 'з' => 'z', 'и' => 'i', 'ј' => 'j', 'к' => 'k', 'л' => 'l', 'љ' => 'lj',
        'м' => 'm', 'н' => 'n', 'њ' => 'nj', 'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's',
        'т' => 't', 'ћ' => 'ć', 'у' => 'u', 'ф' => 'f', 'х' => 'h', 'ц' => 'c', 'ч' => 'č',
        'џ' => 'dž', 'ш' => 'š',
    ];

    /**
     * Текст за претрагу: латиница, мала слова, без квачица и знакова интерпункције.
     * „Такмичење“, „takmičenje“ и „takmicenje“ дају исто: „takmicenje“.
     * Ђ се пише и као „dj“ и као „d“, па се обе варијанте своде на „d“.
     */
    public static function searchKey(?string $text): string
    {
        $text = preg_replace('/<[^>]*>/', ' ', (string) $text);
        $text = mb_strtolower(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $text = strtr($text, self::LATINICA);
        $text = strtr($text, ['č' => 'c', 'ć' => 'c', 'š' => 's', 'ž' => 'z', 'đ' => 'd']);
        $text = str_replace('dj', 'd', Str::ascii($text));

        return trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower($text)));
    }

    /**
     * Речи из упита за претрагу, у истом облику као searchKey().
     *
     * @return array<int, string>
     */
    public static function searchWords(?string $query): array
    {
        return array_values(array_filter(explode(' ', static::searchKey($query))));
    }

    /**
     * Датум са пуним месецом: „19. новембар 2026.“
     */
    public static function date(?CarbonInterface $date): string
    {
        return $date ? Carbon::parse($date)->locale('sr_Cyrl')->isoFormat('D. MMMM YYYY.') : '';
    }

    /**
     * Кратак датум: „19. нов 2026.“ (без тачке иза скраћеног месеца).
     */
    public static function shortDate(?CarbonInterface $date): string
    {
        return $date ? $date->format('j').'. '.static::shortMonth($date).' '.$date->format('Y').'.' : '';
    }

    /**
     * Скраћени месец без тачке: „нов“, „дец“.
     */
    public static function shortMonth(CarbonInterface $date): string
    {
        return rtrim(Carbon::parse($date)->locale('sr_Cyrl')->isoFormat('MMM'), '.');
    }

    /**
     * Прво слово велико: „прво полугодиште“ → „Прво полугодиште“.
     */
    public static function ucfirst(string $text): string
    {
        return Str::ucfirst($text);
    }

    /**
     * Дан у недељи великим почетним словом: „Петак“.
     */
    public static function weekday(CarbonInterface $date): string
    {
        return Str::ucfirst(Carbon::parse($date)->locale('sr_Cyrl')->isoFormat('dddd'));
    }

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
