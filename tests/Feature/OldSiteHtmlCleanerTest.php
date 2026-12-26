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

    public function test_lines_typed_with_enter_keep_their_breaks(): void
    {
        // WordPress је редове чувао као Enter у тексту, без ознака за нови ред.
        $html = $this->cleaner()->clean(
            '<p>Na 56. Državnom takmičenju naši učenici ostvarili su sjajne rezultate!'."\n\n"
            .'<strong>Perić Nikola (IV-4) – 3. nagrada</strong>'."\n"
            .'<strong>Jovanović Milica (III-3) – 3. nagrada</strong>'."\n\n"
            .'Čestitamo svima!</p>'
        )->html;

        $this->assertSame(
            '<p>Na 56. Državnom takmičenju naši učenici ostvarili su sjajne rezultate!</p>'
            .'<p><strong>Perić Nikola (IV-4) – 3. nagrada</strong><br><strong>Jovanović Milica (III-3) – 3. nagrada</strong></p>'
            .'<p>Čestitamo svima!</p>',
            str_replace("\n", '', $html),
        );
    }

    public function test_lines_wrapped_in_the_middle_of_a_sentence_are_joined(): void
    {
        // Текст налепљен из PDF-а: ред се прелама усред реченице, а списак има свој ред.
        $html = $this->cleaner()->clean(
            "<p>У Панчеву је одржано 68. Државно такмичење\nталентованих ученика средњих школа, на којем су учествовале ученице Гимназије: Јана Атанасијевић (I2), Дуња\n"
            ."Николић (I4).\nРезултати:\n– историја:\no Дуња Николић – прво место,\no Теодора Игњатовић – прво место.</p>"
        )->html;

        $this->assertSame(
            '<p>У Панчеву је одржано 68. Државно такмичење талентованих ученика средњих школа, на којем су учествовале ученице Гимназије: Јана Атанасијевић (I2), Дуња Николић (I4).'
            .'<br>Резултати:<br>– историја:<br>o Дуња Николић – прво место,<br>o Теодора Игњатовић – прво место.</p>',
            $html,
        );
    }

    public function test_stray_spaces_between_blocks_do_not_become_empty_lines(): void
    {
        $html = $this->cleaner()->clean("&nbsp;\n<h3><b>Изаберите смер</b></h3>\n&nbsp;\n\n<ul>\n<li>Први</li>\n<li>Други</li>\n</ul>\n&nbsp;")->html;

        $this->assertSame('<h3><b>Изаберите смер</b></h3><ul><li>Први</li><li>Други</li></ul>', str_replace("\n", '', $html));
    }

    public function test_lists_without_items_become_paragraphs(): void
    {
        // На старом сајту је дугме за увлачење правило списак без ставки (песма, ред по ред).
        $html = $this->cleaner()->clean("<ol>\nНе стој крај мог гроба.</ol>\n<ol>\nЈа тамо нисам.</ol><ul><li>Први</li>Други</ul>")->html;

        $this->assertSame('<p>Не стој крај мог гроба.</p><p>Ја тамо нисам.</p><ul><li>Први</li><li>Други</li></ul>', str_replace("\n", '', $html));
    }

    public function test_text_in_separate_blocks_stays_in_separate_paragraphs(): void
    {
        // Текст налепљен са Facebook-а: сваки пасус је свој <div>, без <p>.
        $html = $this->cleaner()->clean(
            '<div class="xdj266r">'."\r\n".'<div dir="auto">31.8. 2026. одржана је додела признања.</div>'."\r\n".'</div>'."\r\n"
            .'<div class="x14z9mp">'."\r\n".'<div dir="auto">'."\r\n\r\n".'Научни клуб Зајечар добио је захвалницу.'."\r\n"
            .'<div class="x1i10hfl" role="button"></div>'."\r\n".'</div>'."\r\n".'</div>'
            .'<div>Први ред</div><div>Други ред</div>'
            .'<dl><dt>Појам</dt><dd>Објашњење</dd></dl>'
        )->html;

        $this->assertSame(
            '<p>31.8. 2026. одржана је додела признања.</p><p>Научни клуб Зајечар добио је захвалницу.</p>'
            .'<p>Први ред</p><p>Други ред</p><p>Појам</p><p>Објашњење</p>',
            str_replace("\n", '', $html),
        );
    }

    public function test_gallery_images_each_in_its_own_block_stay_together(): void
    {
        // Галерија из WordPress-а: свака слика је свој <figure>, а на сајту су све у једној мрежи.
        $html = $this->cleaner()->clean(
            '<p>Фотографије са такмичења:</p>'
            .'<div id="gallery-1" class="gallery"><figure class="gallery-item"><div class="gallery-icon landscape">'
            .'<a href="https://www.gimza.edu.rs/wp-content/uploads/2019/05/a.jpg"><img src="https://www.gimza.edu.rs/wp-content/uploads/2019/05/a-150x150.jpg"></a>'
            .'</div></figure>'."\n".'<figure class="gallery-item"><div class="gallery-icon landscape">'
            .'<a href="https://www.gimza.edu.rs/wp-content/uploads/2019/05/b.jpg"><img src="https://www.gimza.edu.rs/wp-content/uploads/2019/05/b-150x150.jpg"></a>'
            .'</div></figure></div>'
        )->html;

        $this->assertSame(
            '<p>Фотографије са такмичења:</p><p><a href="/storage/clanci/tekst/a.jpg.webp"><img src="/storage/clanci/tekst/a.jpg.webp" alt=""></a>'
            .'<a href="/storage/clanci/tekst/b.jpg.webp"><img src="/storage/clanci/tekst/b.jpg.webp" alt=""></a></p>',
            str_replace("\n", '', $html),
        );
    }

    public function test_breaks_split_by_a_hidden_comment_or_a_tag_still_count(): void
    {
        // Стари текстови: ознака „више“ (<!--more-->) између пасуса, или Enter на граници ознаке.
        $html = $this->cleaner()->clean(
            "Краљ му је опростио.\n\n<!--more Cela lekcija-->\n\nПоследњих пет година провео је повучено.\n"
            ."<strong>\nБеконова филозофија</strong>\nБекон је приметио да је потребна обнова науке."
        )->html;

        $this->assertSame(
            '<p>Краљ му је опростио.</p><p>Последњих пет година провео је повучено.</p>'
            .'<p><strong>Беконова филозофија</strong><br>Бекон је приметио да је потребна обнова науке.</p>',
            str_replace("\n", '', $html),
        );
        $this->assertStringNotContainsString('<!--', $html);
    }

    public function test_list_items_without_a_list_become_a_list(): void
    {
        // Ставке без <ul> (изгубљен у старом уређивачу) стоје у пасусу, једна испод друге.
        $html = $this->cleaner()->clean(
            "<p>Честитамо ученицима на постигнутим резултатима.\r\n\t<li>1. Лука Петровић III4 – 115 поена</li>\r\n\r\n"
            ."\t<li>2. Лука Станишић II1 – 112 поена</li>\r\n</p>\r\n\r\n<p>Крај.</p>"
        )->html;

        $this->assertSame(
            '<p>Честитамо ученицима на постигнутим резултатима.</p>'
            .'<ul><li>1. Лука Петровић III4 – 115 поена</li><li>2. Лука Станишић II1 – 112 поена</li></ul><p>Крај.</p>',
            str_replace("\n", '', $html),
        );
    }

    public function test_indented_lines_keep_their_breaks(): void
    {
        // Песма и наслови увучени дугметом за увлачење: редови су у списку без ставки.
        $html = $this->cleaner()->clean(
            "<ol>\r\n,,Мали човек али великог срца&#8221;,\r\n\r\nс очима тамним и сјаним,\r\n\r\nкао зрео кестен на киши.</ol>\r\n\r\n\r\n\r\n&nbsp;\r\n\r\n"
            ."<ul>\r\n<b>ОДЕЉЕЊЕ – IV2 </b>\r\n\r\n<b>Разредни старешина – Здравковић Љубинка</b>\r\n"
            .'<table><tbody><tr><td>Ученици</td></tr></tbody></table></ul>'
        )->html;

        $this->assertSame(
            '<p>,,Мали човек али великог срца”,</p><p>с очима тамним и сјаним,</p><p>као зрео кестен на киши.</p>'
            .'<p><b>ОДЕЉЕЊЕ – IV2</b></p><p><b>Разредни старешина – Здравковић Љубинка</b></p>'
            .'<table><tbody><tr><td>Ученици</td></tr></tbody></table>',
            str_replace("\n", '', $html),
        );
    }

    public function test_files_from_the_old_novi_address_videos_and_presentations_are_downloaded(): void
    {
        $html = $this->cleaner()->clean(
            '<p><a href="http://www.novi.gimza.edu.rs/wp-content/uploads/2015/04/staraskola.gif"><img src="http://www.novi.gimza.edu.rs/wp-content/uploads/2015/04/staraskola-300x187.gif"></a></p>'
            .'<p>Снимак: <a href="http://www.gimza.edu.rs/wp-content/uploads/2024/09/Dragana-USA.mp4?_=1">видео</a>, '
            .'презентација <a href="http://www.gimza.edu.rs/wp-content/uploads/2016/12/Abrazija.pptm">овде</a>.</p>'
        )->html;

        // Сајт је раније био на novi.gimza.edu.rs: слика се узима са садашње адресе.
        $this->assertSame('https://www.gimza.edu.rs/wp-content/uploads/2015/04/staraskola.gif', $this->images[0][0]);
        $this->assertStringContainsString('href="/storage/dokumenta/Dragana-USA.mp4', $html);
        $this->assertStringContainsString('href="/storage/dokumenta/Abrazija.pptm"', $html);
        $this->assertStringNotContainsString('gimza.edu.rs', $html);
    }

    public function test_links_to_old_pages_that_were_not_transferred_keep_only_their_text(): void
    {
        $cleaner = $this->cleaner();
        $html = $cleaner->clean(
            '<p>Мапа је <a href="http://gimza.edu.rs/Mapa/">овде</a>, а лекција <a href="https://www.gimza.edu.rs/Documents and Settings/Master/Desktop/lekcija">у фајлу</a>. '
            .'<a href="https://www.gimza.edu.rs/statut-skole/">Статут</a> и <a href="https://www.facebook.com/gimzajecar">Facebook</a>.</p>'
        )->html;

        $rewritten = $cleaner->rewriteLinks($html, fn (string $url): ?string => str_contains($url, 'statut-skole') ? '/statut-skole' : null);

        $this->assertSame(
            '<p>Мапа је овде, а лекција у фајлу. <a href="/statut-skole">Статут</a> и <a href="https://www.facebook.com/gimzajecar">Facebook</a>.</p>',
            $rewritten,
        );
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
