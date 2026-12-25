<?php

namespace App\Support\OldSite;

use App\Models\Article;
use App\Models\Category;
use App\Models\File;
use App\Models\Import;
use App\Models\Page;
use App\Support\Slug;
use Illuminate\Support\Str;

/**
 * Адресе са старог сајта и где су сада: линк у тексту, ставка менија или стара
 * адреса коју посетилац отвори (нпр. /информатор-о-раду/ → /informator-o-radu).
 */
class OldUrls
{
    /** Странице старог сајта које нови сајт прави сам (не преносе се): где су сада. */
    public const SITE_PATHS = [
        'naslovna' => '/',
        'kolektiv' => '/kolektiv',
        'galerija' => '/galerija',
        'galerija3' => '/galerija',
        'raspored-pismenih-i-kontrolnih-vezbi' => '/raspored-provera',
        'raspored' => '/raspored-casova',
    ];

    /**
     * Део адресе (као parse_url), и кад у адреси има ћирилице.
     *
     * На macOS-у parse_url() бајтове 0x80–0x9F сматра контролним знацима и мења их у „_“,
     * а то је други бајт многих ћириличних слова („у“, „р“, „џ“…). Зато се пре тога сви
     * бајтови ван ASCII-ја кодирају (%D1%83). Путања остаје кодирана као у адреси.
     */
    public static function part(?string $url, int $component): string
    {
        $safe = (string) preg_replace_callback('/[^\x21-\x7E]/', fn (array $match): string => rawurlencode($match[0]), (string) $url);
        $part = parse_url($safe, $component);

        return is_string($part) ? $part : '';
    }

    /**
     * Да ли адреса води на стари сајт (са www или без, http или https).
     */
    public static function isOld(?string $url, ?string $oldSite = null): bool
    {
        $host = static::host(static::part($url, PHP_URL_HOST));
        $oldHost = static::host(static::part($oldSite ?? (string) config('gimza.old_site'), PHP_URL_HOST));

        return $host !== '' && $host === $oldHost;
    }

    /**
     * Нова адреса за адресу са старог сајта, или null ако тај садржај није пренет.
     */
    public static function resolve(?string $url): ?string
    {
        if (blank($url)) {
            return null;
        }

        parse_str(static::part($url, PHP_URL_QUERY), $query);

        // Кратки линкови WordPress-а: ?p=123 (вест) и ?page_id=45 (страница).
        foreach (['p' => Import::POST, 'page_id' => Import::PAGE] as $parameter => $source) {
            if (isset($query[$parameter]) && ctype_digit((string) $query[$parameter])) {
                $import = Import::query()->where('source', $source)->where('source_key', (string) $query[$parameter])->first();

                return $import ? static::urlOf($import) : null;
            }
        }

        $path = Import::pathOf($url);

        if ($path === null) {
            return '/';
        }

        $import = Import::query()
            ->where('source_path', $path)
            ->whereIn('source', [Import::PAGE, Import::POST, Import::CATEGORY, Import::FILE])
            ->orderByRaw("case source when 'page' then 1 when 'post' then 2 when 'category' then 3 else 4 end")
            ->first();

        // Старије адресе вести: /novosti/2012/03/naslov/ (блог је био у /novosti/) → вест „naslov“.
        $last = (string) Str::afterLast($path, '/');

        if ($import === null && $last !== $path && $last !== '' && ! str_contains($last, '.')) {
            $import = Import::query()
                ->where('source_path', $last)
                ->whereIn('source', [Import::POST, Import::PAGE])
                ->orderByRaw("case source when 'post' then 1 else 2 end")
                ->first();
        }

        return $import ? static::urlOf($import) : (static::SITE_PATHS[Slug::make($last)] ?? null);
    }

    /**
     * За приказ: нова адреса ако је садржај пренет, иначе она која је дата.
     */
    public static function local(string $url): string
    {
        return static::isOld($url) ? (static::resolve($url) ?? $url) : $url;
    }

    public static function urlOf(Import $import): ?string
    {
        $model = $import->importable;

        if ($import->source === Import::FILE && ! $model instanceof Page) {
            $path = $model instanceof File ? $model->path : $import->path;

            return $path ? '/storage/'.$path : null;
        }

        return match (true) {
            $model instanceof Page => $model->path,
            $model instanceof Article => ($url = $model->url) ? (static::part($url, PHP_URL_PATH) ?: '/') : null,
            $model instanceof Category => '/vesti?kategorija='.$model->slug,
            default => null,
        };
    }

    protected static function host(string $host): string
    {
        return (string) preg_replace('/^www\./', '', strtolower($host));
    }
}
