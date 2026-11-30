<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * Заједничке помоћне методе за контролере јавног сајта.
 */
abstract class SiteController extends Controller
{
    /**
     * Администратор види и оно што још није објављено (нацрт, искључена страница),
     * да би могао да провери како ће изгледати на сајту.
     */
    protected function canPreview(Request $request): bool
    {
        return (bool) $request->user()?->isAdmin();
    }

    /**
     * Текст из адресе (?pretraga=...), без размака на крајевима. Низови се занемарују.
     */
    protected function queryText(Request $request, string $key): string
    {
        $value = $request->query($key);

        return is_string($value) ? trim($value) : '';
    }

    protected function queryId(Request $request, string $key): ?int
    {
        $value = filter_var($request->query($key), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $value === false ? null : $value;
    }
}
