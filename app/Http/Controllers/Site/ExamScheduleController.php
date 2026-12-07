<?php

namespace App\Http\Controllers\Site;

use App\Models\Exam;
use App\Models\SchoolClass;
use App\Support\ExamSchedule;
use App\Support\ExamScheduleExport;
use App\Support\SchoolCalendar;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Распоред писмених и контролних задатака, по радним недељама.
 *
 *  - Изабрано одељење: табела целог полугодишта, ред = радна недеља, колоне = понедељак–петак.
 *  - Без избора: једна радна недеља за целу школу, ред = одељење, колоне = дани,
 *    са листањем на претходну и следећу радну недељу.
 *
 * Провере које професори закажу у панелу овде се виде одмах.
 */
class ExamScheduleController extends SiteController
{
    public function __invoke(Request $request): View
    {
        $classes = SchoolClass::query()->ordered()->get();

        $classId = $this->queryId($request, 'odeljenje');
        $schoolClass = $classId ? $classes->firstWhere('id', $classId) : null;

        $shared = [
            'classes' => $classes,
            'schoolClass' => $schoolClass,
            'maxPerDay' => ExamSchedule::MAX_PER_DAY,
            'maxPerWeek' => ExamSchedule::MAX_PER_WEEK,
            'spreadsheet' => ExamScheduleExport::published(),
            'thisWeek' => $this->defaultWeek(),
        ];

        return $schoolClass
            ? view('site.exams.class', [...$shared, ...$this->classSchedule($schoolClass)])
            : view('site.exams.week', [...$shared, ...$this->weekSchedule($request, $classes)]);
    }

    /**
     * Радне недеље полугодишта у току (или следећег) за једно одељење.
     *
     * @return array<string, mixed>
     */
    protected function classSchedule(SchoolClass $schoolClass): array
    {
        $semester = SchoolCalendar::currentOrNextSemester(today());

        $weeks = $semester
            ? SchoolCalendar::weeks($semester, $schoolClass->grade)
            // Без унетог календара: двадесет недеља од ове, понедељак–петак.
            : collect(range(0, 19))->map(fn (int $i): array => [
                'monday' => $monday = $this->defaultWeek()->addWeeks($i),
                'number' => null,
                'days' => SchoolCalendar::days($monday, $schoolClass->grade),
            ]);

        $exams = $weeks->isEmpty()
            ? collect()
            : ExamScheduleExport::exams($weeks->first()['monday'], $weeks->last()['monday']->copy()->addDays(4), $schoolClass->id)
                ->groupBy(fn (Exam $exam): string => $exam->date->format('Y-m-d'));

        return [
            'semester' => $semester,
            'weeks' => $weeks,
            'exams' => $exams,
        ];
    }

    /**
     * Једна радна недеља за сва одељења.
     *
     * @param  Collection<int, SchoolClass>  $classes
     * @return array<string, mixed>
     */
    protected function weekSchedule(Request $request, Collection $classes): array
    {
        $monday = $this->requestedWeek($request) ?? $this->defaultWeek();
        $friday = $monday->copy()->addDays(4);

        $weekExams = ExamScheduleExport::exams($monday, $friday);

        return [
            // За табелу: одељење → дан. За телефон: дан → провере, по одељењима.
            'exams' => $weekExams->groupBy([
                fn (Exam $exam): int => $exam->school_class_id,
                fn (Exam $exam): string => $exam->date->format('Y-m-d'),
            ]),
            'examsByDay' => $weekExams->groupBy(fn (Exam $exam): string => $exam->date->format('Y-m-d')),
            'monday' => $monday,
            'weekNumber' => SchoolCalendar::weekNumber($monday),
            'semester' => SchoolCalendar::semester($monday) ?? SchoolCalendar::semester($friday),
            'days' => SchoolCalendar::days($monday),
            'grades' => $classes->groupBy('grade'),
            'previousWeek' => SchoolCalendar::nearestWorkingWeek($monday, -1),
            'nextWeek' => SchoolCalendar::nearestWorkingWeek($monday, 1),
        ];
    }

    /**
     * Недеља из адресе (?nedelja=2026-12-14), увек од понедељка.
     */
    protected function requestedWeek(Request $request): ?Carbon
    {
        $value = $this->queryText($request, 'nedelja');

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        $date = Carbon::createFromFormat('!Y-m-d', $value);

        return $date ? $date->startOfWeek(CarbonInterface::MONDAY) : null;
    }

    /**
     * Ова недеља ако у њој још има наставе, иначе прва следећа радна недеља.
     */
    protected function defaultWeek(): Carbon
    {
        $monday = today()->startOfWeek(CarbonInterface::MONDAY);
        $remaining = SchoolCalendar::days($monday)
            ->contains(fn (array $day): bool => $day['off'] === null && $day['date']->gte(today()));

        return $remaining ? $monday : SchoolCalendar::nearestWorkingWeek($monday, 1);
    }
}
