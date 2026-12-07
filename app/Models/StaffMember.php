<?php

namespace App\Models;

use App\Enums\StaffGroup;
use App\Models\Concerns\DeletesStoredFiles;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

/**
 * Члан колектива на сајту (страница „Колектив“). Није налог за панел:
 * налоге имају само они који уређују сајт или заказују провере.
 */
class StaffMember extends Model
{
    use DeletesStoredFiles;

    protected $fillable = [
        'first_name',
        'last_name',
        'title',
        'group',
        'department',
        'photo',
        'order',
        'is_active',
    ];

    /** @var array<string> */
    protected array $storedFiles = ['photo'];

    protected function casts(): array
    {
        return [
            'group' => StaffGroup::class,
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Стручно веће важи само за наставнике.
        static::saving(function (StaffMember $member): void {
            if ($member->group !== StaffGroup::Nastavnici) {
                $member->department = null;
            }
        });
    }

    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class);
    }

    public function scopeVisible(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    public function getInitialsAttribute(): string
    {
        return mb_strtoupper(mb_substr($this->first_name, 0, 1).mb_substr($this->last_name, 0, 1));
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo ? Storage::disk('public')->url($this->photo) : null;
    }
}
