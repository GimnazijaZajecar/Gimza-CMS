<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Претраживачи (Google) индексирају само сајт на школској адреси (gimza.edu.rs), а пробни
 * сајт на другој адреси (нпр. gimnazija.gagarintech.com) не, да се у претрази не појави копија.
 */
class SearchEngines
{
    public static function indexable(Request $request): bool
    {
        $host = fn (string $value): string => (string) preg_replace('/^www\./', '', strtolower($value));

        return $host($request->getHost()) === $host((string) config('gimza.public_host'));
    }
}
