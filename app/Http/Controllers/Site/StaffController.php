<?php

namespace App\Http\Controllers\Site;

use App\Enums\StaffGroup;
use App\Models\StaffMember;
use App\Support\Srpski;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Део 5: Колектив, по групама (администрација, стручни сарадници,
 * наставници по стручним већима, помоћно особље, школски одбор).
 * Подаци су у панелу: Школа → Колектив.
 */
class StaffController extends SiteController
{
    public function __invoke(Request $request): View
    {
        $members = StaffMember::query()->visible()->with('subjects')->get();
        $canPreview = $this->canPreview($request);

        $sections = collect(StaffGroup::cases())
            ->map(fn (StaffGroup $group): array => [
                'group' => $group,
                'members' => $people = $this->sorted($members->where('group', $group)),
                'departments' => $group === StaffGroup::Nastavnici ? $this->departments($people) : collect(),
            ])
            // Празна група се посетиоцима не приказује; администратор је види са упутством.
            ->filter(fn (array $section): bool => $section['members']->isNotEmpty() || $canPreview)
            ->values();

        return view('site.staff.index', [
            'sections' => $sections,
            'total' => $members->count(),
        ]);
    }

    /**
     * Наставници по стручним већима, већа по азбуци.
     *
     * @param  Collection<int, StaffMember>  $teachers
     * @return Collection<int, array{name: string, members: Collection<int, StaffMember>}>
     */
    protected function departments(Collection $teachers): Collection
    {
        $departments = $teachers
            ->groupBy(fn (StaffMember $member): string => $member->department ?: 'Остали предмети')
            ->map(fn (Collection $members, string $name): array => ['name' => $name, 'members' => $members->values()])
            ->values();

        return Srpski::sort($departments, fn (array $department): string => $department['name']);
    }

    /**
     * Редослед из панела, па азбука (презиме, име).
     *
     * @param  Collection<int, StaffMember>  $members
     * @return Collection<int, StaffMember>
     */
    protected function sorted(Collection $members): Collection
    {
        $key = fn (StaffMember $member): string => Srpski::sortKey("{$member->last_name} {$member->first_name}");

        return $members
            ->sort(fn (StaffMember $a, StaffMember $b): int => ($a->order <=> $b->order) ?: strcmp($key($a), $key($b)))
            ->values();
    }
}
