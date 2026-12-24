<?php

namespace App\Models;

use App\Support\OldSite\OldUrls;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Запис о ставци пренетој са старог сајта (види App\Support\OldSite\Importer).
 */
class Import extends Model
{
    public const POST = 'post';

    public const PAGE = 'page';

    /** Текст странице (чланак врсте „Текст за страницу“) пренет са старе странице. */
    public const PAGE_TEXT = 'page-text';

    public const CATEGORY = 'category';

    public const TAG = 'tag';

    public const FILE = 'file';

    /** Одељак са документима странице постављен из фолдера (php artisan gimza:dokumenta). */
    public const FOLDER = 'folder';

    protected $fillable = [
        'source',
        'source_key',
        'importable_type',
        'importable_id',
        'source_url',
        'source_path',
        'path',
    ];

    public function importable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Стара адреса без домена и косих црта, декодирана: „istorija-gimnazije“, „о-нама“.
     */
    public static function pathOf(?string $url): ?string
    {
        if (blank($url)) {
            return null;
        }

        $path = trim(rawurldecode(OldUrls::part($url, PHP_URL_PATH)), '/');

        return $path === '' ? null : mb_strtolower($path);
    }
}
