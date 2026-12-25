<?php

namespace Tests\Feature;

use App\Enums\ArticleStatus;
use App\Enums\ArticleType;
use App\Enums\MenuLocation;
use App\Models\Article;
use App\Models\Category;
use App\Models\File;
use App\Models\Import;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Пренос са старог сајта (php artisan gimza:uvoz), са одговорима у облику WordPress REST API-ја.
 * Стари сајт има и рекламе за казина које је убацио нападач: оне се не преносе.
 */
class ImportOldSiteTest extends TestCase
{
    use RefreshDatabase;

    protected const OLD = 'https://www.gimza.edu.rs';

    /** /пословни-изазов/ и /информатор-о-раду/ како их WordPress пише у линковима. */
    protected const POST_101 = self::OLD.'/%d0%bf%d0%be%d1%81%d0%bb%d0%be%d0%b2%d0%bd%d0%b8-%d0%b8%d0%b7%d0%b0%d0%b7%d0%be%d0%b2/';

    protected const INFORMATOR = self::OLD.'/%d0%b8%d0%bd%d1%84%d0%be%d1%80%d0%bc%d0%b0%d1%82%d0%be%d1%80-%d0%be-%d1%80%d0%b0%d0%b4%d1%83/';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        config(['gimza.old_site' => self::OLD]);
        $this->seed();
        $this->fakeOldSite();
    }

    protected function tearDown(): void
    {
        @unlink(storage_path('logs/uvoz-preskoceno.csv'));

        parent::tearDown();
    }

    public function test_real_posts_are_imported_and_casino_spam_is_skipped(): void
    {
        $this->artisan('gimza:uvoz')->assertSuccessful();

        // Рекламе се не преносе, ни из „Некатегоризовано“ ни из праве категорије.
        $this->assertFalse(Article::query()->where('title', 'like', '%Casino%')->exists());
        $this->assertFalse(Article::query()->where('title', 'Online fun for everyone')->exists());

        $skipped = (string) file_get_contents(storage_path('logs/uvoz-preskoceno.csv'));
        $this->assertStringContainsString('Ripper Casino', $skipped);
        $this->assertStringContainsString('Online fun for everyone', $skipped);
        $this->assertStringContainsString('Best Casino Bonus UK 2026', $skipped);

        // Од 2023. године нападач убацује рекламе и у праве категорије, на разним језицима.
        $this->assertStringContainsString('Hochzeitsfotografie', $skipped);
        $this->assertStringContainsString('Медицинская этика', $skipped);
        $this->assertFalse(Article::query()->where('title', 'D')->exists());
        $this->assertStringContainsString('Allyspin metode plaćanja', $skipped);
        $this->assertTrue(Article::query()->where('title', 'Екскурзија трећег разреда')->exists());

        // Старија вест на енглеском је права; вест без наслова добија наслов из текста.
        $this->assertTrue(Article::query()->where('title', 'School of Tomorrow')->exists());
        $this->assertTrue(Article::query()->where('title', 'like', 'Ученици Гимназије освојили су прво место%')->exists());

        // Стара вест без категорије је права вест: иде у Новости › Остало.
        $dsd = Article::query()->where('title', 'Резултати „DSD“ испита')->firstOrFail();
        $this->assertSame('Остало', $dsd->category->name);
        $this->assertSame(ArticleType::Vest, $dsd->type);

        // Вест која је и у „Некатегоризовано“ и у правој категорији преноси се једном.
        $this->assertSame(1, Article::query()->where('title', 'Новогодишњи концерт')->count());
        $this->assertSame(8, Import::query()->where('source', Import::POST)->count());
    }

    public function test_a_post_keeps_its_date_category_tags_images_and_documents(): void
    {
        $this->artisan('gimza:uvoz')->assertSuccessful();

        // Сажетак исте вести из почетних података добија прави текст (нема дупликата).
        $this->assertSame(1, Article::query()->where('title', 'Пословни изазов')->count());
        $article = Article::query()->where('title', 'Пословни изазов')->firstOrFail();

        $this->assertSame(ArticleType::Uspeh, $article->type);
        $this->assertSame(ArticleStatus::Objavljeno, $article->status);
        $this->assertSame('Такмичења', $article->category->name);
        $this->assertSame('2026-11-19 22:20', $article->published_at->format('Y-m-d H:i'));
        $this->assertTrue($article->tags->contains('name', 'Предузетништво'));

        // Прва слика је насловна, друга остаје у тексту; обе су WebP на новом сајту.
        $this->assertSame('clanci/2026-11-1-2.webp', $article->image);
        Storage::disk('public')->assertExists('clanci/2026-11-1-2.webp');
        Storage::disk('public')->assertExists('clanci/tekst/2026/11/2-2.webp');
        $this->assertStringContainsString('<img src="/storage/clanci/tekst/2026/11/2-2.webp" alt="">', $article->description);
        $this->assertStringNotContainsString('1-2', $article->description);
        $this->assertStringNotContainsString('wp-content', $article->description);
        $this->assertStringNotContainsString('data-pm-slice', $article->description);

        // Документ сам у реду иде у списак докумената, а линк у реченици води на нов фајл.
        $this->assertSame(['Резултати такмичења'], $article->files->pluck('title')->all());
        $this->assertStringNotContainsString('Резултати такмичења</a>', $article->description);
        $this->assertStringContainsString('<a href="/storage/dokumenta/2026/11/pravila.pdf">овде</a>', $article->description);
        Storage::disk('public')->assertExists('dokumenta/2026/11/rezultati-takmicenja.pdf');
        Storage::disk('public')->assertExists('dokumenta/2026/11/pravila.pdf');

        // Категорија трећег нивоа постаје таг, насловна са старог сајта се не понавља у тексту.
        $lecture = Article::query()->where('title', 'Античка филозофија – предавање')->firstOrFail();
        $this->assertSame('Филозофија IV разред', $lecture->category->name);
        $this->assertTrue($lecture->tags->contains('name', 'Филозофија IV разред: Античка'));
        $this->assertSame('clanci/2019-03-predavanje.webp', $lecture->image);
        $this->assertStringNotContainsString('<img', $lecture->description);
        $this->assertStringContainsString('<a href="https://www.youtube.com/watch?v=abcDEF12345">Погледајте видео на YouTube-у</a>', $lecture->description);

        // Насловна преко ИД-а слике (media).
        $this->assertSame('clanci/2016-01-boskovic.webp', Article::query()->where('title', 'Стојан Бошковић')->value('image'));
    }

    public function test_links_between_old_posts_and_pages_lead_to_the_new_site(): void
    {
        $this->artisan('gimza:uvoz')->assertSuccessful();

        $lecture = Article::query()->where('title', 'Античка филозофија – предавање')->firstOrFail();

        $this->assertStringContainsString('<a href="/vesti/poslovni-izazov">Пословни изазов</a>', $lecture->description);
        $this->assertStringContainsString('<a href="/vesti/poslovni-izazov">кратак линк</a>', $lecture->description);
        $this->assertStringContainsString('<a href="/informator-o-radu">Информатор о раду</a>', $lecture->description);

        // Стара адреса вести са датумом (/novosti/2017/06/naslov/) води на пренету вест.
        $this->assertStringContainsString('<a href="/vesti/rezultati-dsd-ispita">резултате</a>', $lecture->description);
    }

    public function test_images_and_documents_missing_on_the_old_site_are_left_out(): void
    {
        $this->artisan('gimza:uvoz')
            ->expectsOutputToContain('Слике нема ни на старом сајту')
            ->assertSuccessful();

        $lecture = Article::query()->where('title', 'Античка филозофија – предавање')->firstOrFail();

        // Покварена слика се не преноси, а од линка на непостојећи документ остаје текст.
        $this->assertStringNotContainsString('Descartes', $lecture->description);
        $this->assertStringContainsString('Види стари рад и', $lecture->description);
        $this->assertStringNotContainsString('stari-rad.pdf', $lecture->description);
    }

    public function test_pages_replace_summaries_and_get_their_place_in_the_site(): void
    {
        $this->assertTrue(Article::query()->where('slug', 'istorija-gimnazije')->exists());

        $this->artisan('gimza:uvoz')->assertSuccessful();

        // Историја: сажетак из почетних података је замењен текстом са старог сајта.
        $history = Page::query()->where('slug', 'istorija-gimnazije')->firstOrFail();
        $text = $history->articles()->where('type', ArticleType::Tekst)->sole();
        $this->assertStringContainsString('Главна школа у Зајечару основана је 1836. године.', $text->description);
        $this->assertFalse(Article::query()->where('slug', 'istorija-gimnazije')->whereKeyNot($text->id)->exists());

        // Вести из категорије „Директори“ су и на страници Историја.
        $this->assertTrue($history->articles()->where('title', 'Стојан Бошковић')->exists());

        // Документа: нова надстраница, страница са ћириличном адресом добија латиничну.
        $documents = Page::query()->where('slug', 'dokumenta')->firstOrFail();
        $statute = Page::query()->where('slug', 'statut-skole')->firstOrFail();
        $informator = Page::query()->where('slug', 'informator-o-radu')->firstOrFail();
        $this->assertTrue($statute->parent->is($documents));
        $this->assertTrue($informator->parent->is($documents));
        $this->assertSame(['Статут школе'], $statute->articles->first()->files->pluck('title')->all());

        // Одељења иду испод Распореда часова, генерације испод Генерација гимназијалаца.
        $this->assertSame('raspored-casova', Page::query()->where('slug', 'i-1')->firstOrFail()->parent->slug);
        $this->assertSame('generacije-gimnazijalaca', Page::query()->where('slug', 'generacija-1964-65')->firstOrFail()->parent->slug);
        $this->assertSame('o-skoli', Page::query()->where('slug', 'generacije-gimnazijalaca')->firstOrFail()->parent->slug);
        Storage::disk('public')->assertExists('clanci/tekst/2024/09/i1.webp');

        // Галерију, колектив и насловну сајт прави сам; празна страница се не преноси.
        $this->assertFalse(Page::query()->where('slug', 'like', 'galerija%')->exists());
        $this->assertFalse(Page::query()->where('slug', 'caskanje')->exists());
        $this->assertFalse(Page::query()->where('slug', 'naslovna')->exists());

        // Нацрт са списком докумената за пренос више није потребан.
        $this->assertFalse(Article::query()->where('slug', 'dokumenta-sa-starog-sajta-za-prenos')->exists());

        $this->get('/raspored-casova')->assertOk()->assertSee('href="/i-1"', false);
        $this->get('/statut-skole')->assertOk()->assertSee('Статут школе')->assertSee('/storage/dokumenta/2026/02/statut-2026.pdf', false);
    }

    public function test_menu_items_and_home_page_links_to_the_old_site_lead_to_imported_content(): void
    {
        $this->artisan('gimza:uvoz')->assertSuccessful();

        $statute = MenuItem::query()->where('menu', MenuLocation::Podnozje)->where('label', 'Статут школе')->firstOrFail();
        $this->assertSame(Page::query()->where('slug', 'statut-skole')->value('id'), $statute->page_id);
        $this->assertNull($statute->url);

        $textbooks = MenuItem::query()->where('label', 'Уџбеници 2023–2027.')->firstOrFail();
        $this->assertSame('/storage/dokumenta/2024/07/odluka-o-izboru-udzbenika-2023-izmenjena-2.pdf', $textbooks->url);

        // Ставка за страницу која није пренета и даље води на стари сајт.
        $this->assertStringStartsWith(self::OLD, MenuItem::query()->where('label', 'Школски програм')->value('url'));

        Storage::disk('public')->assertExists('slike/2019/10/ssl-labels-v3-ambassador-logo.png');
        $this->get('/')->assertOk()->assertSee('/storage/slike/2019/10/ssl-labels-v3-ambassador-logo.png', false);
    }

    public function test_old_addresses_redirect_to_the_new_ones(): void
    {
        $this->artisan('gimza:uvoz')->assertSuccessful();

        $this->get(self::INFORMATOR)->assertRedirect('/informator-o-radu')->assertStatus(301);
        $this->get(self::POST_101)->assertRedirect('/vesti/poslovni-izazov');
        $this->get('/?p=102')->assertRedirect('/vesti/anticka-filozofija-predavanje');
        $this->get('/selma-hacking-hate/')->assertRedirect('/projekti/selma-hacking-hate');
        $this->get('/wp-content/uploads/2026/02/Statut-2026.pdf')->assertRedirect('/storage/dokumenta/2026/02/statut-2026.pdf');
        $this->get('/novosti/2017/06/rezultati-dsd-ispita/')->assertRedirect('/vesti/rezultati-dsd-ispita');
        $this->get('/nepostojeca-stara-adresa/')->assertNotFound();

        // Странице које нови сајт прави сам (колектив, галерија, насловна), и ћирилицом.
        $this->get('/%D0%BA%D0%BE%D0%BB%D0%B5%D0%BA%D1%82%D0%B8%D0%B2/')->assertRedirect('/kolektiv')->assertStatus(301);
        $this->get('/naslovna/')->assertRedirect('/')->assertStatus(301);
        $this->get('/galerija3/')->assertRedirect('/galerija');
    }

    public function test_running_the_import_again_does_not_create_duplicates(): void
    {
        $this->artisan('gimza:uvoz')->assertSuccessful();

        $counts = [Article::count(), Page::count(), File::count(), Tag::count(), Category::count()];

        $this->artisan('gimza:uvoz')->assertSuccessful();
        $this->artisan('gimza:uvoz', ['--osvezi' => true])->assertSuccessful();

        $this->assertSame($counts, [Article::count(), Page::count(), File::count(), Tag::count(), Category::count()]);
        $this->assertSame(1, Article::query()->where('title', 'Пословни изазов')->firstOrFail()->files()->count());
    }

    public function test_files_already_on_disk_are_not_downloaded_again_for_another_database(): void
    {
        // Преузети фајлови (без оних којих нема ни на старом сајту: они се увек проверавају поново).
        $downloads = fn (): int => Http::recorded(fn (Request $request, $response): bool => str_contains($request->url(), '/wp-content/uploads/') && $response->successful())->count();

        $this->artisan('gimza:uvoz')->assertSuccessful();
        $files = Storage::disk('public')->allFiles();
        $downloaded = $downloads();

        // Друга база са истим фајловима (проба на рачунару, па пренос у базу на серверу).
        foreach (['article_tag', 'article_page', 'files', 'articles', 'imports'] as $table) {
            DB::table($table)->delete();
        }

        $this->artisan('gimza:uvoz')->assertSuccessful();

        $this->assertSame($downloaded, $downloads());
        $this->assertSame($files, Storage::disk('public')->allFiles());
        $this->assertSame('clanci/2026-11-1-2.webp', Article::query()->where('title', 'Пословни изазов')->value('image'));
        $this->assertSame(['dokumenta/2026/11/rezultati-takmicenja.pdf'], Article::query()->where('title', 'Пословни изазов')->firstOrFail()->files->pluck('path')->all());
    }

    public function test_pages_with_documents_from_a_folder_are_left_alone_by_the_import(): void
    {
        $this->artisan('gimza:uvoz')->assertSuccessful();

        $folder = sys_get_temp_dir().'/gimza-statut-'.uniqid();
        mkdir($folder.'/statut-skole', 0777, true);
        file_put_contents($folder.'/statut-skole/Статут Гимназије Зајечар (2025).pdf', '%PDF-1.4 statut');

        $this->artisan('gimza:dokumenta', ['folder' => $folder])->assertSuccessful();
        $this->artisan('gimza:uvoz', ['--osvezi' => true])->assertSuccessful();

        $text = Page::query()->where('slug', 'statut-skole')->firstOrFail()->articles()->sole();
        $this->assertSame(['Статут Гимназије Зајечар (2025)'], $text->files->pluck('title')->all());

        @unlink($folder.'/statut-skole/Статут Гимназије Зајечар (2025).pdf');
        @rmdir($folder.'/statut-skole');
        @rmdir($folder);
    }

    public function test_limit_imports_only_that_many_posts_and_files_can_be_skipped(): void
    {
        $this->artisan('gimza:uvoz', ['--limit' => 4, '--bez-fajlova' => true])->assertSuccessful();

        $this->assertSame(4, Import::query()->where('source', Import::POST)->count());
        $this->assertFalse(Article::query()->where('title', 'Резултати „DSD“ испита')->exists());
        $this->assertSame([], Storage::disk('public')->allFiles());

        // Без преузимања слика остају на старом сајту.
        $this->assertStringContainsString('src="http://www.gimza.edu.rs/wp-content/uploads/2026/11/', Article::query()->where('title', 'Пословни изазов')->value('description'));
    }

    public function test_invalid_options_are_rejected(): void
    {
        $this->artisan('gimza:uvoz', ['--od' => 'juče'])->assertFailed();
        $this->artisan('gimza:uvoz', ['--limit' => '0'])->assertFailed();
        $this->artisan('gimza:uvoz', ['--adresa' => 'gimza.edu.rs'])->assertFailed();
    }

    /*
    |--------------------------------------------------------------------------
    | Стари сајт
    |--------------------------------------------------------------------------
    */

    protected function fakeOldSite(): void
    {
        Http::preventStrayRequests();

        Http::fake(function (Request $request) {
            $url = $request->url();
            $path = rawurldecode((string) parse_url($url, PHP_URL_PATH));
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

            if (str_starts_with($path, '/wp-json/wp/v2/')) {
                $endpoint = substr($path, strlen('/wp-json/wp/v2/'));

                if ((int) ($query['page'] ?? 1) > 1) {
                    return Http::response(['code' => 'rest_post_invalid_page_number'], 400);
                }

                return match (true) {
                    $endpoint === 'categories' => $this->wpList($this->categories()),
                    $endpoint === 'tags' => $this->wpList([['id' => 5, 'name' => 'Предузетништво', 'slug' => 'preduzetnistvo']]),
                    $endpoint === 'posts' => $this->wpList(($query['categories'] ?? '') === '1' ? $this->uncategorizedPosts() : $this->posts()),
                    $endpoint === 'pages' => $this->wpList($this->pages()),
                    $endpoint === 'media/777' => Http::response(['source_url' => 'https://www.gimza.edu.rs/wp-content/uploads/2016/01/boskovic.jpg']),
                    default => Http::response(['code' => 'rest_no_route'], 404),
                };
            }

            if (str_starts_with($path, '/wp-content/uploads/')) {
                // Оригинал ове слике не постоји: преузима се мања верзија из текста.
                if (str_ends_with($path, '/2-2.jpg')) {
                    return Http::response('Not Found', 404);
                }

                return str_ends_with(strtolower($path), '.pdf')
                    ? Http::response('%PDF-1.4 '.$path)
                    : Http::response($this->png());
            }

            return Http::response('Not Found', 404);
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    protected function wpList(array $items): mixed
    {
        return Http::response($items, 200, ['X-WP-Total' => count($items), 'X-WP-TotalPages' => 1]);
    }

    protected function png(): string
    {
        $image = imagecreatetruecolor(64, 48);
        imagefill($image, 0, 0, imagecolorallocate($image, 30, 90, 160));

        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function categories(): array
    {
        $category = fn (int $id, string $name, string $slug, int $parent = 0, string $path = ''): array => [
            'id' => $id, 'name' => $name, 'slug' => $slug, 'parent' => $parent, 'count' => 1,
            'link' => self::OLD.'/category/'.($path ?: $slug).'/',
        ];

        return [
            $category(1, 'Некатегоризовано', 'uncategorized'),
            $category(36, 'Новости', 'novosti'),
            $category(39, 'Такмичења', 'takmicenja', 36, 'novosti/takmicenja'),
            $category(44, 'Остало', 'ostalo', 36, 'novosti/ostalo'),
            $category(61, 'Учење', 'ucenje'),
            $category(40, 'Филозофија IV разред', 'filozofija-iv-razred', 61, 'ucenje/filozofija-iv-razred'),
            $category(46, 'Античка', 'anticka', 40, 'ucenje/filozofija-iv-razred/anticka'),
            $category(60, 'Директори', 'direktori'),
            $category(119, 'Документа', 'dokumenta'),
        ];
    }

    /**
     * @param  array<int, int>  $categories
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    protected function wpPost(int $id, string $date, string $title, string $html, array $categories, string $link, array $extra = []): array
    {
        return [
            'id' => $id,
            'date' => $date,
            'date_gmt' => $date,
            'slug' => basename($link),
            'link' => $link,
            'title' => ['rendered' => $title],
            'content' => ['rendered' => $html, 'protected' => false],
            'categories' => $categories,
            'tags' => [],
            'featured_media' => 0,
            'jetpack_featured_media_url' => '',
            ...$extra,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function posts(): array
    {
        $uploads = 'http://www.gimza.edu.rs/wp-content/uploads';

        return [
            $this->wpPost(103, '2016-01-10T09:00:00', 'Стојан Бошковић', '<p>Директор Стојан Бошковић основао је прву школску библиотеку.</p>', [60], self::OLD.'/stojan-boskovic/', ['featured_media' => 777]),
            $this->wpPost(105, '2018-12-20T18:00:00', 'Новогодишњи концерт', '<p>Ученици су приредили концерт у холу школе.</p>', [1, 36], self::OLD.'/novogodisnji-koncert/'),
            $this->wpPost(102, '2019-03-01T10:00:00', 'Античка филозофија &#8211; предавање',
                '<p>Предавање о античкој филозофији одржано је у библиотеци.</p>'
                .'<p><img src="https://www.gimza.edu.rs/wp-content/uploads/2019/03/predavanje-300x200.jpg" alt="Предавање"></p>'
                .'<p>Погледајте и <a href="'.self::POST_101.'">Пословни изазов</a>, <a href="/?p=101">кратак линк</a> и <a href="http://gimza.edu.rs/%d0%b8%d0%bd%d1%84%d0%be%d1%80%d0%bc%d0%b0%d1%82%d0%be%d1%80-%d0%be-%d1%80%d0%b0%d0%b4%d1%83/">Информатор о раду</a>.</p>'
                .'<p><iframe src="https://www.youtube.com/embed/abcDEF12345?feature=oembed" width="560" height="315"></iframe></p>'
                // Слика и документ из времена кад је блог био у /novosti/: нема их ни на старом сајту.
                .'<p><img src="http://gimza.edu.rs/novosti/wp-content/uploads/2012/03/200px-Frans_Hals_-_Portret_van_René_Descartes.jpg" alt=""></p>'
                .'<p>Види <a href="http://gimza.edu.rs/novosti/wp-content/uploads/2012/03/stari-rad.pdf">стари рад</a> и <a href="http://gimza.edu.rs/novosti/2017/06/rezultati-dsd-ispita/">резултате</a>.</p>',
                [46], self::OLD.'/%d0%b0%d0%bd%d1%82%d0%b8%d1%87%d0%ba%d0%b0/',
                ['jetpack_featured_media_url' => 'https://www.gimza.edu.rs/wp-content/uploads/2019/03/predavanje.jpg']),
            $this->wpPost(101, '2026-11-19T21:20:54', 'Пословни изазов',
                '<p data-pm-slice="1 1 []">На регионалном такмичењу „Пословни изазов“ два тима Гимназије освојила су прво и друго место.</p>'
                ."<p><a href=\"{$uploads}/2026/11/1-2.jpg\"><img loading=\"lazy\" class=\"alignnone size-medium wp-image-540168\" src=\"{$uploads}/2026/11/1-2-300x225.jpg\" alt=\"\" width=\"300\" height=\"225\" srcset=\"{$uploads}/2026/11/1-2-300x225.jpg 300w, {$uploads}/2026/11/1-2-1024x768.jpg 1024w\" sizes=\"(max-width: 300px) 100vw, 300px\" /></a> "
                ."<a href=\"{$uploads}/2026/11/2-2.jpg\"><img class=\"alignnone size-medium wp-image-540169\" src=\"{$uploads}/2026/11/2-2-300x225.jpg\" alt=\"\" width=\"300\" height=\"225\" /></a></p>"
                ."<p><a href=\"{$uploads}/2026/11/Rezultati-takmicenja.pdf\">Резултати такмичења</a></p>"
                ."<p>Правила такмичења су <a href=\"{$uploads}/2026/11/pravila.pdf\">овде</a>.</p>",
                [39], self::POST_101, ['tags' => [5]]),
            $this->wpPost(104, '2026-12-20T03:00:00', 'Best Casino Bonus UK 2026', '<p>Play now.</p>', [36], self::OLD.'/best-casino-bonus-uk-2026/'),
            // Рекламе у правим категоријама, без речи о коцкању у наслову, на страним језицима.
            $this->wpPost(106, '2025-11-06T10:00:00', 'Hochzeitsfotografie im malerischen Tawa Yama für unvergessliche Erinnerungen',
                '<p>Die Hochzeitsfotografie im malerischen Tawa Yama bietet unvergessliche Erinnerungen für jedes Paar, das seinen besonderen Tag in der Natur feiern möchte.</p>', [36], self::OLD.'/hochzeitsfotografie/'),
            $this->wpPost(110, '2026-01-07T10:00:00', 'Медицинская этика и стандарты качества обслуживания в частных клиниках',
                '<p>Медицинская этика является важной частью работы любой клиники, и пациенты ожидают высокого качества обслуживания.</p>', [36], self::OLD.'/medicinskaya-etika/'),
            $this->wpPost(108, '2025-07-08T10:00:00', 'D', '<p>D</p>', [36], self::OLD.'/d/'),
            // Права стара вест на енглеском (пре напада) и вест без наслова.
            $this->wpPost(107, '2019-11-29T10:00:00', 'School of Tomorrow',
                '<p>The School of Tomorrow project brings teachers from our school together with partner schools to share innovative teaching methods and digital tools.</p>', [36], self::OLD.'/school-of-tomorrow/'),
            $this->wpPost(109, '2026-05-11T10:00:00', '', '<p>Ученици Гимназије освојили су прво место на окружном такмичењу из хемије.</p>', [39], self::OLD.'/bez-naslova/'),
            // Права вест може да спомене казино; реклама на хрватском личи на српски, али стално спомиње коцкање.
            $this->wpPost(111, '2025-10-15T10:00:00', 'Екскурзија трећег разреда',
                '<p>Ученици трећег разреда обишли су Монако и чувени казино у Монте Карлу, а затим и Океанографски музеј.</p>', [36], self::OLD.'/ekskurzija-treceg-razreda/'),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function uncategorizedPosts(): array
    {
        return [
            $this->wpPost(201, '2017-06-01T12:00:00', 'Резултати „DSD“ испита', '<p>Сви ученици су положили испит из немачког језика.</p>', [1], self::OLD.'/rezultati-dsd-ispita/'),
            $this->wpPost(105, '2018-12-20T18:00:00', 'Новогодишњи концерт', '<p>Ученици су приредили концерт у холу школе.</p>', [1, 36], self::OLD.'/novogodisnji-koncert/'),
            $this->wpPost(202, '2026-12-24T01:00:00', '£10 Deposit Bonus UK &#8211; Ripper Casino', '<p>Claim your bonus today.</p>', [1], self::OLD.'/10-deposit-bonus-uk/'),
            $this->wpPost(203, '2026-12-24T02:00:00', 'Online fun for everyone', '<p>This is the best place for you and your friends to play online with the most fun you can have.</p>', [1], self::OLD.'/online-fun/'),
            $this->wpPost(204, '2026-01-18T10:00:00', 'Allyspin metode plaćanja za 2026.',
                '<p>Najbolji online kasino nudi igre na sreću za pravi novac. Kasino isplaćuje dobitke odmah, a novi igrači dobijaju bonus bez depozita i besplatne spinove.</p>', [1], self::OLD.'/allyspin-metode-placanja/'),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function pages(): array
    {
        $page = fn (int $id, string $slug, string $title, string $html, ?string $link = null): array => [
            'id' => $id,
            'date' => '2020-01-25T13:58:16',
            'date_gmt' => '2020-01-25T13:58:16',
            'slug' => $slug,
            'status' => 'publish',
            'link' => $link ?? self::OLD.'/'.$slug.'/',
            'parent' => 0,
            'menu_order' => 0,
            'title' => ['rendered' => $title],
            'content' => ['rendered' => $html, 'protected' => false],
        ];

        return [
            $page(30, 'naslovna', 'Naslovna', '<p>Добро дошли</p>', self::OLD.'/'),
            $page(987, 'i-1', 'I-1', '<p><a href="https://www.gimza.edu.rs/wp-content/uploads/2024/09/I1.jpg"><img src="http://www.gimza.edu.rs/wp-content/uploads/2024/09/I1-300x173.jpg" alt=""></a></p>'),
            $page(1057, 'raspored-casova', 'Распоред часова', '<h2>Изаберите одељење →</h2>'),
            $page(1453, 'caskanje', 'Ћаскање', '[rumbletalk-chat]'),
            $page(1550, 'istorija-gimnazije', 'Историја Гимназије', '<h2>Почеци</h2><p>Главна школа у Зајечару основана је 1836. године.</p>'),
            $page(1778, 'galerija', 'Галерија', '<p>Албуми</p>'),
            $page(1996, 'generacije-gimnazijalaca', 'Generacije gimnazijalaca', ''),
            $page(2946, 'generacija-1964-65', 'Генерација 1964-65.', '<p>Матуранти школске 1964/65. године.</p>'),
            $page(3413, 'statut-skole', 'Статут школе', '<ul><li><a href="http://www.gimza.edu.rs/wp-content/uploads/2026/02/Statut-2026.pdf">Статут школе (PDF)</a></li></ul>'),
            $page(4294, 'selma-hacking-hate', 'SELMA Hacking Hate', '<p>Пројекат SELMA учи ученике да препознају говор мржње на мрежи.</p>'),
            $page(4505, '%d0%b8%d0%bd%d1%84%d0%be%d1%80%d0%bc%d0%b0%d1%82%d0%be%d1%80-%d0%be-%d1%80%d0%b0%d0%b4%d1%83', 'Информатор о раду',
                '<p>Информатор о раду је на <a href="https://informator.poverenik.rs/">порталу Повереника</a>.</p>', self::INFORMATOR),
        ];
    }
}
