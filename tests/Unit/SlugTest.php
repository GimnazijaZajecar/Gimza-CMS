<?php

namespace Tests\Unit;

use App\Support\Slug;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Адресе по српским правилима пресловљавања, и за дуге наслове.
 */
class SlugTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function titles(): array
    {
        return [
            'дугачак наслов' => ['Одлука-о-избору-уџбеника-2023-измењена-2', 'odluka-o-izboru-udzbenika-2023-izmenjena-2'],
            'правилник' => ['Правилник о евидентирању и праћењу друштвено-корисног, односно хуманитарног рада ученика (2022)', 'pravilnik-o-evidentiranju-i-pracenju-drustveno-korisnog-odnosno-humanitarnog-rada-ucenika-2022'],
            'ђ и х' => ['Хор „Гимназијалац“ – Ђурђевдан', 'hor-gimnazijalac-djurdjevdan'],
            'латиница' => ['Takmičenje iz fizike: Đorđe i Ćirić', 'takmicenje-iz-fizike-djordje-i-ciric'],
            'кратак' => ['Распоред писмених провера', 'raspored-pismenih-provera'],
        ];
    }

    #[DataProvider('titles')]
    public function test_serbian_titles_become_latin_addresses(string $title, string $slug): void
    {
        $this->assertSame($slug, Slug::make($title));
    }
}
