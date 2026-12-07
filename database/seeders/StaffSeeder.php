<?php

namespace Database\Seeders;

use App\Enums\StaffGroup;
use App\Models\StaffMember;
use App\Models\Subject;
use Illuminate\Database\Seeder;

/**
 * Колектив за сајт, са странице „Колектив“ старог сајта www.gimza.edu.rs.
 *
 * Наставници се групишу по стручним већима (групе из SchoolSeeder::STAFF).
 * Чланове школског одбора стари сајт не наводи: уносе се у панелу
 * (Школа → Колектив, група „Школски одбор“).
 */
class StaffSeeder extends Seeder
{
    /**
     * Звања из групе „Администрација“ на старом сајту: група и редослед на новом сајту.
     *
     * @var array<string, array{0: StaffGroup, 1: int}>
     */
    public const ADMINISTRATION = [
        'директорка' => [StaffGroup::Administracija, 1],
        'секретар' => [StaffGroup::Administracija, 2],
        'рачуновођа' => [StaffGroup::Administracija, 3],
        'психолог' => [StaffGroup::StrucniSaradnici, 1],
    ];

    /**
     * Запослени без предмета (немају налог у CMS-у).
     *
     * @var array<string, array{0: StaffGroup, 1: string}>
     */
    public const OTHER_STAFF = [
        'Бојана Савић' => [StaffGroup::Administracija, 'референт за финансијско-рачуноводствене послове'],
        'Зоран Минић' => [StaffGroup::PomocnoOsoblje, 'техничар одржавања информационих система и технологија'],
        'Асен Цеков' => [StaffGroup::PomocnoOsoblje, 'домар'],
        'Драгица Николић' => [StaffGroup::PomocnoOsoblje, 'чистачица'],
        'Маја Милосављевић' => [StaffGroup::PomocnoOsoblje, 'чистачица'],
        'Сандра Милојевић' => [StaffGroup::PomocnoOsoblje, 'чистачица'],
        'Гордана Гојковић' => [StaffGroup::PomocnoOsoblje, 'чистачица'],
        'Валентина Радовановић' => [StaffGroup::PomocnoOsoblje, 'чистачица'],
    ];

    public function run(): void
    {
        $subjects = Subject::query()->pluck('id', 'name');

        foreach (SchoolSeeder::STAFF as $group => $data) {
            foreach ($data['people'] as $fullName => $items) {
                if ($group === 'Администрација') {
                    [$staffGroup, $order] = self::ADMINISTRATION[$items[0]] ?? [StaffGroup::Administracija, 10];
                    $this->member($fullName, $staffGroup, $items[0], order: $order);

                    continue;
                }

                if ($group === 'Библиотека') {
                    $this->member($fullName, StaffGroup::StrucniSaradnici, $data['title'], order: 2);

                    continue;
                }

                $this->member($fullName, StaffGroup::Nastavnici, $data['title'], department: $group)
                    ->subjects()
                    ->attach($subjects->only($items)->values());
            }
        }

        foreach (self::OTHER_STAFF as $fullName => [$staffGroup, $title]) {
            $this->member($fullName, $staffGroup, $title, order: $staffGroup === StaffGroup::Administracija ? 4 : 0);
        }
    }

    protected function member(string $fullName, StaffGroup $group, ?string $title, ?string $department = null, int $order = 0): StaffMember
    {
        [$firstName, $lastName] = explode(' ', $fullName, 2);

        return StaffMember::create([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'title' => $title,
            'group' => $group,
            'department' => $department,
            'order' => $order,
            'is_active' => true,
        ]);
    }
}
