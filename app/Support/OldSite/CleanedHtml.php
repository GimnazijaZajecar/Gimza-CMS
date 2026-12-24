<?php

namespace App\Support\OldSite;

/**
 * Очишћен текст вести и слика која је из текста узета за насловну.
 */
final readonly class CleanedHtml
{
    /**
     * @param  array<int, string>  $coverSources  адресе насловне слике, од најбоље
     */
    public function __construct(
        public string $html,
        public array $coverSources = [],
    ) {}

    /**
     * Да ли у тексту има нечег за читање (речи, слика или табела).
     */
    public function isEmpty(): bool
    {
        $text = preg_replace('/[\s\x{00A0}\x{200B}]+/u', '', html_entity_decode(strip_tags($this->html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        return $text === '' && ! preg_match('/<(img|table|iframe)\b/i', $this->html);
    }
}
