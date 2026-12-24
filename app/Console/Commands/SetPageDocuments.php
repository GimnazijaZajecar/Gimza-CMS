<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\Page;
use App\Models\User;
use App\Support\PageDocuments;
use App\Support\Srpski;
use Illuminate\Console\Command;
use Throwable;

/**
 * php artisan gimza:dokumenta — документа на страницама из фолдера (види App\Support\PageDocuments).
 *
 *   storage/app/dokumenta-skole/
 *     statut-skole/                      ← адреса странице
 *       Статут Гимназије Зајечар (2025).pdf
 *     pravilnici-i-poslovnici-skole/
 *       1 Правилници/                    ← одељак на страници
 *       2 Пословници/
 */
class SetPageDocuments extends Command
{
    protected $signature = 'gimza:dokumenta
        {folder=storage/app/dokumenta-skole : Фолдер у коме је по један фолдер за сваку страницу (назив фолдера = адреса странице)}
        {--force : Не питај за потврду кад је база на серверу}';

    protected $description = 'Поставља документа на странице сајта из фолдера (нпр. статут и правилници које пошаље школа)';

    public function handle(): int
    {
        $root = (string) $this->argument('folder');
        $root = rtrim(str_starts_with($root, '/') ? $root : base_path($root), '/');

        if (! is_dir($root)) {
            $this->error("Нема фолдера {$root}.");

            return self::FAILURE;
        }

        $folders = array_values(array_filter(
            array_map(fn (string $name): string => "{$root}/{$name}", array_diff(scandir($root) ?: [], ['.', '..'])),
            fn (string $path): bool => is_dir($path) && ! str_starts_with(basename($path), '.'),
        ));
        sort($folders);

        $pages = [];

        foreach ($folders as $folder) {
            $page = Page::query()->where('slug', basename($folder))->first();

            if ($page === null) {
                $this->warn('Нема странице /'.basename($folder).' (прво покрените php artisan gimza:uvoz). Тај фолдер се прескаче.');

                continue;
            }

            $pages[] = [$page, $folder];
        }

        if ($pages === []) {
            $this->error("У фолдеру {$root} нема фолдера са адресом неке странице (нпр. statut-skole).");

            return self::FAILURE;
        }

        $connection = (string) config('database.default');
        $this->info('Документа у базу „'.basename((string) config("database.connections.{$connection}.database"))."“ ({$connection}).");

        if ($this->laravel->isProduction() && ! $this->option('force')
            && ! $this->confirm('Ово је база на серверу. Текстови на тим страницама се замењују документима из фолдера. Да наставим?', true)) {
            return self::FAILURE;
        }

        // Документа се воде као да их је отпремио администратор.
        if ($admin = User::query()->where('role', UserRole::Admin)->orderBy('id')->first()) {
            auth()->setUser($admin);
        }

        foreach ($pages as [$page, $folder]) {
            try {
                $result = PageDocuments::sync($page, $folder);
            } catch (Throwable $exception) {
                $this->error("{$page->path}: {$exception->getMessage()}");

                return self::FAILURE;
            }

            $this->line(sprintf(
                '  %s: %s у %s',
                $page->path,
                Srpski::plural($result['documents'], 'документ', 'документа', 'докумената'),
                Srpski::plural($result['sections'], 'одељку', 'одељка', 'одељака'),
            ));
        }

        $this->line('Фајлови су у storage/app/public/dokumenta; на серверу треба да буду на истом месту.');

        return self::SUCCESS;
    }
}
