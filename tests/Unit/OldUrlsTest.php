<?php

namespace Tests\Unit;

use App\Models\Import;
use App\Support\OldSite\OldUrls;
use PHPUnit\Framework\TestCase;

/**
 * Адресе са ћирилицом. На macOS-у parse_url() мења бајтове 0x80–0x9F у „_“,
 * па би „Одлука о избору уџбеника“ постала „dl-ka-o-izbo-benika“.
 */
class OldUrlsTest extends TestCase
{
    public function test_cyrillic_paths_are_parsed_without_damage(): void
    {
        $url = 'http://www.gimza.edu.rs/wp-content/uploads/2024/07/Одлука-о-избору-уџбеника-2023-измењена-2.pdf';

        $this->assertSame('wp-content/uploads/2024/07/одлука-о-избору-уџбеника-2023-измењена-2.pdf', Import::pathOf($url));
        $this->assertSame('www.gimza.edu.rs', OldUrls::part($url, PHP_URL_HOST));
        $this->assertTrue(OldUrls::isOld($url, 'https://gimza.edu.rs'));
    }

    public function test_encoded_paths_are_decoded(): void
    {
        $this->assertSame('информатор-о-раду', Import::pathOf('https://www.gimza.edu.rs/%d0%b8%d0%bd%d1%84%d0%be%d1%80%d0%bc%d0%b0%d1%82%d0%be%d1%80-%d0%be-%d1%80%d0%b0%d0%b4%d1%83/'));
        $this->assertSame('p=101', OldUrls::part('https://www.gimza.edu.rs/?p=101', PHP_URL_QUERY));
        $this->assertNull(Import::pathOf('https://www.gimza.edu.rs/'));
    }
}
