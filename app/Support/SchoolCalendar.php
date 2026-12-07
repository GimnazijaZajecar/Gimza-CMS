<?php

namespace App\Support;

use App\Models\SchoolClass;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Школски календар (config/gimza.php → calendar): полугодишта, распусти и
 * ненаставни дани.
 *
 * Радна недеља је недеља (понедељак–петак) у којој има бар један наставни дан.
 * Недеље распуста се прескачу и не броје, па „7. радна недеља“ значи седма
 * недеља наставе у полугодишту, као у штампаном распореду провера.
 *
 * Ако календар није унет за неки датум, сваки дан од понедељка до петка
 * сматра се наставним (као пре увођења календара).
 */
class SchoolCalendar
{
    /**
     * Зашто тог дана нема наставе (нпр. „јесењи распуст“), или null ако има.
     * Викенд се не проверава овде: то је увек ненаставни дан.
     */
    public static function dayOffReason(CarbonInterface $date, ?int $grade = null): ?string
    {
        if (! static::covers($date)) {
            return null;
        }

        $day = $date->format('Y-m-d');

        foreach (static::config('breaks') as $break) {
            if ($day >= $break['start'] && $day <= $break['end']) {
                return $break['name'];
            }
        }

        if (isset(static::config('days_off')[$day])) {
            return static::config('days_off')[$day];
        }

        if (static::semester($date) === null) {
            return $day > static::lastDay() || $day < static::firstDay() ? 'летњи распуст' : 'распуст између полугодишта';
        }

        $lastDay = $grade ? (static::config('last_day_by_grade')[$grade] ?? null) : null;

        if ($lastDay && $day > $lastDay) {
            return (SchoolClass::GRADES[$grade] ?? $grade).' разред завршава наставу '.Carbon::parse($lastDay)->format('j.n.Y');
        }

        return null;
    }

    public static function isTeachingDay(CarbonInterface $date, ?int $grade = null): bool
    {
        return ! $date->isWeekend() && static::dayOffReason($date, $grade) === null;
    }

    /**
     * Да ли је календар унет за школску годину у коју пада датум
     * (од летњег распуста пре првог полугодишта до краја летњег распуста после другог).
     */
    public static function covers(CarbonInterface $date): bool
    {
        $semesters = static::config('semesters');

        if ($semesters === []) {
            return false;
        }

        $day = $date->format('Y-m-d');

        return $day >= static::schoolYearStart() && $day <= static::schoolYearEnd();
    }

    /**
     * @return array{name: string, start: string, end: string}|null
     */
    public static function semester(CarbonInterface $date): ?array
    {
        $day = $date->format('Y-m-d');

        foreach (static::config('semesters') as $semester) {
            if ($day >= $semester['start'] && $day <= $semester['end']) {
                return $semester;
            }
        }

        return null;
    }

    /**
     * Полугодиште у току, а између полугодишта следеће. Null ако календар није унет.
     *
     * @return array{name: string, start: string, end: string}|null
     */
    public static function currentOrNextSemester(CarbonInterface $date): ?array
    {
        $day = $date->format('Y-m-d');

        return collect(static::config('semesters'))
            ->sortBy('start')
            ->first(fn (array $semester): bool => $day <= $semester['end']);
    }

    /**
     * Радне недеље полугодишта, са редним бројем и данима (понедељак–петак).
     * За дан без наставе уписан је разлог (распуст, ненаставни дан...).
     *
     * @param  array{name: string, start: string, end: string}  $semester
     * @return Collection<int, array{monday: Carbon, number: int, days: Collection<int, array{date: Carbon, off: ?string}>}>
     */
    public static function weeks(array $semester, ?int $grade = null): Collection
    {
        $weeks = collect();
        $monday = Carbon::parse($semester['start'])->startOfWeek(CarbonInterface::MONDAY);
        $end = Carbon::parse($semester['end']);
        $number = 0;

        while ($monday->lte($end)) {
            $days = static::days($monday, $grade);

            if ($days->contains(fn (array $day): bool => $day['off'] === null)) {
                $weeks->push(['monday' => $monday->copy(), 'number' => ++$number, 'days' => $days]);
            }

            $monday = $monday->copy()->addWeek();
        }

        return $weeks;
    }

    /**
     * Дани једне недеље (понедељак–петак) са разлогом ако тог дана нема наставе.
     *
     * @return Collection<int, array{date: Carbon, off: ?string}>
     */
    public static function days(CarbonInterface $monday, ?int $grade = null): Collection
    {
        return collect(range(0, 4))->map(function (int $offset) use ($monday, $grade): array {
            $date = Carbon::parse($monday)->addDays($offset);

            return ['date' => $date, 'off' => static::dayOffReason($date, $grade)];
        });
    }

    /**
     * Редни број радне недеље у полугодишту, или null ако недеља није радна.
     */
    public static function weekNumber(CarbonInterface $date): ?int
    {
        $semester = static::semester($date) ?? static::semesterAround($date);

        if ($semester === null) {
            return null;
        }

        $monday = Carbon::parse($date)->startOfWeek(CarbonInterface::MONDAY)->format('Y-m-d');

        return static::weeks($semester)->first(fn (array $week): bool => $week['monday']->format('Y-m-d') === $monday)['number'] ?? null;
    }

    /**
     * Да ли у недељи (понедељак–петак) има наставе. Без календара: увек.
     */
    public static function isWorkingWeek(CarbonInterface $monday): bool
    {
        return static::days($monday)->contains(fn (array $day): bool => $day['off'] === null);
    }

    /**
     * Најближа радна недеља у смеру $step (+1 напред, -1 назад), највише годину дана далеко.
     */
    public static function nearestWorkingWeek(CarbonInterface $monday, int $step): Carbon
    {
        $candidate = Carbon::parse($monday)->startOfWeek(CarbonInterface::MONDAY);

        for ($i = 0; $i < 52; $i++) {
            $candidate = $candidate->copy()->addWeeks($step);

            if (static::isWorkingWeek($candidate)) {
                return $candidate;
            }
        }

        return Carbon::parse($monday)->startOfWeek(CarbonInterface::MONDAY)->addWeeks($step);
    }

    /**
     * Опсег недеље за наслов, нпр. „14–18. децембар“ или „28. септембар – 2. октобар“.
     */
    public static function weekRange(CarbonInterface $monday): string
    {
        $start = Carbon::parse($monday)->locale('sr_Cyrl');
        $friday = $start->copy()->addDays(4);

        return $start->month === $friday->month
            ? $start->format('j').'–'.$friday->isoFormat('D. MMMM')
            : $start->isoFormat('D. MMMM').' – '.$friday->isoFormat('D. MMMM');
    }

    /**
     * Полугодиште коме припада недеља која почиње пре почетка полугодишта
     * (нпр. понедељак 31. август, а полугодиште почиње у уторак 1. септембра).
     *
     * @return array{name: string, start: string, end: string}|null
     */
    protected static function semesterAround(CarbonInterface $date): ?array
    {
        return static::semester(Carbon::parse($date)->startOfWeek(CarbonInterface::MONDAY)->addDays(4));
    }

    protected static function firstDay(): string
    {
        return min(array_column(static::config('semesters'), 'start'));
    }

    protected static function lastDay(): string
    {
        return max(array_column(static::config('semesters'), 'end'));
    }

    /**
     * Календар важи од 1. јула пре првог полугодишта (летњи распуст)
     * до 31. августа после последњег полугодишта.
     */
    protected static function schoolYearStart(): string
    {
        return substr(static::firstDay(), 0, 4).'-07-01';
    }

    protected static function schoolYearEnd(): string
    {
        return substr(static::lastDay(), 0, 4).'-08-31';
    }

    /**
     * @return array<mixed>
     */
    protected static function config(string $key): array
    {
        return (array) config("gimza.calendar.{$key}", []);
    }
}
