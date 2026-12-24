<?php

namespace Tests\Feature;

use App\Support\OldSite\HtmlCleaner;
use App\Support\OldSite\WordPress;
use Tests\TestCase;

/**
 * Чишћење текста са старог сајта: шта остаје, шта се уклања и шта се преузима.
 */
class OldSiteHtmlCleanerTest extends TestCase
{
    /** @var array<int, array<int, string>> */
    protected array $images = [];

    /** @var array<int, string> */
    protected array $documents = [];

    protected function cleaner(): HtmlCleaner
    {
        return new HtmlCleaner(
            new WordPress('https://www.gimza.edu.rs'),
            function (array $sources): string {
                $this->images[] = $sources;

                return '/storage/clanci/tekst/'.basename((string) parse_url($sources[0], PHP_URL_PATH)).'.webp';
            },
            function (string $url, string $title, bool $alone): array {
                $this->documents[] = $title;

                return ['url' => '/storage/dokumenta/'.basename($url), 'listed' => $alone];
            },
        );
    }

    public function test_hidden_spam_links_scripts_and_plugin_leftovers_are_removed(): void
    {
        $html = $this->cleaner()->clean(
            '<p>Текст вести.</p>'
            .'<div style="display:none"><a href="https://casino.example/">best casino</a></div>'
            .'<p>Види <a href="https://slots.example/">online slots</a> овде.</p>'
            .'<script>alert(1)</script><div class="sharedaddy sd-sharing-enabled"><h3>Share this:</h3></div>'
            .'<p>[rumbletalk-chat]</p><p><a href="javascript:alert(1)">клик</a></p>'
            .'<p>Смешко <img class="emoji" alt="😀" src="https://s.w.org/images/core/emoji/14.0.0/svg/1f600.svg"></p>'
        )->html;

        $this->assertSame('<p>Текст вести.</p><p>Види  овде.</p><p>клик</p><p>Смешко 😀</p>', $html);
    }

    public function test_formatting_is_simplified_for_the_editor(): void
    {
        $html = $this->cleaner()->clean(
            '<h1>Велики наслов</h1><h4>Мали наслов</h4>'
            .'<p style="text-align:center" class="x"><span style="color:red"><font face="Arial">Текст</font></span>&nbsp;</p>'
            .'<p>&nbsp;</p><p><br></p>'
            .'<figure class="wp-caption"><img src="https://www.gimza.edu.rs/wp-content/uploads/2019/05/a.jpg" alt="Слика"><figcaption>Опис слике</figcaption></figure>'
            .'<p><iframe src="https://www.youtube.com/embed/abcDEF12345"></iframe></p>'
        )->html;

        $this->assertStringContainsString('<h2>Велики наслов</h2>', $html);
        $this->assertStringContainsString('<h3>Мали наслов</h3>', $html);
        $this->assertStringContainsString('<p>Текст</p>', $html);
        $this->assertStringContainsString('<p><img src="/storage/clanci/tekst/a.jpg.webp" alt="Слика"></p>', $html);
        $this->assertStringContainsString('<p>Опис слике</p>', $html);
        $this->assertStringContainsString('<a href="https://www.youtube.com/watch?v=abcDEF12345">Погледајте видео на YouTube-у</a>', $html);
        $this->assertStringNotContainsString('style=', $html);
        $this->assertStringNotContainsString('<p>&nbsp;</p>', $html);
        $this->assertStringNotContainsString('<br>', $html);
    }

    public function test_gallery_images_are_downloaded_in_best_size_and_grouped(): void
    {
        $html = $this->cleaner()->clean(
            '<div class="tiled-gallery"><div class="gallery-row">'
            .'<a href="https://www.gimza.edu.rs/?attachment_id=5"><img data-orig-file="https://www.gimza.edu.rs/wp-content/uploads/2019/05/a.jpg" src="https://i0.wp.com/www.gimza.edu.rs/wp-content/uploads/2019/05/a.jpg?w=300&amp;ssl=1"></a>'
            .'<a href="https://www.gimza.edu.rs/wp-content/uploads/2019/05/b.jpg"><img src="https://www.gimza.edu.rs/wp-content/uploads/2019/05/b-300x200.jpg" srcset="https://www.gimza.edu.rs/wp-content/uploads/2019/05/b-300x200.jpg 300w, https://www.gimza.edu.rs/wp-content/uploads/2019/05/b-1024x683.jpg 1024w, https://www.gimza.edu.rs/wp-content/uploads/2019/05/b.jpg 4000w"></a>'
            .'</div></div>'
        )->html;

        // Обе слике у једном пасусу (на сајту као мрежа), линк води на сачувану слику.
        $this->assertSame(
            '<p><a href="/storage/clanci/tekst/a.jpg.webp"><img src="/storage/clanci/tekst/a.jpg.webp" alt=""></a>'
            .'<a href="/storage/clanci/tekst/b-1024x683.jpg.webp"><img src="/storage/clanci/tekst/b-1024x683.jpg.webp" alt=""></a></p>',
            $html,
        );

        // Jetpack CDN води на оригинал; од понуђених величина узима се највећа до 2048 px.
        $this->assertSame('https://www.gimza.edu.rs/wp-content/uploads/2019/05/a.jpg', $this->images[0][0]);
        $this->assertSame('https://www.gimza.edu.rs/wp-content/uploads/2019/05/b-1024x683.jpg', $this->images[1][0]);
        $this->assertContains('https://www.gimza.edu.rs/wp-content/uploads/2019/05/b.jpg', $this->images[1]);
    }

    public function test_documents_alone_in_a_line_go_to_the_list_and_others_stay_linked(): void
    {
        $html = $this->cleaner()->clean(
            '<ul><li><a href="http://www.gimza.edu.rs/wp-content/uploads/2023/10/Statut.pdf">Статут школе (PDF)</a></li><li>Нешто друго</li></ul>'
            .'<p><a href="http://www.gimza.edu.rs/wp-content/uploads/2024/04/Izborni.pdf">Изборни програми</a><br><a href="http://www.gimza.edu.rs/wp-content/uploads/2024/04/KALEND1.pdf">овде</a></p>'
            .'<p>Правилник је <a href="http://www.gimza.edu.rs/wp-content/uploads/2024/04/pravilnik.pdf">овде</a>.</p>'
            .'<table><tbody><tr><td><a href="http://www.gimza.edu.rs/wp-content/uploads/2023/10/plan.docx">План</a></td></tr></tbody></table>'
        )->html;

        $this->assertSame(
            '<ul><li>Нешто друго</li></ul>'
            .'<p>Правилник је <a href="/storage/dokumenta/pravilnik.pdf">овде</a>.</p>'
            .'<table><tbody><tr><td><a href="/storage/dokumenta/plan.docx">План</a></td></tr></tbody></table>',
            $html,
        );

        // Назив документа: текст линка без „(PDF)“, или назив фајла ако је текст „овде“.
        $this->assertSame(['Статут школе', 'Изборни програми', 'KALEND1', 'Pravilnik', 'План'], $this->documents);
    }

    public function test_images_and_documents_missing_on_the_old_site_are_dropped(): void
    {
        $cleaner = new HtmlCleaner(
            new WordPress('https://www.gimza.edu.rs'),
            fn (array $sources): string => '',
            fn (string $url, string $title, bool $alone): array => ['url' => '', 'listed' => false],
        );

        $html = $cleaner->clean(
            '<p>Текст</p><p><a href="http://gimza.edu.rs/novosti/wp-content/uploads/2012/03/a.jpg"><img src="http://gimza.edu.rs/novosti/wp-content/uploads/2012/03/a-300x200.jpg"></a></p>'
            .'<p>Рад је <a href="http://gimza.edu.rs/novosti/wp-content/uploads/2012/03/rad.pdf">овде</a>.</p>'
        )->html;

        $this->assertSame('<p>Текст</p><p>Рад је овде.</p>', $html);
    }

    public function test_links_to_old_pages_are_rewritten_in_a_second_pass(): void
    {
        $cleaner = $this->cleaner();
        $html = $cleaner->clean('<p><a href="/statut-skole/">Статут</a> и <a href="https://www.facebook.com/gimzajecar">Facebook</a></p>')->html;

        $this->assertStringContainsString('href="https://www.gimza.edu.rs/statut-skole/"', $html);

        $rewritten = $cleaner->rewriteLinks($html, fn (string $url): ?string => $url === 'https://www.gimza.edu.rs/statut-skole/' ? '/statut-skole' : null);

        $this->assertSame('<p><a href="/statut-skole">Статут</a> и <a href="https://www.facebook.com/gimzajecar">Facebook</a></p>', $rewritten);
        $this->assertNull($cleaner->rewriteLinks($rewritten, fn (string $url): ?string => null));
    }
}
