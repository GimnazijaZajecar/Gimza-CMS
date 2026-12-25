<?php

namespace App\Support\OldSite;

use Generator;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Читање садржаја старог сајта преко WordPress REST API-ја (/wp-json/wp/v2/...).
 */
class WordPress
{
    public const PER_PAGE = 50;

    /** Поља која се траже уз сваку вест, да одговор не буде преко мере велик. */
    public const POST_FIELDS = 'id,date,date_gmt,slug,link,title,content,categories,tags,featured_media,jetpack_featured_media_url';

    public const PAGE_FIELDS = 'id,date,date_gmt,slug,link,title,content,parent,menu_order';

    public readonly string $baseUrl;

    /** HTTP статус последњег преузимања (0 ако веза није успостављена). */
    public int $lastStatus = 0;

    public function __construct(string $baseUrl)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function categories(): array
    {
        return iterator_to_array($this->paged('categories', ['_fields' => 'id,name,slug,parent,count']), false);
    }

    /**
     * Тагови по ИД-у (само они који се користе у пренетим вестима).
     *
     * @param  array<int, int>  $ids
     * @return array<int, array<string, mixed>>
     */
    public function tags(array $ids): array
    {
        $tags = [];

        foreach (array_chunk(array_values(array_unique($ids)), 100) as $chunk) {
            foreach ($this->paged('tags', ['include' => implode(',', $chunk), '_fields' => 'id,name,slug']) as $tag) {
                $tags[] = $tag;
            }
        }

        return $tags;
    }

    /**
     * Вести из изабраних категорија, од најстарије.
     *
     * @param  array<int, int>  $categoryIds
     * @return Generator<int, array<string, mixed>>
     */
    public function posts(array $categoryIds, ?string $after = null): Generator
    {
        return $this->paged('posts', array_filter([
            'categories' => implode(',', $categoryIds),
            'after' => $after,
            'orderby' => 'date',
            'order' => 'asc',
            '_fields' => self::POST_FIELDS,
        ]));
    }

    /**
     * @return Generator<int, array<string, mixed>>
     */
    public function pages(): Generator
    {
        return $this->paged('pages', ['orderby' => 'id', 'order' => 'asc', '_fields' => self::PAGE_FIELDS]);
    }

    /**
     * Адреса насловне слике, ако је нема у самој вести.
     */
    public function mediaUrl(int $id): ?string
    {
        $response = $this->request()->get("media/{$id}", ['_fields' => 'source_url']);

        return $response->successful() ? ($response->json('source_url') ?: null) : null;
    }

    /**
     * Садржај фајла (слике или документа), или null ако не може да се преузме.
     */
    public function download(string $url): ?string
    {
        try {
            $response = Http::withUserAgent($this->userAgent())
                ->timeout(120)
                ->retry(2, 1500, $this->retryWhen(...), throw: false)
                ->get(self::encodeUrl($this->normalizeScheme($url)));
        } catch (ConnectionException) {
            $this->lastStatus = 0;

            return null;
        }

        $this->lastStatus = $response->status();

        return $response->successful() && $response->body() !== '' ? $response->body() : null;
    }

    /**
     * Да ли фајла нема ни на старом сајту (404), за разлику од сервера који тренутно не одговара.
     */
    public function lastWasMissing(): bool
    {
        return in_array($this->lastStatus, [404, 410], true);
    }

    /**
     * Да ли адреса води на стари сајт (са www или без, http или https).
     */
    public function isOwnUrl(?string $url): bool
    {
        return OldUrls::isOld($url, $this->baseUrl);
    }

    /**
     * Пуна адреса за линк из текста („/statut-skole/“, „wp-content/uploads/...“, „//www...“).
     */
    public function absolute(string $url): string
    {
        $url = trim($url);

        // Сајт је 2015. био на novi.gimza.edu.rs: исти фајлови су сада на садашњој адреси.
        $url = (string) preg_replace('~^(?:https?:)?//(?:www\.)?novi\.gimza\.edu\.rs(?=[/?#]|$)~i', $this->baseUrl, $url);

        // Jetpack слике преко свог CDN-а: https://i0.wp.com/www.gimza.edu.rs/wp-content/... → оригинал.
        if (preg_match('~^(?:https?:)?//i[0-3]\.wp\.com/([^?#]+)~i', $url, $match)) {
            return (parse_url($this->baseUrl, PHP_URL_SCHEME) ?: 'https').'://'.$match[1];
        }

        return match (true) {
            $url === '', str_starts_with($url, '#'), (bool) preg_match('~^[a-z][a-z0-9+.\-]*:~i', $url) => $url,
            str_starts_with($url, '//') => (parse_url($this->baseUrl, PHP_URL_SCHEME) ?: 'https').':'.$url,
            str_starts_with($url, '/') => $this->baseUrl.$url,
            str_starts_with($url, '?'), str_starts_with(strtolower($url), 'wp-content/') => $this->baseUrl.'/'.ltrim($url, '/'),
            default => $url,
        };
    }

    /**
     * Ћирилица и размаци у адреси фајла морају да се кодирају (нпр. „Одлука о избору.pdf“).
     */
    public static function encodeUrl(string $url): string
    {
        return (string) preg_replace_callback('/[^\x21-\x7E]/', fn (array $match): string => rawurlencode($match[0]), $url);
    }

    /**
     * Сваки списак у WordPress-у иде по страницама (X-WP-TotalPages).
     *
     * @param  array<string, mixed>  $query
     * @return Generator<int, array<string, mixed>>
     */
    protected function paged(string $endpoint, array $query): Generator
    {
        $page = 1;

        do {
            $response = $this->request()->get($endpoint, [...$query, 'per_page' => self::PER_PAGE, 'page' => $page]);

            // WordPress враћа 400 када се тражи страница после последње.
            if ($response->status() === 400 && $page > 1) {
                return;
            }

            $response->throw();
            $items = $response->json();

            if (! is_array($items) || $items === []) {
                return;
            }

            foreach ($items as $item) {
                yield $item;
            }

            $totalPages = (int) $response->header('X-WP-TotalPages');
            $page++;
        } while ($totalPages > 0 ? $page <= $totalPages : count($items) === self::PER_PAGE);
    }

    protected function request(): PendingRequest
    {
        return Http::baseUrl($this->baseUrl.'/wp-json/wp/v2/')
            ->acceptJson()
            ->withUserAgent($this->userAgent())
            ->timeout(90)
            ->retry(3, 3000, $this->retryWhen(...), throw: false);
    }

    /**
     * Стари сајт је спор: поново се покушава кад веза пукне или сервер врати грешку 5xx,
     * а не кад фајла нема (404).
     */
    protected function retryWhen(Throwable $exception): bool
    {
        return ! $exception instanceof RequestException || $exception->response->serverError();
    }

    protected function userAgent(): string
    {
        return 'Gimza CMS (prenos sadrzaja sa starog sajta)';
    }

    /**
     * Стари садржај има http:// адресе; преузима се истим протоколом као API.
     */
    protected function normalizeScheme(string $url): string
    {
        if (! $this->isOwnUrl($url)) {
            return $url;
        }

        $scheme = parse_url($this->baseUrl, PHP_URL_SCHEME) ?: 'https';

        return (string) preg_replace('~^https?://~i', $scheme.'://', $url);
    }
}
