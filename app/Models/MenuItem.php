<?php

namespace App\Models;

use App\Enums\MenuLocation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class MenuItem extends Model
{
    protected $fillable = [
        'menu',
        'label',
        'icon',
        'note',
        'page_id',
        'url',
        'parent_id',
        'order',
        'is_external',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'menu' => MenuLocation::class,
            'is_external' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Ставка води или на страницу или на линк, никад на оба.
        static::saving(function (MenuItem $item): void {
            if ($item->page_id) {
                $item->url = null;
                $item->is_external = false;
            }
        });

        // Када се ставка премести у други мени (нпр. „Документа“ у подножје), подставке иду са њом.
        static::saved(function (MenuItem $item): void {
            if ($item->wasChanged('menu')) {
                $item->children()->update(['menu' => $item->menu]);
            }
        });
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(MenuItem::class, 'parent_id')->orderBy('order');
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    public function scopeInMenu(Builder $query, MenuLocation $menu): void
    {
        $query->where('menu', $menu);
    }

    /**
     * Адреса на коју ставка води: страница из CMS-а или унет линк.
     */
    public function getHrefAttribute(): ?string
    {
        return $this->page ? $this->page->path : $this->url;
    }

    /**
     * Видљиве ставке једног менија са подставкама, поређане за приказ на сајту.
     *
     * @return Collection<int, MenuItem>
     */
    public static function tree(MenuLocation $menu): Collection
    {
        return static::query()
            ->inMenu($menu)
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->with(['page', 'children' => fn ($query) => $query->where('is_active', true)->with('page')])
            ->orderBy('order')
            ->get()
            ->each(fn (MenuItem $item) => $item->setRelation('children', $item->children->filter->isVisible()->values()))
            ->filter(fn (MenuItem $item): bool => $item->isVisible())
            ->values();
    }

    /**
     * Ставка која води на искључену страницу не приказује се на сајту.
     * Ставка без линка само отвара подмени, па се види док има видљивих подставки.
     */
    public function isVisible(): bool
    {
        if ($this->page_id) {
            return (bool) $this->page?->is_active;
        }

        if (filled($this->url)) {
            return true;
        }

        return $this->relationLoaded('children') && $this->children->isNotEmpty();
    }

    /**
     * Ставка нема свој линк, само отвара подмени.
     */
    public function isSubmenuOnly(): bool
    {
        return blank($this->page_id) && blank($this->url);
    }

    public function opensInNewTab(): bool
    {
        return $this->is_external && ! $this->page_id;
    }

    /**
     * Да ли ставка води на страницу коју посетилац управо гледа.
     */
    public function isCurrent(): bool
    {
        $href = $this->href;

        if (blank($href) || ! str_starts_with($href, '/') || $this->opensInNewTab()) {
            return false;
        }

        $target = rtrim(parse_url($href, PHP_URL_PATH) ?: '/', '/') ?: '/';
        $path = request()->path() === '/' ? '/' : '/'.request()->path();

        $pathMatches = $target === '/'
            ? $path === '/'
            : ($path === $target || str_starts_with($path, $target.'/'));

        // Линк са упитом (нпр. /vesti?vrsta=uspeh) важи само ако се и упит поклапа.
        parse_str((string) parse_url($href, PHP_URL_QUERY), $query);

        return $pathMatches && collect($query)->every(fn ($value, $key): bool => request()->query($key) === $value);
    }

    public function hasCurrentChild(): bool
    {
        return $this->children->contains(fn (MenuItem $child): bool => $child->isCurrent());
    }
}
