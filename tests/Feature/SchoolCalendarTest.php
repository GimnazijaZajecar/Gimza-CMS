<?php

namespace Tests\Feature;

use App\Enums\ExamType;
use App\Models\Exam;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use App\Support\ExamSchedule;
use App\Support\SchoolCalendar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Школски календар: провере се заказују само у радним недељама
 * (радним данима полугодишта, ван распуста и ненаставних дана).
 */
class SchoolCalendarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Календар средњих школа за 2026/27. (Правилник Министарства просвете).
        config(['gimza.calendar' => [
            'semesters' => [
                ['name' => 'прво полугодиште', 'start' => '2026-09-01', 'end' => '2026-12-31'],
                ['name' => 'друго полугодиште', 'start' => '2027-01-18', 'end' => '2027-06-18'],
            ],
            'breaks' => [
                ['name' => 'јесењи распуст', 'start' => '2026-11-11', 'end' => '2026-11-13'],
                ['name' => 'зимски распуст', 'start' => '2027-01-04', 'end' => '2027-01-15'],
                ['name' => 'сретењски распуст', 'start' => '2027-02-15', 'end' => '2027-02-19'],
                ['name' => 'пролећни распуст', 'start' => '2027-04-30', 'end' => '2027-05-04'],
            ],
            'days_off' => ['2026-12-31' => 'радни, ненаставни дан', '2027-01-27' => 'Свети Сава'],
            'last_day_by_grade' => [4 => '2027-05-21'],
        ]]);
    }

    public function test_days_without_classes_have_a_reason(): void
    {
        $reason = fn (string $date, ?int $grade = null): ?string => SchoolCalendar::dayOffReason(Carbon::parse($date), $grade);

        $this->assertNull($reason('2026-10-08'));
        $this->assertSame('јесењи распуст', $reason('2026-11-12'));
        $this->assertSame('радни, ненаставни дан', $reason('2026-12-31'));
        $this->assertSame('зимски распуст', $reason('2027-01-05'));
        $this->assertSame('Свети Сава', $reason('2027-01-27'));
        $this->assertSame('летњи распуст', $reason('2026-08-31'));
        $this->assertSame('летњи распуст', $reason('2027-07-12'));

        // IV разред гимназије завршава наставу раније.
        $this->assertNull($reason('2027-05-28', 3));
        $this->assertSame('IV разред завршава наставу 21.5.2027', $reason('2027-05-28', 4));

        // За школску годину без унетог календара важи само „понедељак–петак“.
        $this->assertNull($reason('2027-10-06'));
        $this->assertTrue(SchoolCalendar::isTeachingDay(Carbon::parse('2027-10-06')));
        $this->assertFalse(SchoolCalendar::isTeachingDay(Carbon::parse('2027-10-09')));
    }

    public function test_working_weeks_skip_breaks_and_are_numbered_within_the_semester(): void
    {
        $first = SchoolCalendar::weeks(SchoolCalendar::semester(Carbon::parse('2026-10-07')));
        $second = SchoolCalendar::weeks(SchoolCalendar::semester(Carbon::parse('2027-03-01')));

        $this->assertCount(18, $first);
        $this->assertSame('2026-08-31', $first->first()['monday']->toDateString());
        $this->assertSame('летњи распуст', $first->first()['days']->first()['off']);
        $this->assertSame(6, SchoolCalendar::weekNumber(Carbon::parse('2026-10-07')));
        $this->assertSame(11, SchoolCalendar::weekNumber(Carbon::parse('2026-11-09')));

        // Сретењски распуст (15–19. фебруар) није радна недеља и не броји се.
        $this->assertNull(SchoolCalendar::weekNumber(Carbon::parse('2027-02-16')));
        $this->assertSame(4, SchoolCalendar::weekNumber(Carbon::parse('2027-02-12')));
        $this->assertSame(5, SchoolCalendar::weekNumber(Carbon::parse('2027-02-22')));
        $this->assertCount(21, $second);

        $this->assertSame('2027-02-22', SchoolCalendar::nearestWorkingWeek(Carbon::parse('2027-02-08'), 1)->toDateString());
        $this->assertSame('2027-01-18', SchoolCalendar::nearestWorkingWeek(Carbon::parse('2026-12-28'), 1)->toDateString());
        $this->assertSame('2026-12-28', SchoolCalendar::nearestWorkingWeek(Carbon::parse('2027-01-18'), -1)->toDateString());
        $this->assertSame('28. септембар – 2. октобар', SchoolCalendar::weekRange(Carbon::parse('2026-09-28')));
        $this->assertSame('14–18. децембар', SchoolCalendar::weekRange(Carbon::parse('2026-12-14')));
    }

    public function test_exams_can_only_be_scheduled_on_teaching_days(): void
    {
        $class = SchoolClass::create(['grade' => 4, 'section' => 1]);
        $other = SchoolClass::create(['grade' => 2, 'section' => 1]);

        $this->assertStringContainsString('јесењи распуст', ExamSchedule::check($class->id, '2026-11-12'));
        $this->assertStringContainsString('Свети Сава', ExamSchedule::check($class->id, '2027-01-27'));
        $this->assertStringContainsString('IV разред завршава наставу', ExamSchedule::check($class->id, '2027-06-01'));
        $this->assertNull(ExamSchedule::check($other->id, '2027-06-01'));
        $this->assertNull(ExamSchedule::check($class->id, '2026-11-10'));

        // Календар у формулару не нуди дане без наставе.
        $unavailable = ExamSchedule::unavailableDates($class->id, Carbon::parse('2026-11-09'), Carbon::parse('2026-11-16'));
        $this->assertSame(['2026-11-11', '2026-11-12', '2026-11-13', '2026-11-14', '2026-11-15'], $unavailable);

        // Иста провера се одбија и при чувању, без обзира на формулар.
        $this->expectException(ValidationException::class);

        Exam::create([
            'school_class_id' => $class->id,
            'subject_id' => Subject::create(['name' => 'Математика'])->id,
            'user_id' => User::factory()->create()->id,
            'type' => ExamType::Kontrolni,
            'date' => '2026-11-12',
        ]);
    }
}
