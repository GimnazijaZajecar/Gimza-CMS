<?php

namespace App\Support\OldSite;

use App\Models\Import;
use Closure;
use Dom\Comment;
use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;
use Dom\Text;

/**
 * Чисти текст вести и страница са старог сајта пре уноса у CMS:
 *  - слике и документа са старог сајта се преузимају и линкови воде на нове фајлове,
 *  - документ који је сам у реду иде у списак докумената на дну чланка,
 *  - уметнути видео (YouTube...) постаје линк, јер уређивач не приказује уметнуте прозоре,
 *  - уклањају се стилови, класе, дугмад за дељење, скривени делови и линкови на казина,
 *  - наслови h1 постају h2, а h4–h6 постају h3 (наслов чланка је већ h1),
 *  - слике које су биле у истом пасусу са текстом добијају свој пасус (галерија на сајту).
 */
class HtmlCleaner
{
    public const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'];

    public const DOCUMENT_EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'pps', 'ppsx', 'odt', 'ods', 'odp', 'rtf', 'txt', 'csv', 'zip', 'rar'];

    /**
     * Реклама за коцкање коју је нападач убацио на стари сајт, на више језика
     * (casinospellen, kazinolarda, kasynach, καζίνο, казино, gokken, bukmacher…).
     */
    public const GAMBLING = '/(casin|kasino|kazino|kaszin|kasyn|καζίνο|казино|(?<!\p{L})(?:kasin|kazin|казин)|kladionic|кладиониц|kla(?:đ|dj)enj|клађењ|ig(?:ar|r)\p{L}*\s+na\s+sre[ćc]|иг(?:ар|р)\p{L}*\s+на\s+срећ|kockarnic|коцкарниц|bez\s+depozit|без\s+депозит|besplatn\p{L}*\s+(?:spin|vrtnj|okretaj)|gambl|gokken|wettanbieter|sportwett|weddenschap|bukmacher|bookmaker|sportsbook|scommess|apuest|sázk|qimor|kumarhane|kumar\s+oyn|jackpot|roulette|poker|blackjack|plinko|mostbet|1xbet|1win|pin[\s-]?up|pinco|betgaranti|betpark|betonred|spinbetter|spinmama|spingranny|spinanga|vulkan\s*spiele|lamabet|fezbet|wonaco|slotexo|slotshub|rainbet|free\s+spins|no\s+deposit|deposit\s+bonus|wager|(?<!\p{L})(?:slots?|betting)(?!\p{L}))/iu';

    /** Атрибути који остају (остали се бришу). */
    protected const KEEP_ATTRIBUTES = [
        'a' => ['href'],
        'img' => ['src', 'alt'],
        'td' => ['colspan', 'rowspan'],
        'th' => ['colspan', 'rowspan'],
        'ol' => ['start'],
    ];

    /** Остаци додатака за WordPress и обрасци, који се не преносе. */
    protected const REMOVE = 'script, style, noscript, template, form, input, button, select, textarea, link, meta, object, embed, svg, canvas, map, colgroup, '
        .'.sharedaddy, .sd-sharing-enabled, .jp-relatedposts, .wpcnt, .addtoany_share_save_container, .wp-block-buttons, .screen-reader-text';

    protected const UNWRAP = 'span, font, center, div, section, article, header, footer, aside, main, figure, dl, dt, dd, nobr, label, abbr, o\\:p';

    /** Блокови у тексту; све између њих иде у пасус. */
    protected const BLOCKS = ['p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'blockquote', 'table', 'hr', 'pre'];

    /** Где документ може да буде „сам у реду“ (у ћелији табеле линк остаје). */
    protected const DOCUMENT_BLOCKS = 'p, li, div, h1, h2, h3, h4, h5, h6, blockquote, center, section, article';

    /**
     * @param  Closure(array<int, string>): ?string  $storeImage  чува слику (адресе од најбоље), враћа нову адресу; '' ако је нема ни на старом сајту
     * @param  Closure(string, string, bool): (array{url: string, listed: bool}|null)  $storeDocument  чува документ (адреса, назив, сам у реду); listed: иде у списак на дну чланка; url '' ако га нема ни на старом сајту
     */
    public function __construct(
        protected WordPress $site,
        protected Closure $storeImage,
        protected Closure $storeDocument,
    ) {}

    /**
     * @param  bool  $takeCover  прва слика из текста постаје насловна (и уклања се из текста)
     * @param  string|null  $coverUrl  насловна слика са старог сајта: ако је има и у тексту, уклања се одатле
     */
    public function clean(string $html, bool $takeCover = false, ?string $coverUrl = null): CleanedHtml
    {
        // Кратки кодови додатака који више не раде, нпр. [rumbletalk-chat] или [su_spoiler title="..."].
        $html = (string) preg_replace('~\[/?[a-z][a-z0-9_\-]*(?:\s[^\]]*)?\]~', '', $html);

        if (trim($html) === '') {
            return new CleanedHtml('', $coverUrl ? [$coverUrl] : []);
        }

        $document = $this->parse($html);
        $body = $document->body;

        $this->removeJunk($body);
        $this->replaceFrames($document, $body);
        $coverSources = $this->takeCover($body, $takeCover, $coverUrl);
        $this->handleImages($body);
        $this->handleLinks($body);
        $this->renameElements($document, $body);
        $this->unwrap($body, self::UNWRAP);
        $this->stripAttributes($body);
        $this->separateImages($document, $body);
        $this->removeEmpty($body);
        $this->trimBreaks($body);

        return new CleanedHtml(trim((string) preg_replace('/>\s*\n\s*</', ">\n<", $body->innerHTML)), $coverSources);
    }

    /**
     * Други пролаз, кад је све пренето: линкови на старе вести и странице воде на нове.
     * Враћа нов текст, или null ако ниједан линк није промењен.
     *
     * @param  Closure(string): ?string  $resolve
     */
    public function rewriteLinks(string $html, Closure $resolve): ?string
    {
        if (! str_contains($html, '<a') && ! str_contains($html, '<img')) {
            return null;
        }

        $document = $this->parse($html);
        $changed = false;

        foreach ($this->select($document->body, 'a[href], img[src]') as $element) {
            $attribute = $element->localName === 'a' ? 'href' : 'src';
            $url = html_entity_decode(trim((string) $element->getAttribute($attribute)));

            if (! $this->site->isOwnUrl($url)) {
                continue;
            }

            $new = $resolve($url);

            if ($new !== null && $new !== $url) {
                $element->setAttribute($attribute, $new);
                $changed = true;
            }
        }

        return $changed ? trim($document->body->innerHTML) : null;
    }

    /**
     * Нормализована путања слике, иста за све величине: …/slika-300x225.jpg и …/slika.jpg.
     */
    public static function imageKey(string $url): string
    {
        return (string) preg_replace('~-(\d+x\d+|scaled|e\d{10,})(\.[a-z0-9]+)$~i', '$2', Import::pathOf($url) ?? '');
    }

    /**
     * Адресе слике, од најбоље: највећа понуђена величина до 2048 px, па оригинал, па она из текста.
     *
     * @return array<int, string>
     */
    public function imageSources(Element $image): array
    {
        $sources = [];
        $sizes = [];

        foreach (explode(',', (string) $image->getAttribute('srcset')) as $candidate) {
            if (preg_match('~^\s*(\S+)\s+(\d+)w~', $candidate, $match)) {
                $sizes[(int) $match[2]] = $match[1];
            }
        }

        $fitting = array_filter($sizes, fn (int $width): bool => $width <= 2048, ARRAY_FILTER_USE_KEY);

        if ($fitting !== []) {
            ksort($fitting);
            $sources[] = end($fitting);
        }

        foreach (['data-large-file', 'data-orig-file', 'data-lazy-src', 'data-src', 'src'] as $attribute) {
            $value = trim(html_entity_decode((string) $image->getAttribute($attribute)));

            if ($value === '' || str_starts_with($value, 'data:')) {
                continue;
            }

            // Мала верзија из текста (slika-300x225.jpg): прво се покушава оригинал.
            if ($attribute === 'src') {
                $original = (string) preg_replace('~-\d+x\d+(\.[a-z0-9]+)$~i', '$1', $value);

                if ($original !== $value) {
                    $sources[] = $original;
                }
            }

            $sources[] = $value;
        }

        $sources = array_map(fn (string $url): string => $this->site->absolute($url), $sources);

        return array_values(array_unique(array_filter($sources)));
    }

    /**
     * Елементи по CSS селектору, сваки једном (querySelectorAll враћа исти елемент
     * више пута ако одговара за више селектора из списка).
     *
     * @return array<int, Element>
     */
    protected function select(Element $root, string $selector): array
    {
        $elements = [];

        foreach ($root->querySelectorAll($selector) as $element) {
            $elements[spl_object_id($element)] ??= $element;
        }

        return array_values($elements);
    }

    protected function parse(string $html): HTMLDocument
    {
        return HTMLDocument::createFromString('<!DOCTYPE html><html><body>'.$html.'</body></html>', LIBXML_NOERROR, 'UTF-8');
    }

    protected function removeJunk(Element $body): void
    {
        foreach ($this->select($body, self::REMOVE) as $element) {
            $element->remove();
        }

        // WordPress emoji приказује као слику: остаје сам знак.
        foreach ($this->select($body, 'img.emoji, img.wp-smiley, img[src*="/images/core/emoji/"]') as $image) {
            $image->replaceWith((string) $image->getAttribute('alt'));
        }

        // Скривени делови: нападачи на стари сајт убацују невидљиве линкове.
        foreach ($this->select($body, '[style], [hidden], [aria-hidden="true"]') as $element) {
            $style = (string) $element->getAttribute('style');

            if ($element->hasAttribute('hidden') || $element->getAttribute('aria-hidden') === 'true'
                || preg_match('/display\s*:\s*none|visibility\s*:\s*hidden|font-size\s*:\s*0(?![.\d])|(?:left|top)\s*:\s*-\d{3,}/i', $style)) {
                $element->remove();
            }
        }

        foreach ($this->select($body, '*') as $element) {
            foreach (iterator_to_array($element->childNodes) as $child) {
                if ($child instanceof Comment) {
                    $child->remove();
                }
            }
        }
    }

    /**
     * Уметнути садржај (YouTube, Vimeo, SlideShare, мапе, видео са старог сајта) постаје линк.
     */
    protected function replaceFrames(HTMLDocument $document, Element $body): void
    {
        foreach ($this->select($body, 'iframe, video, audio') as $frame) {
            $source = (string) ($frame->localName === 'iframe'
                ? $frame->getAttribute('src')
                : ($frame->getAttribute('src') ?: $frame->querySelector('source[src]')?->getAttribute('src') ?: $frame->querySelector('a[href]')?->getAttribute('href')));
            $source = $this->site->absolute(html_entity_decode(trim($source)));

            if (! preg_match('~^https?://~i', $source)) {
                $frame->remove();

                continue;
            }

            [$href, $label] = $this->frameLink($frame->localName, $source);

            $link = $document->createElement('a');
            $link->setAttribute('href', $href);
            $link->textContent = $label;

            if ($frame->parentElement?->localName === 'p') {
                $frame->replaceWith($link);
            } else {
                $paragraph = $document->createElement('p');
                $paragraph->append($link);
                $frame->replaceWith($paragraph);
            }
        }
    }

    /**
     * @return array{0: string, 1: string}
     */
    protected function frameLink(string $element, string $source): array
    {
        if (preg_match('~youtube(?:-nocookie)?\.com/embed/videoseries\?(?:.*&)?list=([\w-]+)~i', $source, $match)) {
            return ['https://www.youtube.com/playlist?list='.$match[1], 'Погледајте видео-снимке на YouTube-у'];
        }

        if (preg_match('~(?:youtube(?:-nocookie)?\.com/(?:embed|v)/|youtu\.be/)([\w-]{6,})~i', $source, $match)) {
            return ['https://www.youtube.com/watch?v='.$match[1], 'Погледајте видео на YouTube-у'];
        }

        if (preg_match('~player\.vimeo\.com/video/(\d+)~i', $source, $match)) {
            return ['https://vimeo.com/'.$match[1], 'Погледајте видео на Vimeo-у'];
        }

        if (preg_match('~facebook\.com/plugins/(?:video|post)\.php\?(?:.*&)?href=([^&]+)~i', $source, $match)) {
            return [rawurldecode($match[1]), 'Погледајте објаву на Facebook-у'];
        }

        $host = (string) preg_replace('/^www\./', '', strtolower(OldUrls::part($source, PHP_URL_HOST)));

        return match (true) {
            $element === 'video' => [$source, 'Погледајте видео'],
            $element === 'audio' => [$source, 'Послушајте снимак'],
            str_contains($host, 'google.') && str_contains($source, '/maps') => [$source, 'Погледајте мапу'],
            str_contains($host, 'slideshare') => [$source, 'Погледајте презентацију'],
            str_contains($host, 'docs.google.') || str_contains($host, 'drive.google.') => [$source, 'Отворите документ'],
            default => [$source, "Отворите садржај ({$host})"],
        };
    }

    /**
     * @return array<int, string>
     */
    protected function takeCover(Element $body, bool $takeCover, ?string $coverUrl): array
    {
        if ($coverUrl !== null) {
            $key = self::imageKey($coverUrl);

            foreach ($this->select($body, 'img') as $image) {
                if (in_array($key, array_map(self::imageKey(...), $this->imageSources($image)), true)) {
                    $this->removeImage($image);

                    break;
                }
            }

            return [$coverUrl];
        }

        if (! $takeCover) {
            return [];
        }

        foreach ($this->select($body, 'img') as $image) {
            $sources = $this->imageSources($image);

            if ($sources !== [] && $this->site->isOwnUrl($sources[0])) {
                $this->removeImage($image);

                return $sources;
            }
        }

        return [];
    }

    protected function removeImage(Element $image): void
    {
        $link = $image->parentElement;

        if ($link?->localName === 'a' && $this->isBlank($link->textContent) && count($this->select($link, 'img')) === 1) {
            $link->remove();

            return;
        }

        $image->remove();
    }

    protected function handleImages(Element $body): void
    {
        foreach ($this->select($body, 'img') as $image) {
            $sources = $this->imageSources($image);

            if ($sources === []) {
                $image->remove();

                continue;
            }

            // Ако слика не може да се преузме, остаје адреса из текста (она сигурно постоји).
            $written = trim(html_entity_decode((string) $image->getAttribute('src')));
            $source = $written !== '' && ! str_starts_with($written, 'data:') ? $this->site->absolute($written) : $sources[0];

            if ($this->site->isOwnUrl($sources[0])) {
                $stored = ($this->storeImage)($sources);

                // Слике нема ни на старом сајту (тамо је покварена): не преноси се.
                if ($stored === '') {
                    $this->removeImage($image);

                    continue;
                }

                $source = $stored ?? $source;
            }

            $image->setAttribute('src', $source);

            if (! $image->hasAttribute('alt')) {
                $image->setAttribute('alt', '');
            }
        }
    }

    protected function handleLinks(Element $body): void
    {
        foreach ($this->select($body, 'a') as $link) {
            if (! $link->isConnected) {
                continue;
            }

            $href = $this->site->absolute(html_entity_decode(trim((string) $link->getAttribute('href'))));

            // Сидро без адресе (<a name="...">) нема шта да отвори.
            if ($href === '' || str_starts_with(strtolower($href), 'javascript:')) {
                $this->unwrapElement($link);

                continue;
            }

            if (preg_match(self::GAMBLING, $href.' '.$link->textContent)) {
                $link->remove();

                continue;
            }

            $link->setAttribute('href', $href);

            if (! $this->site->isOwnUrl($href)) {
                continue;
            }

            $image = $link->querySelector('img');
            $extension = $this->extension($href);

            if (in_array($extension, self::DOCUMENT_EXTENSIONS, true)) {
                // Документ сам у реду иде у списак докумената на дну чланка; линк у реченици остаје.
                $alone = $image === null && $this->isListedAlone($link);
                $stored = ($this->storeDocument)($href, $this->linkTitle($link, $href), $alone);

                if ($stored === null) {
                    continue;
                }

                // Документа нема ни на старом сајту: остаје само текст линка.
                if ($stored['url'] === '') {
                    $this->unwrapElement($link);

                    continue;
                }

                if ($stored['listed']) {
                    $this->removeLink($link);
                } else {
                    $link->setAttribute('href', $stored['url']);
                }

                continue;
            }

            // Линк око слике води на већу верзију исте слике: сада на сачувану слику.
            if ($image !== null && $this->isBlank($link->textContent)) {
                $link->setAttribute('href', (string) $image->getAttribute('src'));

                continue;
            }

            if (in_array($extension, self::IMAGE_EXTENSIONS, true)) {
                $local = ($this->storeImage)([$href]);

                if ($local === '') {
                    $this->unwrapElement($link);
                } elseif ($local !== null) {
                    $link->setAttribute('href', $local);
                }
            }
        }
    }

    /**
     * Назив документа: текст линка, или назив фајла ако је текст „овде“, „PDF“ и сл.
     */
    protected function linkTitle(Element $link, string $href): string
    {
        $text = trim((string) preg_replace('/[\s\x{00A0}]+/u', ' ', (string) $link->textContent));
        // „Статут школе (PDF)“ → „Статут школе“: врста фајла се на сајту види поред назива.
        $text = trim((string) preg_replace('/\s*[(\[]\s*(pdf|docx?|xlsx?|pptx?|odt|ods|zip|rar)\b[^)\]]*[)\]]\s*$/iu', '', $text));

        if (mb_strlen($text) >= 3 && ! preg_match('/^(овде|ovde|линк|link|преузми\w*|preuzmi\w*|кликни\w*(\s+овде)?|klikni\w*(\s+ovde)?|pdf|docx?|xlsx?|документ|dokument|фајл|fajl)[.!:]?$/iu', $text)) {
            return $text;
        }

        $name = pathinfo(rawurldecode(OldUrls::part($href, PHP_URL_PATH)), PATHINFO_FILENAME);

        $name = trim((string) preg_replace('/[\s_\-]+/u', ' ', $name));

        return $name === '' ? 'Документ' : mb_strtoupper(mb_substr($name, 0, 1)).mb_substr($name, 1);
    }

    /**
     * Да ли је у реду (пасусу, ставци списка) само линк на документ, без другог текста.
     */
    protected function isListedAlone(Element $link): bool
    {
        // У табели линк остаје на свом месту.
        if ($link->closest('td, th') !== null) {
            return false;
        }

        $scope = $link->closest(self::DOCUMENT_BLOCKS) ?? $link->parentElement;

        if ($scope === null || $scope->localName === 'body') {
            return false;
        }

        if ($scope->querySelector('img') !== null) {
            return false;
        }

        $copy = $scope->cloneNode(true);

        foreach ($this->select($copy, 'a[href]') as $other) {
            $href = $this->site->absolute(html_entity_decode((string) $other->getAttribute('href')));

            if ($this->site->isOwnUrl($href) && in_array($this->extension($href), self::DOCUMENT_EXTENSIONS, true)) {
                $other->remove();
            }
        }

        $rest = preg_replace('/\b(pdf|docx?|xlsx?|pptx?|odt|ods|zip|rar|kb|mb|преузми\w*|preuzmi\w*)\b/iu', '', (string) $copy->textContent);

        return preg_replace('/[^\p{L}]+/u', '', (string) $rest) === '';
    }

    protected function removeLink(Element $link): void
    {
        $next = $link->nextSibling;
        $previous = $link->previousSibling;

        if ($next instanceof Element && $next->localName === 'br') {
            $next->remove();
        } elseif ($previous instanceof Element && $previous->localName === 'br') {
            $previous->remove();
        }

        $link->remove();
    }

    protected function extension(string $url): string
    {
        return strtolower(pathinfo(OldUrls::part($url, PHP_URL_PATH), PATHINFO_EXTENSION));
    }

    protected function renameElements(HTMLDocument $document, Element $body): void
    {
        $names = ['h1' => 'h2', 'h4' => 'h3', 'h5' => 'h3', 'h6' => 'h3', 'figcaption' => 'p'];

        foreach ($this->select($body, implode(', ', array_keys($names))) as $element) {
            $replacement = $document->createElement($names[$element->localName]);
            $replacement->append(...iterator_to_array($element->childNodes));
            $element->replaceWith($replacement);
        }
    }

    protected function unwrap(Element $body, string $selector): void
    {
        foreach ($this->select($body, $selector) as $element) {
            $this->unwrapElement($element);
        }
    }

    protected function unwrapElement(Element $element): void
    {
        $children = iterator_to_array($element->childNodes);

        if ($children === []) {
            $element->remove();

            return;
        }

        $element->replaceWith(...$children);
    }

    protected function stripAttributes(Element $body): void
    {
        foreach ($this->select($body, '*') as $element) {
            $keep = self::KEEP_ATTRIBUTES[$element->localName] ?? [];
            $names = [];

            foreach ($element->attributes as $attribute) {
                $names[] = $attribute->name;
            }

            foreach (array_diff($names, $keep) as $name) {
                $element->removeAttribute($name);
            }
        }
    }

    /**
     * Слике које су у пасусу са текстом добијају свој пасус, а садржај ван пасуса
     * (нпр. галерија после уклањања <div>-ова) иде у пасус.
     */
    protected function separateImages(HTMLDocument $document, Element $body): void
    {
        $this->wrapInlineRuns($document, $body);

        foreach ($this->select($body, 'p') as $paragraph) {
            if ($paragraph->querySelector('img') === null) {
                continue;
            }

            $groups = [];

            foreach (iterator_to_array($paragraph->childNodes) as $node) {
                if ($this->isBreakOrSpace($node)) {
                    if ($groups !== [] && ! $groups[array_key_last($groups)]['image']) {
                        $groups[array_key_last($groups)]['nodes'][] = $node;
                    }

                    continue;
                }

                $isImage = $this->isImageNode($node);

                if ($groups === [] || $groups[array_key_last($groups)]['image'] !== $isImage) {
                    $groups[] = ['image' => $isImage, 'nodes' => []];
                }

                $groups[array_key_last($groups)]['nodes'][] = $node;
            }

            if (count($groups) === 1 && $groups[0]['image']) {
                foreach (iterator_to_array($paragraph->childNodes) as $node) {
                    if ($this->isBreakOrSpace($node)) {
                        $node->remove();
                    }
                }

                continue;
            }

            if (count($groups) < 2) {
                continue;
            }

            $paragraphs = [];

            foreach ($groups as $group) {
                $new = $document->createElement('p');
                $new->append(...$group['nodes']);

                if ($new->firstChild instanceof Text) {
                    $new->firstChild->data = ltrim($new->firstChild->data);
                }

                if ($new->lastChild instanceof Text) {
                    $new->lastChild->data = rtrim($new->lastChild->data);
                }

                $paragraphs[] = $new;
            }

            $paragraph->replaceWith(...$paragraphs);
        }
    }

    protected function wrapInlineRuns(HTMLDocument $document, Element $body): void
    {
        $run = [];

        foreach (iterator_to_array($body->childNodes) as $node) {
            if ($node instanceof Element && in_array($node->localName, self::BLOCKS, true)) {
                $this->wrapRun($document, $run);
                $run = [];

                continue;
            }

            $run[] = $node;
        }

        $this->wrapRun($document, $run);
    }

    /**
     * @param  array<int, Node>  $nodes
     */
    protected function wrapRun(HTMLDocument $document, array $nodes): void
    {
        $content = array_filter($nodes, fn (Node $node): bool => ! $this->isBreakOrSpace($node));

        if ($content === []) {
            foreach ($nodes as $node) {
                if ($node instanceof Element) {
                    $node->remove();
                }
            }

            return;
        }

        $paragraph = $document->createElement('p');
        $nodes[0]->before($paragraph);
        $paragraph->append(...$nodes);
    }

    protected function isImageNode(Node $node): bool
    {
        return $node instanceof Element
            && ($node->localName === 'img' || ($node->querySelector('img') !== null && $this->isBlank($node->textContent)));
    }

    protected function isBreakOrSpace(Node $node): bool
    {
        return ($node instanceof Element && $node->localName === 'br')
            || ($node instanceof Text && $this->isBlank($node->textContent));
    }

    /**
     * Празни пасуси (често само &nbsp;) и празне ознаке, од најдубљих ка спољним.
     */
    protected function removeEmpty(Element $body): void
    {
        $elements = $this->select($body, 'p, h2, h3, strong, b, em, i, u, s, sub, sup, li, ul, ol, blockquote, a, table, pre');

        foreach (array_reverse($elements) as $element) {
            if ($element->isConnected && $element->querySelector('img, hr') === null && $this->isBlank($element->textContent)) {
                $element->remove();
            }
        }
    }

    /**
     * Преламања реда на почетку и крају пасуса, наслова и ставки списка.
     */
    protected function trimBreaks(Element $body): void
    {
        foreach ($this->select($body, 'p, h2, h3, li, td, th, blockquote') as $element) {
            while ($element->firstChild && $this->isBreakOrSpace($element->firstChild)) {
                $element->firstChild->remove();
            }

            while ($element->lastChild && $this->isBreakOrSpace($element->lastChild)) {
                $element->lastChild->remove();
            }
        }
    }

    protected function isBlank(?string $text): bool
    {
        return preg_replace('/[\s\x{00A0}\x{200B}\x{FEFF}]+/u', '', (string) $text) === '';
    }
}
