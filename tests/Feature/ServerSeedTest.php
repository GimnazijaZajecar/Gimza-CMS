<?php

namespace Tests\Feature;

use App\Enums\ArticleStatus;
use App\Enums\ArticleType;
use App\Enums\UserRole;
use App\Models\Article;
use App\Models\Page;
use App\Models\SchoolClass;
use App\Models\StaffMember;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

/**
 * Попуњавање базе на серверу (APP_ENV=production): само администратор,
 * без пробних налога за запослене са заједничком лозинком, и без измишљеног
 * садржаја (сажеци вести, тагови, белешке за уреднике) — то доноси gimza:uvoz.
 */
class ServerSeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeding_on_the_server_creates_only_the_admin_account(): void
    {
        $this->app['env'] = 'production';
        config(['gimza.admin.password' => 'jaka-lozinka-za-server']);

        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

        $this->assertSame(1, User::count());
        $this->assertSame(UserRole::Admin, User::first()->role);
        $this->assertSame(16, SchoolClass::count());
        $this->assertGreaterThan(0, StaffMember::count());
    }

    public function test_seeding_on_the_server_has_no_news_summaries_invented_tags_or_editor_notes(): void
    {
        $this->app['env'] = 'production';
        config(['gimza.admin.password' => 'jaka-lozinka-za-server']);

        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

        $this->assertSame(0, Article::query()->news()->count());
        $this->assertSame(0, Tag::count());
        $this->assertSame(0, Article::query()->where('status', ArticleStatus::Nacrt)->count());

        // Структура сајта и пројекти остају; странице чекају текст са старог сајта.
        $this->assertSame(4, Article::query()->where('type', ArticleType::Projekat)->count());
        $this->assertTrue(Page::query()->where('slug', 'istorija-gimnazije')->exists());
        $this->assertTrue(Page::query()->where('slug', 'vreme-prijema-roditelja')->firstOrFail()->articles()->exists());
    }

    public function test_seeding_on_the_server_is_all_or_nothing(): void
    {
        $this->app['env'] = 'production';
        config(['gimza.admin.password' => 'jaka-lozinka-za-server']);

        // Веза са базом на серверу пукне усред попуњавања, кад су налог и одељења већ уписани.
        Page::creating(function (): void {
            throw new RuntimeException('Веза са базом је пукла.');
        });

        try {
            $this->artisan('db:seed', ['--force' => true])->run();
            $this->fail('Seeder је требало да стане.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Веза са базом је пукла.', $exception->getMessage());
        }

        // Ништа није остало уписано, па се команда само покрене поново.
        $this->assertSame(0, User::count());
        $this->assertSame(0, SchoolClass::count());
        $this->assertSame(0, StaffMember::count());
    }

    public function test_seeding_on_the_server_requires_an_admin_password(): void
    {
        $this->app['env'] = 'production';
        config(['gimza.admin.password' => null]);

        $this->expectException(RuntimeException::class);

        $this->artisan('db:seed', ['--force' => true])->run();
    }
}
