<?php

namespace Tests\Feature;

use App\Enums\ArticleStatus;
use App\Enums\ArticleType;
use App\Models\Article;
use App\Models\File;
use App\Models\Import;
use App\Models\Page;
use App\Models\PageArticle;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Документа на страницама из фолдера (php artisan gimza:dokumenta), нпр. статут и
 * правилници које је школа послала за сајт.
 */
class PageDocumentsTest extends TestCase
{
    use RefreshDatabase;

    protected string $folder;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->folder = sys_get_temp_dir().'/gimza-dokumenta-'.uniqid();

        $this->makeFile('pravilnici-i-poslovnici-skole/1 Правилници/Правилник о испитима (2024).pdf');
        $this->makeFile('pravilnici-i-poslovnici-skole/1 Правилници/Правилник о безбедности и здрављу на раду (2024).pdf');
        $this->makeFile('pravilnici-i-poslovnici-skole/1 Правилници/.DS_Store');
        $this->makeFile('pravilnici-i-poslovnici-skole/1 Правилници/belеška.exe');
        $this->makeFile('pravilnici-i-poslovnici-skole/2 Пословници/Пословник о раду Савета родитеља (2024).doc');
        $this->makeFile('statut-skole/Статут Гимназије Зајечар (2025).pdf');
        $this->makeFile('nepostojeca-stranica/Нешто.pdf');
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->folder);

        parent::tearDown();
    }

    public function test_documents_from_a_folder_replace_the_texts_of_a_page(): void
    {
        [$rules, $statute] = $this->pages();

        // Текст пренет са старог сајта, са старом верзијом документа.
        $old = Article::query()->create(['title' => 'Правилници и пословници школе', 'description' => '<p>Стари списак</p>', 'type' => ArticleType::Tekst, 'status' => ArticleStatus::Objavljeno]);
        Storage::disk('public')->put('dokumenta/2023/10/stari-pravilnik.pdf', '%PDF stari');
        File::query()->create(['article_id' => $old->id, 'title' => 'Стари правилник', 'path' => 'dokumenta/2023/10/stari-pravilnik.pdf', 'is_active' => true]);
        PageArticle::query()->create(['page_id' => $rules->id, 'article_id' => $old->id, 'order' => 0]);

        // Вест на истој страници остаје, после докумената.
        $news = Article::query()->create(['title' => 'Нови правилник о испитима', 'description' => '<p>Вест</p>', 'type' => ArticleType::Vest, 'status' => ArticleStatus::Objavljeno]);
        PageArticle::query()->create(['page_id' => $rules->id, 'article_id' => $news->id, 'order' => 1]);

        $this->artisan('gimza:dokumenta', ['folder' => $this->folder])
            ->expectsOutputToContain('Нема странице /nepostojeca-stranica')
            ->expectsOutputToContain('/pravilnici-i-poslovnici-skole: 3 документа у 2 одељка')
            ->assertSuccessful();

        $articles = $rules->articles()->get();
        $this->assertSame(['Правилници', 'Пословници', 'Нови правилник о испитима'], $articles->pluck('title')->all());

        // Документа по азбуци; назив документа је назив фајла.
        $this->assertSame(
            ['Правилник о безбедности и здрављу на раду (2024)', 'Правилник о испитима (2024)'],
            $articles[0]->files->pluck('title')->all(),
        );
        $this->assertSame('dokumenta/pravilnici-i-poslovnici-skole/pravilnik-o-ispitima-2024.pdf', $articles[0]->files[1]->path);
        $this->assertSame('DOC', $articles[1]->files[0]->extension);
        Storage::disk('public')->assertExists('dokumenta/pravilnici-i-poslovnici-skole/pravilnik-o-ispitima-2024.pdf');

        // Стари текст и стари документ су обрисани.
        $this->assertModelMissing($old);
        Storage::disk('public')->assertMissing('dokumenta/2023/10/stari-pravilnik.pdf');

        // Фајлови у самом фолдеру странице иду у одељак са насловом странице.
        $text = $statute->articles()->sole();
        $this->assertSame('Статут школе', $text->title);
        $this->assertSame(['Статут Гимназије Зајечар (2025)'], $text->files->pluck('title')->all());

        $this->get('/pravilnici-i-poslovnici-skole')->assertOk()
            ->assertSeeInOrder(['Правилници', 'Правилник о безбедности и здрављу на раду (2024)', 'Правилник о испитима (2024)', 'Пословници', 'Пословник о раду Савета родитеља (2024)'])
            ->assertDontSee('Стари правилник');
    }

    public function test_old_documents_still_used_elsewhere_are_kept(): void
    {
        [, $statute] = $this->pages();

        // Стари статут је на страници, а води на њега и вест о новом статуту.
        $old = Article::query()->create(['title' => 'Статут школе', 'description' => '<p>Статут</p>', 'type' => ArticleType::Tekst, 'status' => ArticleStatus::Objavljeno]);
        Storage::disk('public')->put('dokumenta/2026/02/statut-2025.doc', 'стари статут');
        Storage::disk('public')->put('dokumenta/2026/02/samo-stranica.doc', 'само на страници');
        File::query()->create(['article_id' => $old->id, 'title' => 'Статут', 'path' => 'dokumenta/2026/02/statut-2025.doc', 'is_active' => true]);
        File::query()->create(['article_id' => $old->id, 'title' => 'Само страница', 'path' => 'dokumenta/2026/02/samo-stranica.doc', 'is_active' => true]);
        PageArticle::query()->create(['page_id' => $statute->id, 'article_id' => $old->id, 'order' => 0]);

        $news = Article::query()->create(['title' => 'СТАТУТ ШКОЛЕ', 'description' => '<p>Нови статут је <a href="/storage/dokumenta/2026/02/statut-2025.doc">овде</a>.</p>', 'type' => ArticleType::Vest, 'status' => ArticleStatus::Objavljeno]);
        File::query()->create(['article_id' => $news->id, 'title' => 'Статут', 'path' => 'dokumenta/2026/02/statut-2025.doc', 'is_active' => true]);

        // Стара адреса документа са старог сајта.
        $import = Import::query()->create(['source' => Import::FILE, 'source_key' => 'samo-stranica', 'path' => 'dokumenta/2026/02/samo-stranica.doc', 'source_path' => 'wp-content/uploads/2026/02/samo-stranica.doc']);

        $this->artisan('gimza:dokumenta', ['folder' => $this->folder])->assertSuccessful();

        // Вест и даље води на свој документ; документ само са странице је обрисан.
        Storage::disk('public')->assertExists('dokumenta/2026/02/statut-2025.doc');
        Storage::disk('public')->assertMissing('dokumenta/2026/02/samo-stranica.doc');
        $this->get('/vesti/'.$news->slug)->assertOk()->assertSee('statut-2025.doc');

        // Стара адреса обрисаног документа води на страницу са новим документима.
        $this->assertTrue($import->fresh()->importable->is($statute));
        $this->get('/wp-content/uploads/2026/02/samo-stranica.doc')->assertRedirect('/statut-skole');
    }

    public function test_running_again_refreshes_the_page_without_duplicates(): void
    {
        [$rules] = $this->pages();

        $this->artisan('gimza:dokumenta', ['folder' => $this->folder])->assertSuccessful();
        $this->makeFile('pravilnici-i-poslovnici-skole/2 Пословници/Пословник о раду Школског одбора (2026).pdf');
        $this->artisan('gimza:dokumenta', ['folder' => $this->folder])->assertSuccessful();

        $this->assertSame(2, $rules->articles()->count());
        $this->assertSame(5, File::count());
        $this->assertSame(['Пословник о раду Савета родитеља (2024)', 'Пословник о раду Школског одбора (2026)'], $rules->articles()->get()[1]->files->pluck('title')->all());

        foreach (File::all() as $file) {
            Storage::disk('public')->assertExists($file->path);
        }
    }

    public function test_a_folder_without_known_pages_is_rejected(): void
    {
        $this->artisan('gimza:dokumenta', ['folder' => $this->folder])->assertFailed();
        $this->artisan('gimza:dokumenta', ['folder' => $this->folder.'/nema'])->assertFailed();
    }

    /**
     * @return array{0: Page, 1: Page}
     */
    protected function pages(): array
    {
        $documents = Page::query()->create(['title' => 'Документа', 'slug' => 'dokumenta', 'is_active' => true]);

        return [
            Page::query()->create(['title' => 'Правилници и пословници школе', 'slug' => 'pravilnici-i-poslovnici-skole', 'parent_id' => $documents->id, 'is_active' => true]),
            Page::query()->create(['title' => 'Статут школе', 'slug' => 'statut-skole', 'parent_id' => $documents->id, 'is_active' => true]),
        ];
    }

    protected function makeFile(string $path): void
    {
        $full = $this->folder.'/'.$path;
        @mkdir(dirname($full), 0777, true);
        file_put_contents($full, '%PDF-1.4 '.$path);
    }
}
