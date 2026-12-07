{{-- Избор одељења и правила распореда, изнад табеле. --}}
@use('App\Models\SchoolClass')
@use('App\Support\Srpski')
@php
    $words = [1 => 'једну', 2 => 'две', 3 => 'три', 4 => 'четири', 5 => 'пет'];
    $perDay = ($words[$maxPerDay] ?? $maxPerDay).' '.Srpski::plural($maxPerDay, 'проверу', 'провере', 'провера', withCount: false);
    $perWeek = ($words[$maxPerWeek] ?? $maxPerWeek).' '.Srpski::plural($maxPerWeek, 'проверу', 'провере', 'провера', withCount: false);
@endphp
<div class="exam-tools">
    <div class="exam-pick">
        <form action="{{ route('raspored-provera') }}" method="get">
            <div class="field">
                <label for="odeljenje">Одељење</label>
                <select class="select" id="odeljenje" name="odeljenje" data-autosubmit>
                    <option value="">Сва одељења, по недељама</option>
                    @foreach ($classes->groupBy('grade') as $grade => $group)
                        <optgroup label="{{ SchoolClass::GRADES[$grade] ?? $grade }} разред">
                            @foreach ($group as $option)
                                <option value="{{ $option->id }}" @selected($schoolClass?->is($option))>{{ $option->name }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>
            <button class="btn btn-primary filters-submit-auto" type="submit">Прикажи</button>
        </form>
        <p>
            @if ($schoolClass)
                Табела приказује све радне недеље полугодишта за одељење {{ $schoolClass->name }}.
            @else
                Изаберите одељење да видите све његове провере у полугодишту.
            @endif
        </p>
    </div>

    <aside class="rules" aria-labelledby="pravila">
        <h2 id="pravila">Правила распореда</h2>
        <ul>
            <li>Одељење има највише {{ $perDay }} дневно и {{ $perWeek }} у радној недељи.</li>
            <li>Провере се заказују само у радним недељама: радним данима полугодишта, ван распуста и ненаставних дана.</li>
        </ul>
        @if ($spreadsheet)
            <a class="text-link" href="{{ $spreadsheet['url'] }}"><x-site-icon name="download" />Преузми распоред у Excel табели</a>
        @endif
    </aside>
</div>
