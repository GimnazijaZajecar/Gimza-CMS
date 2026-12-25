<?php

namespace App\Support;

use App\Enums\ArticleStatus;
use App\Enums\ArticleType;
use App\Models\Article;
use App\Models\File;
use App\Models\Import;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\PageArticle;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Normalizer;
use RuntimeException;

/**
 * Документа странице из фолдера (нпр. статут и правилници које пошаље школа).
 *
 * Фајлови из фолдера странице иду у један одељак са насловом странице, а сваки
 * подфолдер је посебан одељак („1 Правилници“, „2 Пословници“: број на почетку
 * одређује редослед и не види се на сајту). Назив фајла без екстензије је назив
 * документа на сајту, нпр. „Правилник о испитима (2024).pdf“.
 *
 * Документа из фолдера замењују текстове странице (и оне пренете са старог сајта),
 * па поновно покретање са измењеним фолдером само освежи страницу.
 */
class PageDocuments
{
    public const EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'pps', 'ppsx', 'odt', 'ods', 'odp', 'rtf', 'txt', 'csv', 'zip', 'rar'];

    /**
     * @return array{sections: int, documents: int}
     */
    public static function sync(Page $page, string $folder): array
    {
        $sections = static::sections($folder, $page->title);

        if ($sections === []) {
            throw new RuntimeException("У фолдеру {$folder} нема докумената.");
        }

        // Текстови само ове странице (сажеци и текстови пренети са старог сајта).
        $old = $page->articles()->where('type', ArticleType::Tekst)->withCount('pages')->get()
            ->filter(fn (Article $article): bool => $article->pages_count === 1);
        $oldIds = $old->modelKeys();
        $oldFiles = [...File::query()->whereIn('article_id', $oldIds)->pluck('path')->all(), ...$old->pluck('image')->filter()->all()];
        $newFiles = [];
        $documents = 0;

        DB::transaction(function () use ($page, $sections, $oldIds, &$newFiles, &$documents): void {
            File::query()->whereIn('article_id', $oldIds)->delete();
            DB::table('article_tag')->whereIn('article_id', $oldIds)->delete();
            PageArticle::query()->whereIn('article_id', $oldIds)->delete();
            Import::query()->where('importable_type', (new Article)->getMorphClass())->whereIn('importable_id', $oldIds)->delete();
            Article::query()->whereKey($oldIds)->delete();

            // Одељци са документима иду пре осталих чланака на страници.
            PageArticle::query()->where('page_id', $page->id)->increment('order', count($sections));

            foreach ($sections as $index => $section) {
                $text = Article::query()->create([
                    'title' => Str::limit($section['title'], 250, ''),
                    'description' => '',
                    'type' => ArticleType::Tekst,
                    'status' => ArticleStatus::Objavljeno,
                    'published_at' => now(),
                ]);

                PageArticle::query()->create(['page_id' => $page->id, 'article_id' => $text->id, 'order' => $index]);

                // Пренос са старог сајта не дира страницу чија су документа из фолдера.
                Import::query()->create([
                    'source' => Import::FOLDER,
                    'source_key' => sha1($page->id.'|'.$text->id),
                    'importable_type' => $text->getMorphClass(),
                    'importable_id' => $text->id,
                ]);

                foreach ($section['files'] as $order => $file) {
                    $title = static::label(pathinfo($file, PATHINFO_FILENAME));
                    $path = static::freePath("dokumenta/{$page->slug}", Slug::make($title) ?: 'dokument', strtolower(pathinfo($file, PATHINFO_EXTENSION)), $newFiles);

                    $stream = fopen($file, 'r');
                    Storage::disk('public')->put($path, $stream);

                    if (is_resource($stream)) {
                        fclose($stream);
                    }

                    $newFiles[] = $path;

                    File::query()->create([
                        'article_id' => $text->id,
                        'title' => Str::limit($title, 250, ''),
                        'path' => $path,
                        'order' => $order + 1,
                        'is_active' => true,
                    ]);

                    $documents++;
                }
            }
        });

        // Фајлови старих докумената се бришу тек кад је све уписано, и само ако их не користи
        // нешто друго (нпр. вест о новом статуту води на исти фајл). Стара адреса обрисаног
        // документа са старог сајта води на ову страницу.
        foreach (array_diff($oldFiles, $newFiles) as $path) {
            if (static::isUsed($path)) {
                continue;
            }

            Storage::disk('public')->delete($path);

            Import::query()->where('source', Import::FILE)->where('path', $path)
                ->update(['importable_type' => $page->getMorphClass(), 'importable_id' => $page->id]);
        }

        return ['sections' => count($sections), 'documents' => $documents];
    }

    /**
     * Да ли фајл користи неки документ, насловна слика, текст или ставка менија.
     */
    public static function isUsed(string $path): bool
    {
        return File::query()->where('path', $path)->exists()
            || Article::query()->where('image', $path)->exists()
            || Article::query()->where('description', 'like', '%/storage/'.$path.'%')->exists()
            || MenuItem::query()->where('url', 'like', '%/storage/'.$path.'%')->exists();
    }

    /**
     * Да ли су документа странице постављена из фолдера.
     */
    public static function managesPage(Page $page): bool
    {
        return Import::query()
            ->where('source', Import::FOLDER)
            ->where('importable_type', (new Article)->getMorphClass())
            ->whereIn('importable_id', PageArticle::query()->where('page_id', $page->id)->select('article_id'))
            ->exists();
    }

    /**
     * @return array<int, array{title: string, files: array<int, string>}>
     */
    public static function sections(string $folder, string $pageTitle): array
    {
        $sections = [];

        if (($files = static::files($folder)) !== []) {
            $sections[] = ['title' => $pageTitle, 'files' => $files];
        }

        $subfolders = array_filter(static::entries($folder), 'is_dir');
        usort($subfolders, fn (string $a, string $b): int => strnatcasecmp(basename($a), basename($b)));

        foreach ($subfolders as $subfolder) {
            if (($files = static::files($subfolder)) !== []) {
                $sections[] = ['title' => static::label(basename($subfolder)), 'files' => $files];
            }
        }

        return $sections;
    }

    /**
     * Документа у фолдеру, по броју на почетку назива па по азбуци.
     *
     * @return array<int, string>
     */
    protected static function files(string $folder): array
    {
        $files = array_filter(static::entries($folder), fn (string $path): bool => is_file($path)
            && in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), self::EXTENSIONS, true));

        usort($files, fn (string $a, string $b): int => strcmp(static::orderKey(basename($a)), static::orderKey(basename($b))));

        return $files;
    }

    /**
     * @return array<int, string>
     */
    protected static function entries(string $folder): array
    {
        $names = is_dir($folder) ? (scandir($folder) ?: []) : [];

        return array_values(array_map(
            fn (string $name): string => rtrim($folder, '/').'/'.$name,
            array_filter($names, fn (string $name): bool => ! str_starts_with($name, '.')),
        ));
    }

    /**
     * Назив без броја за редослед: „1 Правилници“ → „Правилници“.
     */
    public static function label(string $name): string
    {
        if (class_exists(Normalizer::class)) {
            $name = (string) Normalizer::normalize($name, Normalizer::FORM_C);
        }

        return trim((string) preg_replace('/^\d+[\s._)\-]+/u', '', trim($name)));
    }

    protected static function orderKey(string $name): string
    {
        $number = preg_match('/^(\d+)[\s._)\-]/u', $name, $match) ? (int) $match[1] : 999999;

        return sprintf('%06d', $number).Srpski::sortKey(static::label(pathinfo($name, PATHINFO_FILENAME)));
    }

    /**
     * @param  array<int, string>  $taken
     */
    protected static function freePath(string $directory, string $name, string $extension, array $taken): string
    {
        $path = "{$directory}/{$name}.{$extension}";
        $counter = 2;

        while (in_array($path, $taken, true)) {
            $path = "{$directory}/{$name}-{$counter}.{$extension}";
            $counter++;
        }

        return $path;
    }
}
