<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\OldSite\Importer;
use App\Support\OldSite\WordPress;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * php artisan gimza:uvoz — пренос садржаја са старог сајта у CMS (види App\Support\OldSite\Importer).
 */
class ImportOldSite extends Command
{
    protected $signature = 'gimza:uvoz
        {--adresa= : Адреса старог сајта (подразумевано OLD_SITE_URL из .env, тј. https://www.gimza.edu.rs)}
        {--od= : Само вести објављене од тог датума, нпр. 2024-09-01}
        {--limit= : Највише толико нових вести, за пробу}
        {--bez-fajlova : Без преузимања слика и докумената (остају линкови на стари сајт)}
        {--osvezi : Поново пренеси и вести и странице које су већ пренете}
        {--force : Не питај за потврду кад је база на серверу}';

    protected $description = 'Преноси вести, странице, слике и документа са старог сајта (WordPress) у CMS';

    public function handle(): int
    {
        // Текст са старог сајта се чисти новим HTML парсером из PHP 8.4.
        if (PHP_VERSION_ID < 80400) {
            $this->error('Пренос захтева PHP 8.4 или новији (сада је '.PHP_VERSION.'). У Herd-у: PHP → 8.4.');

            return self::FAILURE;
        }

        // Велике фотографије са телефона се смањују у меморији.
        @ini_set('memory_limit', '1G');
        @set_time_limit(0);

        $address = rtrim((string) ($this->option('adresa') ?: config('gimza.old_site')), '/');
        $after = $this->option('od');
        $limit = $this->option('limit');

        if (! preg_match('~^https?://[^/]+~i', $address)) {
            $this->error('Адреса старог сајта мора да почиње са http:// или https://.');

            return self::INVALID;
        }

        if ($after !== null) {
            try {
                $after = Carbon::parse($after)->startOfDay()->format('Y-m-d\TH:i:s');
            } catch (Throwable) {
                $this->error('Датум у --od није исправан. Пример: --od=2024-09-01');

                return self::INVALID;
            }
        }

        if ($limit !== null && (! ctype_digit((string) $limit) || (int) $limit < 1)) {
            $this->error('--limit мора бити број већи од нуле, нпр. --limit=20');

            return self::INVALID;
        }

        $connection = (string) config('database.default');
        $database = (string) config("database.connections.{$connection}.database");
        $this->info("Пренос са {$address} у базу „".basename($database)."“ ({$connection}).");

        if ($this->laravel->isProduction() && ! $this->option('force')
            && ! $this->confirm('Ово је база на серверу. Да почнем пренос?', true)) {
            return self::FAILURE;
        }

        if (! $this->option('bez-fajlova') && ! file_exists(public_path('storage'))) {
            $this->warn('Нема везе public/storage. Покрените php artisan storage:link, иначе се слике неће видети на сајту.');
        }

        // Пренете вести се воде као да их је унео администратор (поље „Направио“ у панелу).
        if ($admin = User::query()->where('role', UserRole::Admin)->orderBy('id')->first()) {
            auth()->setUser($admin);
        }

        $importer = new Importer(
            new WordPress($address),
            files: ! $this->option('bez-fajlova'),
            limit: $limit !== null ? (int) $limit : null,
            after: $after,
            refresh: (bool) $this->option('osvezi'),
            log: function (string $message, string $level = 'info'): void {
                match ($level) {
                    'warn' => $this->warn('  '.$message),
                    'line' => $this->line('  '.$message),
                    default => $this->info($message),
                };
            },
        );

        try {
            $stats = $importer->run();
        } catch (Throwable $exception) {
            $this->newLine();
            $this->error('Пренос је прекинут: '.$exception->getMessage());
            $this->line('Покрените команду поново. Оно што је већ пренето се не преузима опет.');

            return self::FAILURE;
        }

        $this->newLine();
        $this->table(['Пренето', 'Број'], array_filter([
            ['Нове вести', $stats['posts']],
            ['Вести пренете раније', $stats['posts_existing']],
            $this->option('osvezi') ? ['Освежене вести', $stats['posts_updated']] : null,
            ['Прескочене рекламе и објаве на страном језику', $stats['spam']],
            ['Нове странице', $stats['pages']],
            ['Странице пренете раније', $stats['pages_existing']],
            $this->option('osvezi') ? ['Освежене странице', $stats['pages_updated']] : null,
            ['Странице које се не преносе', $stats['pages_skipped']],
            ['Слике', $stats['images']],
            ['Документа', $stats['documents']],
            ['Слике и документа којих нема ни на старом сајту', $stats['missing']],
            ['Нове категорије', $stats['categories']],
            ['Нови тагови', $stats['tags']],
            ['Сажеци замењени правим текстом', $stats['replaced_texts']],
            ['Вести додате на странице', $stats['page_articles']],
            ['Текстови са исправљеним линковима', $stats['links']],
            ['Ставке менија', $stats['menu']],
            ['Грешке', $stats['errors']],
        ]));

        if ($stats['spam'] > 0 && $stats['skipped_file'] !== '') {
            $this->line('Списак прескочених објава (за проверу): '.str_replace(base_path().DIRECTORY_SEPARATOR, '', (string) $stats['skipped_file']));
        }

        if ($stats['errors'] > 0) {
            $this->warn('Неке ставке нису пренете (поруке су изнад). Поновно покретање покушава само њих.');
        }

        return self::SUCCESS;
    }
}
