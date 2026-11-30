<?php

namespace App\Http\Controllers\Site;

use App\Models\Exam;
use App\Models\File;
use App\Models\SchoolClass;
use App\Support\ExamSchedule;
use App\Support\ExamScheduleExport;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Распоред писмених и контролних задатака. Провере које професори закажу
 * у панелу одмах се виде овде, поређане по недељама.
 */
class ExamScheduleController extends SiteController
{
    public function __invoke(Request $request): View
    {
        $classes = SchoolClass::query()->ordered()->get();

        $classId = $this->queryId($request, 'odeljenje');
        $schoolClass = $classId ? $classes->firstWhere('id', $classId) : null;

        $weeks = ExamScheduleExport::exams(today(), today()->addMonths(6), $schoolClass?->id)
            ->groupBy(fn (Exam $exam): string => $exam->date->copy()->startOfWeek(CarbonInterface::MONDAY)->format('Y-m-d'));

        return view('site.exams.index', [
            'weeks' => $weeks,
            'classes' => $classes,
            'schoolClass' => $schoolClass,
            'maxPerDay' => ExamSchedule::MAX_PER_DAY,
            'maxPerWeek' => ExamSchedule::MAX_PER_WEEK,
            'spreadsheet' => File::query()
                ->where('slug', ExamScheduleExport::PUBLISHED_SLUG)
                ->where('is_active', true)
                ->first(),
        ]);
    }
}
