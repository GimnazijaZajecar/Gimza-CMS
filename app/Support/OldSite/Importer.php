<?php

namespace App\Support\OldSite;

use App\Enums\ArticleStatus;
use App\Enums\ArticleType;
use App\Models\Article;
use App\Models\Category;
use App\Models\File;
use App\Models\Import;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\PageArticle;
use App\Models\Tag;
use App\Support\PageDocuments;
use App\Support\Slug;
use App\Support\Srpski;
use App\Support\WebpImage;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Пренос садржаја са старог сајта (WordPress) у CMS: категорије, вести са таговима,
 * сликама и документима, странице, линкови између њих и ставке менија.
 *
 * Шта је пренето памти се у табели imports: поновно покретање прескаче пренето
 * (или га освежава са --osvezi), а стари линкови воде на нове странице.
 *
 * На стари сајт је нападач убацио стотине хиљада реклама за казина, у категорију
 * „Некатегоризовано“. Те објаве се препознају и прескачу, а списак прескочених
 * иде у storage/logs/uvoz-preskoceno.csv да уредници могу да провере.
 */
class Importer
{
    /** Категорија „Некатегоризовано“: ту су неке старе вести, али и рекламе које је убацио нападач. */
    public const UNCATEGORIZED = 1;

    /** Толико реклама заредом у „Некатегоризовано“ значи да правих вести тамо више нема. */
    public const SPAM_STREAK = 100;

    /**
     * Од тада нападач убацује рекламе, и у праве категорије, на десетинама језика (најстарија
     * је из августа 2023). Од тог датума се преносе само вести на српском; старије су праве,
     * а неке су на енглеском (нпр. пројекат School of Tomorrow).
     */
    public const SPAM_SINCE = '2023-07-01';

    /** Пробни текстови: „Lorem ipsum“, „Test Post for WordPress“, „Hello world!“. */
    public const JUNK = '/^\s*(lorem\s+ipsum|test\s+post|hello\s+world)/iu';

    /** Честе српске речи (латиница): „i“, „u“ и „a“ само малим словом, да се не би бројало енглеско „I“. */
    public const SERBIAN_WORDS = '/(?<!\p{L})(?:i|u|a|(?i:je|na|za|se|su|od|sa|da|koji|koja|koje|kojoj|kao|iz|ili|ali|ne|što|sto|bilo|biti|škole|skole|škola|skola|učenici|ucenici|učenika|ucenika|gimnazij\p{L}*|takmičenj\p{L}*|takmicenj\p{L}*|razred\p{L}*|profesor\p{L}*|godine|više|vise|nije|smo|ste|će|ce|bio|bila|ovo|ova|ovaj|naše|naši|sve|svi|kroz|prema|kod|posle|tokom|dana|nastav\p{L}*|zaječar\p{L}*|zajecar\p{L}*))(?!\p{L})/u';

    /** Највећа ширина слике (px); веће се смањују. */
    public const IMAGE_WIDTH = 1600;

    /** Вести из ових категорија су у CMS-у врсте „Успех“. */
    public const SUCCESS_CATEGORIES = ['Такмичења', 'Шампиони Гимназије'];

    /** Вести без категорије иду у Новости › Остало. */
    public const FALLBACK_CATEGORY = ['Новости', 'Остало'];

    /**
     * Странице које се не преносе: сајт их прави сам (колектив, галерија, распоред провера),
     * празне су или застареле (упис из 2011, пробни распоред из 2015).
     */
    public const SKIP_PAGES = [
        'naslovna', 'kolektiv', 'galerija', 'galerija3', 'stranica-je-u-izradi',
        'raspored-pismenih-i-kontrolnih-vezbi', 'raspored', 'caskanje', 'upis',
    ];

    /** Стара страница → постојећа страница у CMS-у са другом адресом. */
    public const PAGE_ALIASES = [
        'dacki-parlament' => 'ucenicki-parlament',
        'upis-2' => 'upis',
    ];

    /** Стара страница чији текст иде у постојећи чланак (пројекат), уместо на нову страницу. */
    public const PAGE_TO_ARTICLE = [
        'selma-hacking-hate' => 'selma-hacking-hate',
    ];

    /**
     * Надстраница за странице којих у CMS-у још нема. Странице одељења (i-1 … iv-4)
     * иду испод „Распореда часова“. Остале странице иду међу главне.
     */
    public const PAGE_PARENTS = [
        'generacije-gimnazijalaca' => 'o-skoli',
        'prezentacija-skole' => 'o-skoli',
        'fond-majora-stanimira-colovica' => 'o-skoli',
        'u-susret-velikom-jubileju' => 'o-skoli',
        'predsednici-ucenickog-parlamenta' => 'ucenicki-parlament',
        'generacija-1964-65' => 'generacije-gimnazijalaca',
        'generacija-1965-66' => 'generacije-gimnazijalaca',
        'generacija-1968-69' => 'generacije-gimnazijalaca',
        'fotografije' => 'generacije-gimnazijalaca',
        'o-nama' => 'generacije-gimnazijalaca',
        'odeljenja' => 'generacije-gimnazijalaca',
        'biografije' => 'generacije-gimnazijalaca',
        'raspored-casova-izbornih-programa' => 'za-ucenike',
        'raspored-casova-dopunske-dodatne-nastave-sekcija-odeljenjskih-zajednica' => 'za-ucenike',
        'saveti-za-ucenje' => 'za-ucenike',
        'vanredni-ucenici' => 'za-ucenike',
        'covid-19' => 'za-ucenike',
        'skolski-program' => 'dokumenta',
        'statut-skole' => 'dokumenta',
        'pravilnici-i-poslovnici-skole' => 'dokumenta',
        'razvojni-plan-skole' => 'dokumenta',
        'godisnji-plan-rada-skole' => 'dokumenta',
        'informator-o-radu' => 'dokumenta',
        'finansije' => 'dokumenta',
    ];

    /** Наслови на ћирилици за странице чији је наслов на старом сајту латиницом. */
    public const PAGE_TITLES = [
        'generacije-gimnazijalaca' => 'Генерације гимназијалаца',
        'u-susret-velikom-jubileju' => 'У сусрет великом јубилеју',
        'prezentacija-skole' => 'Презентација школе',
    ];

    /** Надстранице које прави увоз ако их нема. */
    public const CONTAINERS = ['dokumenta' => 'Документа'];

    /** Вести из ових категорија се приказују и на страници (нпр. „Директори“ на Историји Гимназије). */
    public const CATEGORY_PAGES = [
        'Документа' => 'dokumenta',
        'Историја Гимназије' => 'istorija-gimnazije',
        'Директори' => 'istorija-gimnazije',
        'О школи' => 'o-skoli',
        'Гимназија Зајечар' => 'o-skoli',
        'Генерације Гимназијалаца' => 'generacije-gimnazijalaca',
        'Распоред часова' => 'raspored-casova',
    ];

    /** Нацрт из почетних података са списком докумената за пренос: после увоза није потребан. */
    public const TRANSFER_NOTE = 'dokumenta-sa-starog-sajta-za-prenos';

    /** @var array<string, int> */
    protected array $stats = [
        'categories' => 0, 'tags' => 0, 'posts' => 0, 'posts_updated' => 0, 'posts_existing' => 0,
        'spam' => 0, 'pages' => 0, 'pages_updated' => 0, 'pages_existing' => 0, 'pages_skipped' => 0,
        'images' => 0, 'documents' => 0, 'missing' => 0, 'replaced_texts' => 0, 'page_articles' => 0, 'links' => 0,
        'menu' => 0, 'errors' => 0,
    ];

    /** @var array<int, Category> ИД категорије на старом сајту → категорија у CMS-у */
    protected array $categories = [];

    /** @var array<int, int> ИД категорије → ниво (0 главна, 1 поткатегорија, 2 и више дубље) */
    protected array $depths = [];

    /** @var array<int, string> ИД категорије → назив */
    protected array $categoryNames = [];

    /** @var array<int, string> ИД категорије трећег нивоа → назив тага (CMS има два нивоа) */
    protected array $categoryTags = [];

    /** @var array<int, string> ИД тага на старом сајту → назив */
    protected array $wpTags = [];

    /** @var array<string, Tag>|null */
    protected ?array $tagModels = null;

    /** @var array<string, array<int, Article>>|null чланци из почетних података по наслову */
    protected ?array $adoptable = null;

    protected ?Category $fallbackCategory = null;

    /** @var array<string, array{key: string, path: string, title: string, listed: bool}> документа текућег чланка */
    protected array $documents = [];

    protected ?int $currentArticleId = null;

    /** Последња слика или фајл не постоји ни на старом сајту (404). */
    protected bool $lastMissing = false;

    /** @var array<int, array<int, string>> прескочене објаве (за CSV) */
    protected array $skipped = [];

    protected HtmlCleaner $cleaner;

    protected Closure $log;

    /**
     * @param  bool  $files  преузимају се слике и документа (без тога остају линкови на стари сајт)
     * @param  int|null  $limit  највише толико нових вести (за пробу)
     * @param  string|null  $after  само вести објављене после овог датума (ГГГГ-ММ-ДД)
     * @param  bool  $refresh  поново пренеси и оно што је већ пренето
     * @param  (Closure(string, string): void)|null  $log  порука и ниво (info, line, warn)
     */
    public function __construct(
        protected WordPress $site,
        protected bool $files = true,
        protected ?int $limit = null,
        protected ?string $after = null,
        protected bool $refresh = false,
        ?Closure $log = null,
    ) {
        $this->log = $log ?? function (string $message, string $level = 'info'): void {};
        $this->cleaner = new HtmlCleaner($site, $this->storeContentImage(...), $this->storeDocument(...));
    }

    /**
     * @return array<string, int|string>
     */
    public function run(): array
    {
        $this->importCategories();
        $this->importPosts();
        $this->importPages();
        $this->showCategoryArticlesOnPages();
        $this->rewriteLinks();
        $this->updateMenus();
        $this->importConfigFiles();
        $this->removeTransferNote();

        return [...$this->stats, 'skipped_file' => $this->writeSkipped()];
    }

    /*
    |--------------------------------------------------------------------------
    | Категорије
    |--------------------------------------------------------------------------
    */

    protected function importCategories(): void
    {
        $this->say('Категорије…');

        $wpCategories = collect($this->site->categories())->keyBy(fn (array $category): int => (int) $category['id']);

        $depth = function (array $category) use ($wpCategories): int {
            $level = 0;
            $parent = (int) ($category['parent'] ?? 0);

            while ($parent && $wpCategories->has($parent) && $level < 10) {
                $level++;
                $parent = (int) ($wpCategories[$parent]['parent'] ?? 0);
            }

            return $level;
        };

        foreach ($wpCategories->sortBy(fn (array $category): int => $depth($category)) as $id => $category) {
            $name = $this->text((string) ($category['name'] ?? ''));
            $this->categoryNames[$id] = $name;

            // Категорије са рекламама за казина (ако их је нападач направио) се не преносе.
            if ($id === self::UNCATEGORIZED || $name === '' || preg_match(HtmlCleaner::GAMBLING, $name)) {
                continue;
            }

            $level = $depth($category);
            $parentId = (int) ($category['parent'] ?? 0);
            $this->depths[$id] = $level;

            if ($level >= 2 && isset($this->categories[$parentId])) {
                // Трећи ниво (Филозофија IV разред › Античка): категорија изнад, а назив иде у таг.
                $this->categories[$id] = $this->categories[$parentId];
                $this->categoryTags[$id] = ($this->categoryTags[$parentId] ?? $this->categoryNames[$parentId]).': '.$name;
            } else {
                $parent = $level === 1 ? ($this->categories[$parentId] ?? null) : null;
                $this->categories[$id] = $this->findOrCreateCategory($name, $parent);
            }

            $this->remember(Import::CATEGORY, (string) $id, $this->categories[$id], $category['link'] ?? null);
        }
    }

    protected function findOrCreateCategory(string $name, ?Category $parent): Category
    {
        $key = $this->key($name);
        $matches = Category::query()->get()->filter(fn (Category $category): bool => $this->key($category->name) === $key);

        $match = $matches->firstWhere('parent_id', $parent?->id) ?? $matches->first();

        if ($match) {
            return $match;
        }

        // CMS има два нивоа категорија.
        if ($parent?->parent_id) {
            return $parent;
        }

        $this->stats['categories']++;

        return Category::query()->create([
            'name' => Str::limit($name, 250, ''),
            'slug' => Slug::make(($parent ? $parent->name.' ' : '').$name),
            'parent_id' => $parent?->id,
        ]);
    }

    /**
     * Најужа категорија вести и тагови за категорије трећег нивоа.
     *
     * @param  array<int, mixed>  $ids
     * @return array{0: ?Category, 1: array<int, string>}
     */
    protected function categoryFor(array $ids): array
    {
        $best = null;
        $bestLevel = -1;
        $tags = [];

        foreach ($ids as $id) {
            $id = (int) $id;

            if (isset($this->categoryTags[$id])) {
                $tags[] = $this->categoryTags[$id];
            }

            if (isset($this->categories[$id]) && ($this->depths[$id] ?? 0) > $bestLevel) {
                $best = $this->categories[$id];
                $bestLevel = $this->depths[$id] ?? 0;
            }
        }

        return [$best ?? $this->fallbackCategory(), $tags];
    }

    protected function fallbackCategory(): ?Category
    {
        if ($this->fallbackCategory) {
            return $this->fallbackCategory;
        }

        [$parentName, $childName] = self::FALLBACK_CATEGORY;
        $all = Category::query()->get();
        $parent = $all->first(fn (Category $category): bool => $category->parent_id === null && $this->key($category->name) === $this->key($parentName));
        $child = $parent ? $all->first(fn (Category $category): bool => $category->parent_id === $parent->id && $this->key($category->name) === $this->key($childName)) : null;

        return $this->fallbackCategory = $child ?? $parent;
    }

    /**
     * @param  array<int, mixed>  $ids
     */
    protected function isSuccess(array $ids): bool
    {
        $success = array_map($this->key(...), self::SUCCESS_CATEGORIES);

        foreach ($ids as $id) {
            if (in_array($this->key($this->categoryNames[(int) $id] ?? ''), $success, true)) {
                return true;
            }
        }

        return false;
    }

    /*
    |--------------------------------------------------------------------------
    | Вести
    |--------------------------------------------------------------------------
    */

    protected function importPosts(): void
    {
        $this->say('Вести (од најстарије)…');

        // Без списка категорија WordPress би вратио све објаве, и рекламе.
        foreach ($this->categories === [] ? [] : $this->site->posts(array_keys($this->categories), $this->after) as $post) {
            if ($this->limitReached()) {
                return;
            }

            $this->importPost($post);
        }

        if ($this->limitReached()) {
            return;
        }

        $this->say('Вести без категорије (ту су и рекламе које се прескачу)…');
        $streak = 0;

        try {
            foreach ($this->site->posts([self::UNCATEGORIZED], $this->after) as $post) {
                if ($this->limitReached()) {
                    return;
                }

                // Вест која је и у некој правој категорији пренета је у првом пролазу.
                if (array_diff(array_map('intval', (array) ($post['categories'] ?? [])), [self::UNCATEGORIZED]) !== []) {
                    continue;
                }

                $streak = $this->importPost($post) === 'spam' ? $streak + 1 : 0;

                if ($streak >= self::SPAM_STREAK) {
                    $this->say(self::SPAM_STREAK.' реклама заредом: даље на старом сајту нема правих вести без категорије.', 'line');

                    return;
                }
            }
        } catch (Throwable $exception) {
            $this->stats['errors']++;
            $this->say('Вести без категорије нису прочитане до краја (стари сајт не одговара): '.$this->short($exception), 'warn');
        }
    }

    protected function limitReached(): bool
    {
        return $this->limit !== null && $this->stats['posts'] >= $this->limit;
    }

    /**
     * @param  array<string, mixed>  $post
     * @return string imported, existing, spam или error
     */
    protected function importPost(array $post): string
    {
        $id = (string) $post['id'];
        $html = (string) ($post['content']['rendered'] ?? '');
        // Вест без наслова (има их неколико): наслов је почетак текста.
        $title = $this->text((string) ($post['title']['rendered'] ?? '')) ?: Str::limit($this->text($html), 90, '…', preserveWords: true);
        $import = $this->findImport(Import::POST, $id);
        $existing = $import?->importable;

        // Већ пренето (или пренето па обрисано у панелу): не преноси се поново, осим са --osvezi.
        if ($import && ! $this->refresh) {
            $this->stats['posts_existing']++;

            return 'existing';
        }

        if ($reason = $this->spamReason($title, $html, $this->date($post))) {
            $this->skip($post, $title, $reason);

            return 'spam';
        }

        try {
            $date = $this->date($post);
            $categoryIds = (array) ($post['categories'] ?? []);
            [$category, $tagNames] = $this->categoryFor($categoryIds);
            $tagNames = [...$tagNames, ...$this->tagNames((array) ($post['tags'] ?? []))];

            $article = $existing instanceof Article ? $existing : ($this->adopt($title, $date) ?? new Article);
            $this->documents = [];
            $this->currentArticleId = $article->exists ? $article->id : null;

            // Без преузимања фајлова насловне нема, па слике остају у тексту.
            $featured = $this->files ? $this->featuredUrl($post) : null;
            $cleaned = $this->cleaner->clean($html, takeCover: $this->files && $featured === null, coverUrl: $featured);
            $cover = $this->storeCover($cleaned->coverSources);

            DB::transaction(function () use ($article, $title, $cleaned, $categoryIds, $category, $date, $cover, $tagNames, $id, $post): void {
                $article->fill([
                    'title' => Str::limit($title ?: 'Вест са старог сајта', 250, ''),
                    'description' => $cleaned->html,
                    'type' => $this->isSuccess($categoryIds) ? ArticleType::Uspeh : ArticleType::Vest,
                    'status' => ArticleStatus::Objavljeno,
                    'category_id' => $category?->id,
                    'published_at' => $date,
                ]);

                if ($cover !== null) {
                    $article->image = $cover;
                }

                if (! $article->exists) {
                    $article->created_at = $date;
                    $article->updated_at = $date;
                }

                $article->save();

                $this->syncTags($article, $tagNames);
                $this->attachDocuments($article);
                $this->remember(Import::POST, $id, $article, $post['link'] ?? null);
            });

            $this->stats[$existing ? 'posts_updated' : 'posts']++;
            $this->say($date->format('d.m.Y.').'  '.Str::limit($title, 80), 'line');

            return 'imported';
        } catch (Throwable $exception) {
            $this->stats['errors']++;
            $this->say("Вест „{$title}“ (ИД {$id}) није пренета: ".$this->short($exception), 'warn');

            return 'error';
        }
    }

    /**
     * Зашто је објава реклама или пробни текст, или null ако је права вест.
     */
    protected function spamReason(string $title, string $html, Carbon $date): ?string
    {
        $text = $this->text($html);

        if (preg_match(self::JUNK, $title) || preg_match(self::JUNK, $text)) {
            return 'пробни текст';
        }

        $serbian = $this->isSerbian($title.' '.$text);

        // Права вест може успут да спомене казино (екскурзија у Монте Карло). Реклама на хрватском
        // личи на српски, али коцкање спомиње стално.
        if (preg_match(HtmlCleaner::GAMBLING, $title) || preg_match_all(HtmlCleaner::GAMBLING, $text) >= ($serbian === true ? 3 : 1)) {
            return 'реклама за коцкање';
        }

        if ($date->lt(Carbon::parse(self::SPAM_SINCE, config('app.timezone'))) || $serbian === true) {
            return null;
        }

        return $serbian === false ? 'текст није на српском' : 'кратак текст без српских речи';
    }

    /**
     * Да ли је текст на српском (ћирилица или латиница), или null ако је прекратак да се види.
     *
     * Ћирилица без руских, украјинских и бугарских слова (ы, э, ъ, щ, й, і…) је српска.
     * Латиница је српска ако има квачица (č, ć, š, ž, đ) или честих српских речи, а нема
     * слова других језика (á, ä, ő, ř, ç, ə…). Тако отпадају рекламе на холандском,
     * шведском, чешком, пољском, азербејџанском, грчком, руском…
     */
    protected function isSerbian(string $text): ?bool
    {
        $cyrillic = preg_match_all('/\p{Cyrillic}/u', $text);
        $foreignCyrillic = preg_match_all('/[ыэъёщйіїєґѓќѕЫЭЪЁЩЙІЇЄҐЃЌЅ]/u', $text);

        if ($cyrillic >= 10 && $foreignCyrillic <= $cyrillic * 0.01) {
            return true;
        }

        $serbianLatin = preg_match_all('/[čćšžđČĆŠŽĐ]/u', $text);
        $foreignLatin = preg_match_all('/[\x{00C0}-\x{024F}\x{0259}\x{1E00}-\x{1EFF}]/u', $text) - $serbianLatin;
        $otherScripts = preg_match_all('/[\p{Greek}\p{Hebrew}\p{Arabic}\p{Devanagari}\p{Bengali}\p{Thai}\p{Georgian}\p{Armenian}\p{Hiragana}\p{Katakana}\p{Han}\p{Hangul}]/u', $text);
        preg_match_all('/\p{L}+/u', $text, $matches);
        $words = max(1, count($matches[0]));
        $letters = mb_strlen(implode('', $matches[0]));
        $serbianWords = preg_match_all(self::SERBIAN_WORDS, $text);
        $score = $serbianLatin + $serbianWords;

        if ($score >= 3 && ($serbianWords / $words >= 0.08 || $serbianLatin >= max(3, $letters * 0.005))
            && $foreignLatin <= 0.25 * $score && $otherScripts <= $score) {
            return true;
        }

        if ($letters >= 80) {
            return false;
        }

        // Кратак текст (нпр. само наслов и документ): српски ако има ћирилице или квачица, без страних слова.
        return ($cyrillic >= 3 && $foreignCyrillic === 0) || ($serbianLatin >= 1 && $foreignLatin === 0 && $otherScripts === 0) ? true : null;
    }

    /**
     * @param  array<string, mixed>  $post
     */
    protected function skip(array $post, string $title, string $reason): void
    {
        $this->stats['spam']++;
        $this->skipped[] = [
            (string) $post['id'],
            substr((string) ($post['date'] ?? ''), 0, 10),
            Str::limit($title, 200),
            $reason,
            rawurldecode((string) ($post['link'] ?? '')),
        ];
    }

    /**
     * Чланак из почетних података (сажетак исте вести), да се не би направио дупликат.
     */
    protected function adopt(string $title, Carbon $date): ?Article
    {
        $this->adoptable ??= Article::query()
            ->whereIn('type', [ArticleType::Vest, ArticleType::Uspeh])
            ->whereNotIn('id', Import::query()->select('importable_id')->where('importable_type', (new Article)->getMorphClass()))
            ->get()
            ->groupBy(fn (Article $article): string => $this->key($article->title))
            ->map(fn ($group): array => $group->all())
            ->all();

        foreach ($this->adoptable[$this->key($title)] ?? [] as $index => $article) {
            if ($article->published_at && abs($article->published_at->diffInHours($date)) <= 36) {
                unset($this->adoptable[$this->key($title)][$index]);

                return $article;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    protected function date(array $item): Carbon
    {
        $gmt = (string) ($item['date_gmt'] ?? '');

        $date = $gmt !== '' && ! str_starts_with($gmt, '0000')
            ? Carbon::parse($gmt, 'UTC')
            : Carbon::parse((string) ($item['date'] ?? 'now'), config('app.timezone'));

        return $date->setTimezone(config('app.timezone'));
    }

    /**
     * @param  array<string, mixed>  $post
     */
    protected function featuredUrl(array $post): ?string
    {
        $url = trim((string) ($post['jetpack_featured_media_url'] ?? ''));

        if ($url === '' && (int) ($post['featured_media'] ?? 0) > 0) {
            $url = (string) $this->site->mediaUrl((int) $post['featured_media']);
        }

        return $url !== '' ? $this->site->absolute($url) : null;
    }

    /**
     * @param  array<int, mixed>  $ids
     * @return array<int, string>
     */
    protected function tagNames(array $ids): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        $missing = array_values(array_diff($ids, array_keys($this->wpTags)));

        if ($missing !== []) {
            foreach ($this->site->tags($missing) as $tag) {
                $this->wpTags[(int) $tag['id']] = $this->text((string) ($tag['name'] ?? ''));
            }

            foreach ($missing as $id) {
                $this->wpTags[$id] ??= '';
            }
        }

        return array_values(array_filter(
            array_map(fn (int $id): string => $this->wpTags[$id] ?? '', $ids),
            fn (string $name): bool => $name !== '' && ! preg_match(HtmlCleaner::GAMBLING, $name),
        ));
    }

    /**
     * @param  array<int, string>  $names
     */
    protected function syncTags(Article $article, array $names): void
    {
        $this->tagModels ??= Tag::query()->get()->keyBy(fn (Tag $tag): string => $this->key($tag->name))->all();
        $ids = [];

        foreach (array_unique($names) as $name) {
            $name = Str::limit(trim($name), 100, '');
            $key = $this->key($name);

            if ($key === '') {
                continue;
            }

            if (! isset($this->tagModels[$key])) {
                $this->tagModels[$key] = Tag::query()->create(['name' => $name]);
                $this->stats['tags']++;
            }

            $ids[] = $this->tagModels[$key]->id;
        }

        if ($ids !== []) {
            $article->tags()->syncWithoutDetaching($ids);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Странице
    |--------------------------------------------------------------------------
    */

    protected function importPages(): void
    {
        $this->say('Странице…');

        $pages = iterator_to_array($this->site->pages(), false);
        $containers = [...array_values(self::PAGE_PARENTS), 'raspored-casova'];

        // Надстранице пре подстраница (Генерације гимназијалаца пре појединих генерација).
        usort($pages, fn (array $a, array $b): int => [in_array($this->pageSlug($a), $containers, true) ? 0 : 1, (int) $a['id']]
            <=> [in_array($this->pageSlug($b), $containers, true) ? 0 : 1, (int) $b['id']]);

        foreach ($pages as $wpPage) {
            try {
                $this->importPage($wpPage);
            } catch (Throwable $exception) {
                $this->stats['errors']++;
                $this->say('Страница „'.$this->text((string) ($wpPage['title']['rendered'] ?? '')).'“ није пренета: '.$this->short($exception), 'warn');
            }
        }
    }

    /**
     * @param  array<string, mixed>  $wpPage
     */
    protected function importPage(array $wpPage): void
    {
        $id = (string) $wpPage['id'];
        $slug = $this->pageSlug($wpPage);
        $title = self::PAGE_TITLES[$slug] ?? $this->text((string) ($wpPage['title']['rendered'] ?? ''));

        if ($slug === '' || Import::pathOf($wpPage['link'] ?? null) === null || in_array($slug, self::SKIP_PAGES, true)
            || in_array($slug, Page::RESERVED_SLUGS, true) || ($wpPage['status'] ?? 'publish') !== 'publish') {
            $this->stats['pages_skipped']++;
            $this->say("Страница „{$title}“ се не преноси (сајт је прави сам, празна је или застарела).", 'line');

            return;
        }

        $import = $this->findImport(Import::PAGE, $id);

        if ($import && ! $this->refresh) {
            $this->stats['pages_existing']++;

            return;
        }

        $date = $this->date($wpPage);
        $html = (string) ($wpPage['content']['rendered'] ?? '');

        // Текст пројекта: иде у постојећи чланак „Пројекат“.
        if (($articleSlug = self::PAGE_TO_ARTICLE[$slug] ?? null) && ($project = Article::query()->where('slug', $articleSlug)->first())) {
            $this->documents = [];
            $this->currentArticleId = $project->id;
            $cleaned = $this->cleaner->clean($html);

            DB::transaction(function () use ($project, $cleaned, $id, $wpPage): void {
                if (! $cleaned->isEmpty()) {
                    $project->update(['description' => $cleaned->html]);
                }

                $this->attachDocuments($project);
                $this->remember(Import::PAGE, $id, $project, $wpPage['link'] ?? null);
            });

            $this->stats[$import ? 'pages_updated' : 'pages']++;
            $this->say("Страница: {$title} → пројекат „{$project->title}“", 'line');

            return;
        }

        $page = $import?->importable instanceof Page ? $import->importable : $this->findPage($slug, $title);

        // Документа ове странице су постављена из фолдера (php artisan gimza:dokumenta): они важе.
        if ($page !== null && PageDocuments::managesPage($page)) {
            $this->remember(Import::PAGE, $id, $page, $wpPage['link'] ?? null);
            $this->stats['pages_skipped']++;
            $this->say("Страница „{$title}“ има документа из фолдера (gimza:dokumenta) и не мења се.", 'line');

            return;
        }

        $textImport = $this->findImport(Import::PAGE_TEXT, $id);
        $this->documents = [];
        $this->currentArticleId = $textImport?->importable_id;
        $cleaned = $this->cleaner->clean($html);
        $empty = $cleaned->isEmpty() && $this->documents === [];
        $isContainer = in_array($slug, self::PAGE_PARENTS, true);

        if ($page === null && $empty && ! $isContainer) {
            $this->stats['pages_skipped']++;
            $this->say("Страница „{$title}“ је празна и не преноси се.", 'line');

            return;
        }

        DB::transaction(function () use (&$page, $import, $textImport, $empty, $cleaned, $title, $slug, $date, $id, $wpPage): void {
            if ($page === null) {
                $parent = $this->parentPage($slug);
                $page = Page::query()->create([
                    'title' => Str::limit($title, 250, ''),
                    'slug' => $slug,
                    'parent_id' => $parent?->id,
                    'order' => $this->nextOrder($parent),
                    'is_active' => true,
                ]);
            } elseif (! $import) {
                // Страница из почетних података сада има прави текст (нпр. Сатница звона).
                $page->update(['is_active' => true]);
            }

            if (! $empty) {
                $text = $textImport?->importable instanceof Article ? $textImport->importable : null;

                if ($text === null) {
                    $this->removeSeededTexts($page);
                    $text = new Article;
                    $text->created_at = $date;
                    $text->updated_at = $date;
                }

                $text->fill([
                    'title' => Str::limit($title, 250, ''),
                    'description' => $cleaned->html,
                    'type' => ArticleType::Tekst,
                    'status' => ArticleStatus::Objavljeno,
                    'category_id' => null,
                    'published_at' => $date,
                ]);
                $text->save();

                $this->attachDocuments($text);
                $this->placeFirst($page, $text);
                $this->remember(Import::PAGE_TEXT, $id, $text, null);
            }

            $this->remember(Import::PAGE, $id, $page, $wpPage['link'] ?? null);
        });

        $this->stats[$import ? 'pages_updated' : 'pages']++;
        $this->say("Страница: {$title} → {$page->path}", 'line');
    }

    /**
     * @param  array<string, mixed>  $wpPage
     */
    protected function pageSlug(array $wpPage): string
    {
        return Slug::make(rawurldecode((string) ($wpPage['slug'] ?? '')));
    }

    protected function findPage(string $slug, string $title): ?Page
    {
        $imported = Import::query()->where('source', Import::PAGE)->where('importable_type', (new Page)->getMorphClass())->pluck('importable_id')->all();

        if ($page = Page::query()->where('slug', self::PAGE_ALIASES[$slug] ?? $slug)->whereNotIn('id', $imported)->first()) {
            return $page;
        }

        $key = $this->key($title);

        return Page::query()->whereNotIn('id', $imported)->get()->first(fn (Page $page): bool => $this->key($page->title) === $key);
    }

    protected function parentPage(string $slug): ?Page
    {
        $parentSlug = preg_match('/^(i|ii|iii|iv)-[1-4]$/', $slug) ? 'raspored-casova' : (self::PAGE_PARENTS[$slug] ?? null);

        if ($parentSlug === null) {
            return null;
        }

        if ($parent = Page::query()->where('slug', $parentSlug)->first()) {
            return $parent;
        }

        if (! isset(self::CONTAINERS[$parentSlug])) {
            return null;
        }

        $this->say('Нова страница: '.self::CONTAINERS[$parentSlug], 'line');

        return Page::query()->create([
            'title' => self::CONTAINERS[$parentSlug],
            'slug' => $parentSlug,
            'parent_id' => null,
            'order' => $this->nextOrder(null),
            'is_active' => true,
        ]);
    }

    protected function nextOrder(?Page $parent): int
    {
        return (int) Page::query()->where('parent_id', $parent?->id)->max('order') + 1;
    }

    /**
     * Сажеци из почетних података уступају место правом тексту са старог сајта.
     * Текстови који су и сами пренети или постављени из фолдера остају.
     */
    protected function removeSeededTexts(Page $page): void
    {
        $imported = Import::query()->where('importable_type', (new Article)->getMorphClass())->select('importable_id');

        foreach ($page->articles()->where('type', ArticleType::Tekst)->whereNotIn('articles.id', $imported)->get() as $seeded) {
            $page->articles()->detach($seeded->id);

            if (! $seeded->pages()->exists()) {
                $seeded->delete();
                $this->stats['replaced_texts']++;
            }
        }
    }

    protected function placeFirst(Page $page, Article $text): void
    {
        PageArticle::query()->where('page_id', $page->id)->where('article_id', '!=', $text->id)->increment('order');
        PageArticle::query()->updateOrCreate(['page_id' => $page->id, 'article_id' => $text->id], ['order' => 0]);
    }

    /**
     * Вести из категорија као што су „Директори“ или „Документа“ иду и на одговарајућу страницу.
     */
    protected function showCategoryArticlesOnPages(): void
    {
        $imported = Import::query()->where('source', Import::POST)->select('importable_id');
        $categories = Category::query()->get();

        foreach (self::CATEGORY_PAGES as $categoryName => $pageSlug) {
            $page = Page::query()->where('slug', $pageSlug)->first();
            $ids = $categories->filter(fn (Category $category): bool => $this->key($category->name) === $this->key($categoryName))->modelKeys();

            if (! $page || $ids === []) {
                continue;
            }

            $attached = PageArticle::query()->where('page_id', $page->id)->pluck('article_id')->all();
            $order = (int) PageArticle::query()->where('page_id', $page->id)->max('order');

            $articles = Article::query()
                ->whereIn('category_id', $ids)
                ->whereIn('id', $imported)
                ->whereNotIn('id', $attached)
                ->orderByDesc('published_at')
                ->get();

            foreach ($articles as $article) {
                PageArticle::query()->create(['page_id' => $page->id, 'article_id' => $article->id, 'order' => ++$order]);
                $this->stats['page_articles']++;
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Линкови, мени и белешка за пренос
    |--------------------------------------------------------------------------
    */

    /**
     * Линкови на старе вести и странице у текстовима воде на нове адресе.
     */
    protected function rewriteLinks(): void
    {
        $this->say('Линкови у текстовима…');
        $host = (string) preg_replace('/^www\./', '', (string) parse_url($this->site->baseUrl, PHP_URL_HOST));

        Article::query()->where('description', 'like', "%{$host}%")->chunkById(100, function ($articles): void {
            foreach ($articles as $article) {
                $html = $this->cleaner->rewriteLinks((string) $article->description, fn (string $url): ?string => OldUrls::resolve($url));

                if ($html !== null) {
                    $article->description = $html;
                    $article->save();
                    $this->stats['links']++;
                }
            }
        });
    }

    /**
     * Ставке менија које воде на стари сајт воде на пренете странице и документа.
     */
    protected function updateMenus(): void
    {
        $left = [];

        foreach (MenuItem::query()->whereNotNull('url')->get() as $item) {
            if (! $this->site->isOwnUrl($item->url)) {
                continue;
            }

            $target = OldUrls::resolve($item->url);

            if ($target === null && in_array($this->extension($item->url), HtmlCleaner::DOCUMENT_EXTENSIONS, true)) {
                $path = $this->storeFile($item->url, 'dokumenta');
                $target = $path ? '/storage/'.$path : null;
            }

            if ($target === null) {
                $left[] = $item->label;

                continue;
            }

            $page = Page::query()->where('slug', ltrim($target, '/'))->first();

            if ($page) {
                $item->page_id = $page->id;
            } else {
                $item->url = $target;
            }

            $item->save();
            $this->stats['menu']++;
        }

        if ($left !== []) {
            $this->say('Ставке менија које и даље воде на стари сајт: '.implode(', ', array_unique($left)), 'warn');
        }
    }

    /**
     * Слике са старог сајта из config/gimza.php (нпр. ознака STEM School Label на почетној).
     */
    protected function importConfigFiles(): void
    {
        $urls = [];
        $config = (array) config('gimza');

        array_walk_recursive($config, function (mixed $value) use (&$urls): void {
            if (is_string($value) && $this->site->isOwnUrl($value) && str_contains(strtolower($value), '/wp-content/uploads/')) {
                $urls[] = $value;
            }
        });

        foreach (array_unique($urls) as $url) {
            $this->storeFile($url, 'slike');
        }
    }

    protected function removeTransferNote(): void
    {
        if (! Page::query()->where('slug', 'dokumenta')->exists()) {
            return;
        }

        $note = Article::query()->where('slug', self::TRANSFER_NOTE)->first();

        if ($note) {
            $note->delete();
            $this->say('Обрисан нацрт „'.$note->title.'“: документа су пренета.', 'line');
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Слике и документа
    |--------------------------------------------------------------------------
    */

    /**
     * Слика у тексту (позива HtmlCleaner).
     *
     * @param  array<int, string>  $sources
     */
    protected function storeContentImage(array $sources): ?string
    {
        $path = $this->storeImage($sources, 'clanci/tekst');

        if ($path === null) {
            return $this->lastMissing ? '' : null;
        }

        return '/storage/'.$path;
    }

    /**
     * @param  array<int, string>  $sources
     */
    protected function storeCover(array $sources): ?string
    {
        return $this->storeImage($sources, 'clanci');
    }

    /**
     * Преузима слику (прву адресу која ради) и чува је као WebP.
     *
     * Путања зависи само од адресе на старом сајту, па се слика која је већ на диску
     * (нпр. од преноса у базу на рачунару, па онда у базу на серверу) не преузима поново.
     *
     * @param  array<int, string>  $sources
     */
    protected function storeImage(array $sources, string $directory): ?string
    {
        $this->lastMissing = false;

        if (! $this->files || $sources === []) {
            return null;
        }

        $key = HtmlCleaner::imageKey($sources[0]);

        if ($key === '') {
            return null;
        }

        $sourceKey = sha1($directory.'|'.$key);
        $import = $this->findImport(Import::FILE, $sourceKey);
        $path = $import?->path ?: $this->pathFor($directory, $this->imageName($key, $directory), 'webp', $sourceKey);

        if (Storage::disk('public')->exists($path)) {
            return $this->rememberFile($sourceKey, $sources[0], $key, $path, 'images');
        }

        // Слика не постоји ако ниједна адреса није дала слику, а бар једна је вратила 404.
        $missing = false;
        $unreachable = false;

        foreach ($sources as $url) {
            $bytes = $this->site->download($url);
            $webp = $bytes === null ? null : $this->toWebp($bytes);

            if ($webp === null) {
                $missing = $missing || $this->site->lastWasMissing() || $bytes !== null;
                $unreachable = $unreachable || ($bytes === null && ! $this->site->lastWasMissing());

                continue;
            }

            Storage::disk('public')->put($path, $webp);
            $this->lastMissing = false;

            return $this->rememberFile($sourceKey, $url, $key, $path, 'images');
        }

        $this->lastMissing = $missing && ! $unreachable;

        if ($this->lastMissing) {
            $this->stats['missing']++;
            $this->say('Слике нема ни на старом сајту, не преноси се: '.rawurldecode($sources[0]), 'line');
        } else {
            $this->say('Слика није преузета (стари сајт не одговара, поновни пренос са --osvezi): '.rawurldecode($sources[0]), 'warn');
        }

        return null;
    }

    protected function rememberFile(string $sourceKey, string $url, string $key, string $path, ?string $stat = null): string
    {
        $import = Import::query()->firstOrNew(['source' => Import::FILE, 'source_key' => $sourceKey]);

        if (! $import->exists && $stat !== null) {
            $this->stats[$stat]++;
        }

        $import->fill(['source_url' => $url, 'source_path' => $key, 'path' => $path])->save();

        return $path;
    }

    protected function toWebp(string $bytes): ?string
    {
        $temporary = (string) tempnam(sys_get_temp_dir(), 'gimza');

        try {
            file_put_contents($temporary, $bytes);

            return WebpImage::convert($temporary, self::IMAGE_WIDTH);
        } catch (Throwable) {
            return null;
        } finally {
            @unlink($temporary);
        }
    }

    /**
     * „wp-content/uploads/2026/11/1-2.jpg“ → „2026/11/1-2“ у тексту, „2026-11-1-2“ за насловне
     * (у фолдеру clanci су и насловне које отпремају уредници).
     */
    protected function imageName(string $key, string $directory): string
    {
        $name = $this->fileName($key);

        return $directory === 'clanci' ? str_replace('/', '-', $name) : $name;
    }

    /**
     * Назив фајла по адреси на старом сајту, са годином и месецом као тамо:
     * „wp-content/uploads/2024/04/Правилник о упису.pdf“ → „2024/04/pravilnik-o-upisu“.
     */
    protected function fileName(string $key): string
    {
        $file = pathinfo($key, PATHINFO_FILENAME);
        $name = Str::limit(Slug::make($file), 120, '');

        if ($name === '') {
            return substr(sha1($key), 0, 16);
        }

        return preg_match('~uploads/(\d{4})/(\d{2})/~', $key, $match) ? "{$match[1]}/{$match[2]}/{$name}" : $name;
    }

    /**
     * Документ из текста (позива HtmlCleaner). Документ који је сам у реду иде у списак
     * на дну чланка који га први помиње; иначе текст само линкује на нови фајл.
     *
     * @return array{url: string, listed: bool}|null
     */
    protected function storeDocument(string $url, string $title, bool $alone): ?array
    {
        if (! $this->files) {
            return null;
        }

        $key = Import::pathOf($url);

        if ($key === null) {
            return null;
        }

        if (isset($this->documents[$key])) {
            return ['url' => '/storage/'.$this->documents[$key]['path'], 'listed' => $this->documents[$key]['listed']];
        }

        $path = $this->storeFile($url, 'dokumenta');

        if ($path === null) {
            return $this->lastMissing ? ['url' => '', 'listed' => false] : null;
        }

        $owner = File::query()->where('path', $path)->value('article_id');
        $listed = $alone && ($owner === null || $owner === $this->currentArticleId);

        $this->documents[$key] = ['key' => sha1('dokumenta|'.$key), 'path' => $path, 'title' => Str::limit($title, 250, ''), 'listed' => $listed];

        return ['url' => '/storage/'.$path, 'listed' => $listed];
    }

    /**
     * Документа из текста иду у списак „Документа“ на дну чланка.
     */
    protected function attachDocuments(Article $article): void
    {
        $order = (int) File::query()->where('article_id', $article->id)->max('order');

        foreach ($this->documents as $document) {
            if (! $document['listed']) {
                continue;
            }

            $file = File::query()->where('path', $document['path'])->first();

            if ($file && $file->article_id !== $article->id) {
                continue;
            }

            if (! $file) {
                $file = new File(['path' => $document['path'], 'order' => ++$order]);
                $this->stats['documents']++;
            }

            $file->fill(['article_id' => $article->id, 'title' => $document['title'] ?: 'Документ', 'is_active' => true]);
            $file->save();

            Import::query()->where('source', Import::FILE)->where('source_key', $document['key'])
                ->update(['importable_type' => $file->getMorphClass(), 'importable_id' => $file->id]);
        }

        $this->documents = [];
    }

    /**
     * Преузима фајл какав јесте (документ, логотип). Исти фајл се преузима једном.
     */
    protected function storeFile(string $url, string $directory): ?string
    {
        $this->lastMissing = false;

        if (! $this->files) {
            return null;
        }

        $key = Import::pathOf($url);

        if ($key === null) {
            return null;
        }

        $sourceKey = sha1($directory.'|'.$key);
        $import = $this->findImport(Import::FILE, $sourceKey);
        $path = $import?->importable instanceof File ? $import->importable->path : $import?->path;

        if ($path && Storage::disk('public')->exists($path)) {
            return $path;
        }

        $path = $this->pathFor($directory, $this->fileName($key), $this->extension($url) ?: 'bin', $sourceKey);

        $this->lastMissing = false;

        if (! Storage::disk('public')->exists($path)) {
            $bytes = $this->site->download($url);

            if ($bytes === null) {
                $this->lastMissing = $this->site->lastWasMissing();

                if ($this->lastMissing) {
                    $this->stats['missing']++;
                    $this->say('Фајла нема ни на старом сајту, не преноси се: '.rawurldecode($url), 'line');
                } else {
                    $this->say('Фајл није преузет (стари сајт не одговара, поновни пренос са --osvezi): '.rawurldecode($url), 'warn');
                }

                return null;
            }

            Storage::disk('public')->put($path, $bytes);
        }

        return $this->rememberFile($sourceKey, $url, $key, $path);
    }

    /**
     * Путања за фајл; ако је у овој бази већ заузета другим фајлом са старог сајта, добија -2, -3...
     */
    protected function pathFor(string $directory, string $name, string $extension, string $sourceKey): string
    {
        $path = "{$directory}/{$name}.{$extension}";
        $counter = 2;

        while (Import::query()->where('source', Import::FILE)->where('path', $path)->where('source_key', '!=', $sourceKey)->exists()) {
            $path = "{$directory}/{$name}-{$counter}.{$extension}";
            $counter++;
        }

        return $path;
    }

    protected function extension(string $url): string
    {
        return strtolower(pathinfo(OldUrls::part($url, PHP_URL_PATH), PATHINFO_EXTENSION));
    }

    /*
    |--------------------------------------------------------------------------
    | Помоћне
    |--------------------------------------------------------------------------
    */

    protected function findImport(string $source, string $key): ?Import
    {
        return Import::query()->where('source', $source)->where('source_key', $key)->first();
    }

    protected function remember(string $source, string $key, Model $model, ?string $url): void
    {
        Import::query()->updateOrCreate(
            ['source' => $source, 'source_key' => $key],
            [
                'importable_type' => $model->getMorphClass(),
                'importable_id' => $model->getKey(),
                'source_url' => $url,
                'source_path' => Import::pathOf($url),
            ],
        );
    }

    /**
     * Прескочене објаве у CSV (UTF-8 са BOM, да га Excel отвори са ћирилицом).
     */
    protected function writeSkipped(): string
    {
        $path = storage_path('logs/uvoz-preskoceno.csv');
        $handle = fopen($path, 'w');

        if ($handle === false) {
            return '';
        }

        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, ['ИД', 'Датум', 'Наслов', 'Разлог', 'Адреса на старом сајту'], escape: '');

        foreach ($this->skipped as $row) {
            fputcsv($handle, $row, escape: '');
        }

        fclose($handle);

        return $path;
    }

    /**
     * Текст без HTML ознака, у једном реду.
     */
    protected function text(string $html): string
    {
        $text = html_entity_decode(strip_tags(str_replace('<', ' <', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/[\s\x{00A0}]+/u', ' ', $text));
    }

    /**
     * Кључ за поређење назива без обзира на писмо, велика слова и знакове.
     */
    protected function key(string $text): string
    {
        return Srpski::searchKey($text);
    }

    protected function short(Throwable $exception): string
    {
        return Str::limit(trim($exception->getMessage()), 300);
    }

    protected function say(string $message, string $level = 'info'): void
    {
        ($this->log)($message, $level);
    }
}
