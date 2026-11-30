<?php

namespace Tests\Feature;

use App\Enums\ArticleStatus;
use App\Enums\ArticleType;
use App\Enums\ExamType;
use App\Enums\MenuLocation;
use App\Filament\Resources\Articles\Pages\EditArticle;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Models\Article;
use App\Models\Category;
use App\Models\Exam;
use App\Models\File;
use App\Models\Gallery;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Tag;
use App\Models\User;
use App\Support\Srpski;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Јавни (пробни) сајт: оно што се унесе у CMS види се на сајту.
 */
class SiteTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function article(array $attributes = []): Article
    {
        return Article::create([
            'title' => 'Ученици освојили прво место',
            'description' => '<p>Текст вести.</p>',
            'type' => ArticleType::Vest,
            'status' => ArticleStatus::Objavljeno,
            ...$attributes,
        ]);
    }

    public function test_home_page_shows_featured_news_events_and_quick_links(): void
    {
        $this->article(['title' => 'Издвојена вест', 'is_featured' => true]);
        $this->article(['title' => 'Обична вест']);
        $this->article(['title' => 'Вест у припреми', 'status' => ArticleStatus::Nacrt]);
        $this->article([
            'title' => 'Дан отворених врата',
            'type' => ArticleType::Dogadjaj,
            'event_date' => today()->addWeek()->setTime(17, 0),
            'event_location' => 'Свечана сала',
        ]);
        MenuItem::create(['menu' => MenuLocation::Brzi, 'label' => 'Распоред провера', 'url' => '/raspored-provera', 'order' => 1, 'is_active' => true]);

        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder(['Издвојена вест', 'Обична вест'])
            ->assertSee('Дан отворених врата')
            ->assertSee('у 17:00, Свечана сала')
            ->assertSee('Распоред провера')
            ->assertDontSee('Вест у припреми');
    }

    public function test_news_can_be_filtered_by_category_tag_and_search(): void
    {
        $parent = Category::create(['name' => 'Новости']);
        $child = Category::create(['name' => 'Такмичења', 'parent_id' => $parent->id]);
        $tag = Tag::create(['name' => 'Роботика']);

        $this->article(['title' => 'Роботичари освојили прво место', 'category_id' => $child->id])->tags()->attach($tag);
        $this->article(['title' => 'Годишњи план рада']);
        $this->article(['title' => 'Пројекат Makers Lab', 'type' => ArticleType::Projekat]);

        $this->get('/vesti')
            ->assertOk()
            ->assertSee('Роботичари освојили прво место')
            ->assertSee('Годишњи план рада')
            ->assertSee('2 чланка')
            ->assertDontSee('Пројекат Makers Lab');

        // Надкатегорија обухвата и поткатегорије.
        $this->get('/vesti?kategorija='.$parent->slug)->assertSee('Роботичари освојили')->assertDontSee('Годишњи план рада');
        $this->get('/vesti?oznaka='.$tag->id)->assertSee('Роботичари освојили')->assertDontSee('Годишњи план рада');

        // Претрага не зависи од великог и малог слова.
        $this->get('/vesti?pretraga=роботичари')->assertSee('Роботичари освојили')->assertDontSee('Годишњи план рада');
        $this->get('/vesti?pretraga=непостојећа реч')->assertSee('Ниједна вест не одговара');

        // Неисправна адреса не сме да сруши страницу.
        $this->get('/vesti?kategorija[]=a&oznaka[]=1&vrsta=xyz')->assertOk();
    }

    public function test_drafts_are_hidden_from_visitors_and_shown_to_admins(): void
    {
        $draft = $this->article(['title' => 'Вест у припреми', 'status' => ArticleStatus::Nacrt]);

        $this->get('/vesti/'.$draft->slug)->assertNotFound();

        $this->actingAs(User::factory()->admin()->create())
            ->get('/vesti/'.$draft->slug)
            ->assertOk()
            ->assertSee('посетиоци не виде')
            ->assertSee('Уреди овај чланак');
    }

    public function test_article_address_follows_its_type(): void
    {
        $event = $this->article(['title' => 'Новогодишња приредба', 'type' => ArticleType::Dogadjaj, 'event_date' => today()->addDays(3)]);
        $project = $this->article(['title' => 'Школа будућности', 'type' => ArticleType::Projekat, 'external_url' => 'https://example.com']);

        $this->assertSame(route('dogadjaji.show', $event->slug), $event->url);
        $this->get('/vesti/'.$event->slug)->assertRedirect($event->url);
        $this->get($event->url)->assertOk()->assertSee('Новогодишња приредба');
        $this->get($project->url)->assertOk()->assertSee('Сајт пројекта');

        // Текст за страницу води на страницу на којој је изабран.
        $text = $this->article(['title' => 'Упис у први разред', 'type' => ArticleType::Tekst]);
        Page::create(['title' => 'Упис', 'is_active' => true])->pageArticles()->create(['article_id' => $text->id, 'order' => 0]);

        $this->assertSame(url('/upis'), $text->fresh()->url);
        $this->get('/vesti/'.$text->slug)->assertRedirect(url('/upis'));
    }

    public function test_cms_pages_show_their_articles_and_inactive_pages_are_hidden(): void
    {
        $about = Page::create(['title' => 'О школи', 'is_active' => true]);
        $history = Page::create(['title' => 'Историја Гимназије', 'parent_id' => $about->id, 'is_active' => true]);
        Page::create(['title' => 'Сатница звона', 'parent_id' => $about->id, 'is_active' => false]);

        $text = $this->article([
            'title' => 'Историја Гимназије',
            'type' => ArticleType::Tekst,
            'description' => '<p>Школа је основана 1836. године.</p><script>alert(1)</script>',
        ]);
        $history->pageArticles()->create(['article_id' => $text->id, 'order' => 0]);

        $this->get('/istorija-gimnazije')
            ->assertOk()
            ->assertSee('Школа је основана 1836. године.')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('О школи');

        $this->get('/o-skoli')->assertOk()->assertSee('Историја Гимназије')->assertDontSee('Сатница звона');
        $this->get('/satnica-zvona')->assertNotFound();
        $this->get('/ova-stranica-ne-postoji')->assertNotFound()->assertSee('Страница није пронађена');
    }

    public function test_pages_cannot_take_addresses_used_by_the_site(): void
    {
        $this->assertSame('vesti-stranica', Page::create(['title' => 'Вести'])->slug);

        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CreatePage::class)
            ->fillForm(['title' => 'Галерија', 'slug' => 'galerija'])
            ->call('create')
            ->assertHasFormErrors(['slug']);

        Livewire::test(CreatePage::class)
            ->fillForm(['title' => 'Галерија', 'slug' => 'galerija-skole'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertTrue(Page::query()->where('slug', 'galerija-skole')->exists());
    }

    public function test_main_and_footer_menus_come_from_the_cms(): void
    {
        $upis = Page::create(['title' => 'Упис', 'is_active' => true]);
        $hidden = Page::create(['title' => 'Скривена страница', 'is_active' => false]);
        $news = MenuItem::create(['menu' => MenuLocation::Glavni, 'label' => 'Новости', 'url' => '/vesti', 'order' => 1, 'is_active' => true]);
        MenuItem::create(['menu' => MenuLocation::Glavni, 'label' => 'Успеси', 'url' => '/vesti?vrsta=uspeh', 'parent_id' => $news->id, 'order' => 1, 'is_active' => true]);
        MenuItem::create(['menu' => MenuLocation::Glavni, 'label' => 'Упис у први разред', 'page_id' => $upis->id, 'order' => 2, 'is_active' => true]);
        MenuItem::create(['menu' => MenuLocation::Glavni, 'label' => 'Ставка ка скривеној страници', 'page_id' => $hidden->id, 'order' => 3, 'is_active' => true]);
        MenuItem::create(['menu' => MenuLocation::Glavni, 'label' => 'Искључена ставка', 'url' => '/x', 'order' => 4, 'is_active' => false]);
        MenuItem::create(['menu' => MenuLocation::Podnozje, 'label' => 'Facebook', 'url' => 'https://facebook.com', 'is_external' => true, 'order' => 1, 'is_active' => true]);

        $this->get('/vesti?vrsta=uspeh')
            ->assertOk()
            ->assertSee('href="/upis"', false)
            ->assertSee('Успеси')
            ->assertSee('target="_blank"', false)
            ->assertSee('aria-current="page"', false)
            ->assertDontSee('Ставка ка скривеној страници')
            ->assertDontSee('Искључена ставка');
    }

    public function test_staff_page_lists_teachers_in_serbian_alphabetical_order(): void
    {
        $math = Subject::create(['name' => 'Математика']);
        $history = Subject::create(['name' => 'Историја']);

        foreach ([['Милка', 'Ђорђевић', $history], ['Ана', 'Вукић', $math], ['Весна', 'Цокић', $math], ['Петар', 'Зарков', $history]] as [$first, $last, $subject]) {
            User::factory()->create(['first_name' => $first, 'last_name' => $last, 'title' => 'професор'])->subjects()->attach($subject);
        }

        User::factory()->admin()->create(['first_name' => 'Администратор', 'last_name' => 'Сајта']);
        User::factory()->inactive()->create(['first_name' => 'Бивши', 'last_name' => 'Професор']);

        $this->get('/kolektiv')
            ->assertOk()
            ->assertSeeInOrder(['Ана Вукић', 'Милка Ђорђевић', 'Петар Зарков', 'Весна Цокић'])
            ->assertSee('4 запослена')
            ->assertDontSee('Администратор Сајта')
            ->assertDontSee('Бивши Професор');

        $this->get('/kolektiv?predmet='.$math->id)
            ->assertSee('Ана Вукић')
            ->assertDontSee('Петар Зарков');
    }

    public function test_serbian_plural_forms(): void
    {
        $forms = ['фотографија', 'фотографије', 'фотографија'];

        $this->assertSame('1 фотографија', Srpski::plural(1, ...$forms));
        $this->assertSame('3 фотографије', Srpski::plural(3, ...$forms));
        $this->assertSame('5 фотографија', Srpski::plural(5, ...$forms));
        $this->assertSame('11 фотографија', Srpski::plural(11, ...$forms));
        $this->assertSame('12 фотографија', Srpski::plural(12, ...$forms));
        $this->assertSame('21 фотографија', Srpski::plural(21, ...$forms));
        $this->assertSame('22 фотографије', Srpski::plural(22, ...$forms));
    }

    public function test_exam_schedule_shows_upcoming_exams_by_week_and_class(): void
    {
        $teacher = User::factory()->create();
        $first = SchoolClass::create(['grade' => 1, 'section' => 1]);
        $third = SchoolClass::create(['grade' => 3, 'section' => 4]);
        $math = Subject::create(['name' => 'Математика']);
        $monday = today()->next(Carbon::MONDAY);

        Exam::create(['school_class_id' => $first->id, 'subject_id' => $math->id, 'user_id' => $teacher->id, 'type' => ExamType::Pismeni, 'date' => $monday]);
        Exam::create(['school_class_id' => $third->id, 'subject_id' => $math->id, 'user_id' => $teacher->id, 'type' => ExamType::Kontrolni, 'date' => $monday->copy()->addDay()]);

        $this->get('/raspored-provera')
            ->assertOk()
            ->assertSee('Недеља '.$monday->format('j.n.'))
            ->assertSee('Писмени задатак')
            ->assertSee('Контролни задатак')
            ->assertSee('једну проверу дневно и три провере недељно');

        $this->get('/raspored-provera?odeljenje='.$third->id)
            ->assertSee('Контролни задатак')
            ->assertDontSee('Писмени задатак');
    }

    public function test_galleries_and_documents_are_listed_and_hidden_ones_are_not(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('dokumenta/statut.pdf', '%PDF-1.4 test');

        Gallery::create(['title' => 'Дан школе', 'is_active' => true, 'album_url' => 'https://photos.example.com/album']);
        Gallery::create(['title' => 'Скривена галерија', 'is_active' => false]);
        File::create(['title' => 'Статут школе', 'path' => 'dokumenta/statut.pdf', 'file_name' => 'statut.pdf', 'is_active' => true]);
        File::create(['title' => 'Стари правилник', 'path' => 'dokumenta/statut.pdf', 'file_name' => 'stari.pdf', 'is_active' => false]);

        $this->get('/galerija')->assertOk()->assertSee('Дан школе')->assertDontSee('Скривена галерија');
        $this->get('/galerija/dan-skole')->assertOk()->assertSee('Отвори албум');
        $this->get('/galerija/skrivena-galerija')->assertNotFound();

        $this->get('/dokumenta')->assertOk()->assertSee('Статут школе')->assertDontSee('Стари правилник');
        $this->get('/dokumenta/statut-skole')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get('/dokumenta/stari-pravilnik')->assertNotFound();
    }

    public function test_panel_has_a_view_on_site_button(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $article = $this->article(['title' => 'Вест за преглед']);

        Livewire::test(EditArticle::class, ['record' => $article->getRouteKey()])
            ->assertActionVisible('viewOnSite')
            ->assertActionHasUrl('viewOnSite', $article->url);
    }
}
