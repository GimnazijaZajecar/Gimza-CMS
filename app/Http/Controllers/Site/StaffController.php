<?php

namespace App\Http\Controllers\Site;

use App\Enums\UserRole;
use App\Models\Subject;
use App\Models\User;
use App\Support\Srpski;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Део 5: Наставници (колектив). Списак се прави од корисничких налога
 * са улогом „Професор“, па нови налог одмах види и посетилац сајта.
 */
class StaffController extends SiteController
{
    public function __invoke(Request $request): View
    {
        $subjects = Srpski::sort(Subject::query()->has('staff')->get(), fn (Subject $subject): string => $subject->name);

        $subjectId = $this->queryId($request, 'predmet');
        $subject = $subjectId ? $subjects->firstWhere('id', $subjectId) : null;

        $staff = User::query()
            ->where('role', UserRole::Profesor)
            ->where('is_active', true)
            ->when($subject, fn (Builder $query) => $query->whereHas('subjects', fn (Builder $query) => $query->whereKey($subject->id)))
            ->with('subjects')
            ->get();

        return view('site.staff.index', [
            'staff' => Srpski::sort($staff, fn (User $user): string => "{$user->last_name} {$user->first_name}"),
            'subjects' => $subjects,
            'subject' => $subject,
        ]);
    }
}
