<?php

namespace Tests\Feature;

use App\Enums\ArticleStatus;
use App\Enums\ArticleType;
use App\Enums\MenuLocation;
use App\Models\Article;
use App\Models\Category;
use App\Models\Gallery;
use App\Models\MenuItem;
use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Сајт за претраживаче и дељење: ознаке за Facebook и Viber, мапа сајта, robots.txt,
 * слике које се учитавају кад се до њих дође и безбедносна заглавља.
 */
class SiteSeoTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function article(array $attributes = []): Article
    {
        return Article::create([
            'title' => 'Ученици освојили прво место',
            'description' => '<p>Текст вести о такмичењу.</p>',
            'type' => ArticleType::Vest,
            'status' => ArticleStatus::Objavljeno,
            'published_at' => now()->subDay(),
            ...$attributes,
        ]);
    }

    public function test_a_shared_news_link_shows_its_title_picture_and_text(): void
    {
        $article = $this->article(['image' => 'clanci/2026-11-takmicenje.webp']);

        $this->get('/vesti/'.$article->slug)->assertOk()
            ->assertSee('<meta property="og:type" content="article">', false)
            ->assertSee('<meta property="og:title" content="Ученици освојили прво место">', false)
            ->assertSee('<meta property="og:description" content="Текст вести о такмичењу.">', false)
            ->assertSee('<meta property="og:image" content="'.url('/storage/clanci/2026-11-takmicenje.webp').'">', false)
            ->assertSee('<link rel="canonical" href="'.url('/vesti/'.$article->slug).'">', false)
            ->assertSee('<meta name="twitter:card" content="summary_large_image">', false);

        // Без насловне слике дели се слика школе.
        $this->get('/')->assertOk()
            ->assertSee('<meta property="og:type" content="website">', false)
            ->assertSee('<meta property="og:image" content="'.asset('images/podeli.png').'">', false);
    }

    public function test_news_that_starts_with_a_picture_still_has_a_description(): void
    {
        $article = $this->article(['description' => '<p><img src="/storage/clanci/tekst/a.webp" alt=""></p>']);

        $this->get('/vesti/'.$article->slug)->assertOk()
            ->assertDontSee('<meta name="description" content="">', false)
            ->assertSee('<meta name="description" content="Ученици освојили прво место – Гимназија Зајечар">', false);
    }

    public function test_sitemap_lists_published_news_and_pages(): void
    {
        $news = $this->article();
        $this->article(['title' => 'Вест у припреми', 'slug' => 'vest-u-pripremi', 'status' => ArticleStatus::Nacrt]);
        Page::create(['title' => 'Историја', 'slug' => 'istorija', 'is_active' => true]);
        Page::create(['title' => 'Скривена', 'slug' => 'skrivena', 'is_active' => false]);

        $response = $this->get('/sitemap.xml')->assertOk();

        $this->assertStringStartsWith('application/xml', (string) $response->headers->get('Content-Type'));
        $response->assertSee('<loc>'.url('/vesti/'.$news->slug).'</loc>', false)
            ->assertSee('<loc>'.url('/istorija').'</loc>', false)
            ->assertSee('<loc>'.url('/kolektiv').'</loc>', false)
            ->assertDontSee('vest-u-pripremi')
            ->assertDontSee('skrivena');
    }

    public function test_search_engines_index_only_the_school_address(): void
    {
        config(['gimza.public_host' => 'www.gimza.edu.rs']);

        $this->get('https://www.gimza.edu.rs/robots.txt')->assertOk()
            ->assertSee('Sitemap: https://www.gimza.edu.rs/sitemap.xml', false)
            ->assertDontSee("Disallow: /\n", false);
        $this->get('https://gimza.edu.rs/')->assertOk()->assertHeaderMissing('X-Robots-Tag');

        // Пробни сајт (нпр. gimnazija.gagarintech.com) не иде у Google.
        $this->get('https://gimnazija.gagarintech.com/robots.txt')->assertOk()->assertSee("Disallow: /\n", false);
        $this->get('https://gimnazija.gagarintech.com/')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_pictures_in_news_load_when_the_reader_gets_to_them(): void
    {
        $article = $this->article(['description' => '<p>Текст.</p><p><img src="/storage/clanci/tekst/a.webp"><img src="/storage/clanci/tekst/b.webp" alt="Екипа"></p>']);

        $html = $this->get('/vesti/'.$article->slug)->assertOk()->getContent();
        preg_match_all('~<img[^>]*/storage/clanci/tekst/[^>]*>~', $html, $images);

        $this->assertCount(2, $images[0]);

        foreach ($images[0] as $image) {
            $this->assertStringContainsString('loading="lazy"', $image);
            $this->assertStringContainsString('decoding="async"', $image);
            $this->assertMatchesRegularExpression('/\balt="/', $image);
        }

        $this->assertStringContainsString('alt="Екипа"', $images[0][1]);
    }

    public function test_an_external_album_opens_directly_from_the_list(): void
    {
        Gallery::create(['title' => 'Италија 2023', 'slug' => 'italija-2023', 'album_url' => 'https://photos.app.goo.gl/abc', 'is_active' => true]);

        $this->get('/galerija')->assertOk()
            ->assertSee('href="https://photos.app.goo.gl/abc" class="album" target="_blank" rel="noopener"', false)
            ->assertSee('(отвара се у новом прозору)');
    }

    public function test_news_list_pages_have_their_own_titles(): void
    {
        $category = Category::create(['name' => 'Такмичења', 'slug' => 'takmicenja']);

        foreach (range(1, 11) as $number) {
            $this->article(['title' => "Вест {$number}", 'slug' => "vest-{$number}", 'category_id' => $category->id]);
        }

        $this->get('/vesti?kategorija=takmicenja&page=2')->assertOk()
            ->assertSee('<title>Новости: Такмичења, страна 2 – Гимназија Зајечар</title>', false);
        $this->get('/vesti')->assertOk()->assertSee('<title>Новости – Гимназија Зајечар</title>', false);
    }

    public function test_responses_carry_security_headers(): void
    {
        $this->get('/')->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    public function test_footer_address_is_read_as_two_parts(): void
    {
        $this->get('/')->assertOk()->assertSee('Кнегиње Љубице 5<span class="sr-only">, </span><br>19000 Зајечар', false);
    }

    public function test_the_top_bar_leads_to_the_school_timetable_instead_of_the_old_ministry_portal(): void
    {
        $page = Page::create(['title' => 'Распоред часова', 'slug' => 'raspored-casova', 'is_active' => true]);
        $item = MenuItem::create(['menu' => MenuLocation::Traka, 'label' => 'Распоред наставе', 'url' => 'https://www.rasporednastave.gov.rs/', 'is_external' => true, 'is_active' => true, 'order' => 1]);

        (require database_path('migrations/2026_12_25_100001_point_top_bar_to_the_school_timetable.php'))->up();

        $item->refresh();
        $this->assertSame('Распоред часова', $item->label);
        $this->assertSame($page->id, $item->page_id);
        $this->assertNull($item->url);
        $this->assertFalse($item->is_external);
    }

    public function test_pages_follow_the_accessibility_rules_found_in_testing(): void
    {
        // Сачувана слика без описа (alt="") и линк око ње, као у пренетим вестима.
        $article = $this->article(['is_featured' => true, 'description' => '<p><a href="/storage/clanci/tekst/a.webp"><img src="/storage/clanci/tekst/a.webp" alt=""></a></p>']);
        $this->article(['title' => 'Друга издвојена вест', 'is_featured' => true]);
        $html = $this->get('/vesti/'.$article->slug)->assertOk()->getContent();

        preg_match('~<a href="/storage/clanci/tekst/a.webp"[^>]*>(<img[^>]*>)</a>~', $html, $link);
        $this->assertSame(1, substr_count($link[1], 'alt'), 'слика има само један alt');
        $this->assertStringContainsString('aria-label="Погледајте слику у пуној величини"', $link[0]);

        // Трака са адресом је у делу странице који има назив.
        $this->assertMatchesRegularExpression('~<aside class="utility" aria-label="[^"]+">~', $html);

        // Прва страна вести: дугме „Претходна“ је искључено и то се зна.
        foreach (range(1, 13) as $i) {
            $this->article(['title' => 'Вест '.$i]);
        }
        $this->get('/vesti')->assertOk()->assertSee('pagination-step is-disabled" aria-disabled="true"', false);

        // Издвојене вести на почетној: слајд није <article> са улогом панела.
        $this->get('/')->assertOk()->assertDontSee('<article class="slide', false)->assertSee('role="tabpanel"', false);

        // Мени одељка има свој назив, различит од колоне у подножју са истим насловом.
        $about = Page::create(['title' => 'О школи', 'is_active' => true]);
        Page::create(['title' => 'Историја Гимназије', 'parent_id' => $about->id, 'is_active' => true]);
        $this->get('/o-skoli')->assertOk()->assertSee('aria-label="Странице у одељку „О школи“"', false);
    }
}
