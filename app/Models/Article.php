<?php

namespace App\Models;

use App\Enums\ArticleStatus;
use App\Enums\ArticleType;
use App\Models\Concerns\DeletesStoredFiles;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\TracksEditors;
use App\Support\Srpski;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Article extends Model
{
    use DeletesStoredFiles;
    use HasSlug;
    use TracksEditors;

    protected $fillable = [
        'title',
        'slug',
        'description',
        'type',
        'status',
        'category_id',
        'image',
        'is_featured',
        'event_date',
        'event_location',
        'external_url',
        'published_at',
        'created_by_id',
        'updated_by_id',
    ];

    /** @var array<string> */
    protected array $storedFiles = ['image'];

    protected function casts(): array
    {
        return [
            'type' => ArticleType::class,
            'status' => ArticleStatus::class,
            'is_featured' => 'boolean',
            'event_date' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Article $article): void {
            // Датум објаве се уписује сам, првог пута када чланак постане „Објављено“.
            if ($article->status === ArticleStatus::Objavljeno && $article->published_at === null) {
                $article->published_at = now();
            }

            // Поља која важе само за одређену врсту чланка.
            if ($article->type !== ArticleType::Dogadjaj) {
                $article->event_date = null;
                $article->event_location = null;
            }

            if ($article->type !== ArticleType::Projekat) {
                $article->external_url = null;
            }

            // Текст за претрагу на латиници и ћирилици (види Srpski::searchKey).
            $article->search_text = Srpski::searchKey("{$article->title} {$article->description} {$article->event_location}");
        });

        // Документ не постоји без чланка: брише се заједно са њим (и фајл са диска).
        static::deleting(function (Article $article): void {
            $article->files()->get()->each->delete();
        });
    }

    /**
     * Претрага по наслову и тексту: свака реч из упита мора да се нађе,
     * без обзира на писмо, велика слова и квачице.
     */
    public function scopeSearch(Builder $query, string $term): void
    {
        foreach (Srpski::searchWords($term) as $word) {
            $query->where('search_text', 'like', "%{$word}%");
        }
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Документа приложена уз чланак (приказују се на дну чланка).
     */
    public function files(): HasMany
    {
        return $this->hasMany(File::class)->orderBy('order')->orderBy('id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'article_tag')->withTimestamps();
    }

    public function pages(): BelongsToMany
    {
        return $this->belongsToMany(Page::class, 'article_page')
            ->withPivot('order')
            ->withTimestamps();
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('status', ArticleStatus::Objavljeno);
    }

    /**
     * Вести и успеси (списак на страници „Новости“).
     */
    public function scopeNews(Builder $query): void
    {
        $query->whereIn('type', [ArticleType::Vest, ArticleType::Uspeh]);
    }

    public function scopeLatestFirst(Builder $query): void
    {
        $query->orderByDesc('published_at')->orderByDesc('id');
    }

    public function isPublished(): bool
    {
        return $this->status === ArticleStatus::Objavljeno;
    }

    /**
     * Назив руте на којој се чланак приказује (зависи од врсте чланка).
     * Текст за страницу нема своју адресу, приказује се само на страници.
     */
    public function routeName(): ?string
    {
        return match ($this->type) {
            ArticleType::Dogadjaj => 'dogadjaji.show',
            ArticleType::Projekat => 'projekti.show',
            ArticleType::Tekst => null,
            default => 'vesti.show',
        };
    }

    /**
     * Адреса чланка на сајту. Текст за страницу води на прву страницу на којој је изабран.
     */
    public function getUrlAttribute(): ?string
    {
        if ($routeName = $this->routeName()) {
            return route($routeName, $this->slug);
        }

        $page = $this->pages()->orderByDesc('pages.is_active')->orderBy('pages.id')->first();

        return $page ? url($page->path) : null;
    }

    /**
     * Кратак опис за спискове: почетак текста без HTML ознака.
     */
    public function getExcerptAttribute(): string
    {
        $html = preg_replace('/<\/(p|li|h2|h3|blockquote)>|<br\s*\/?>/i', ' ', (string) $this->description);
        $text = preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        return Str::limit(trim($text), 180, '…', preserveWords: true);
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? Storage::disk('public')->url($this->image) : null;
    }
}
