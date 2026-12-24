{{--
    Део 2: Почетна страница, по макети: увод са издвојеним чланцима, брзи линкови,
    новости, догађаји, смерови и упис, о школи, пројекти и подкаст, галерија, признања.
    Чланци, догађаји, пројекти, галерије и брзи линкови су из панела;
    стални текстови (смерови, упис, историја, подкаст) су у config/gimza.php → home.
--}}
@extends('site.layout')

@use('App\Support\Srpski')

@section('content')
    @admin
        @push('admin-links')
            <a href="{{ \App\Filament\Resources\Articles\ArticleResource::getUrl('create') }}">Нови чланак</a>
        @endpush
    @endadmin

    {{-- Увод --}}
    <section class="hero">
        <div class="wrap hero-grid">
            <div>
                <p class="hero-kicker">{{ $home['hero']['kicker'] }}</p>
                <h1>{{ config('gimza.school.name') }}</h1>
                <p class="hero-lead">{{ $home['hero']['lead'] }}</p>
                <div class="hero-actions">
                    <a href="#upis" class="btn btn-primary">Упис у први разред</a>
                    <a href="#o-skoli" class="btn btn-secondary">Упознај школу</a>
                </div>
                @if (filled($home['hero']['quote'] ?? null))
                    <p class="hero-quote">{{ $home['hero']['quote'] }} <cite>{{ $home['hero']['quote_author'] }}</cite></p>
                @endif
            </div>

            @if ($featured->isNotEmpty())
                {{-- Издвојени чланци (поље „Издвојено на почетној страни“), без аутоматског листања. --}}
                <div @class(['banner', 'is-single' => $featured->count() === 1]) role="region" aria-roledescription="карусел" aria-label="Издвојено" data-banner>
                    @foreach ($featured as $article)
                        <article @class(['slide', 'active' => $loop->first]) id="izdvojeno-{{ $loop->iteration }}" @if ($featured->count() > 1) role="tabpanel" aria-label="{{ $loop->iteration }} од {{ $featured->count() }}" @endif>
                            <div class="slide-media">
                                @if ($article->image_url)
                                    <img src="{{ $article->image_url }}" alt="" @unless ($loop->first) loading="lazy" @endunless>
                                @endif
                            </div>
                            @unless ($article->image_url)
                                <div class="slide-years" aria-hidden="true"><span>{{ config('gimza.school.founded') }}</span><i></i><span>{{ now()->year }}</span></div>
                            @endunless
                            <span class="chip">{{ $article->category?->name ?? $article->type->getLabel() }}</span>
                            <h2>{{ $article->title }}</h2>
                            @if ($article->excerpt !== '')
                                <p>{{ $article->excerpt }}</p>
                            @endif
                            <a href="{{ $article->url }}" class="slide-link"><span class="sr-only">Прочитај: {{ $article->title }}</span></a>
                        </article>
                    @endforeach

                    @if ($featured->count() > 1)
                        <div class="banner-controls">
                            <div class="banner-dots" role="tablist" aria-label="Изабери издвојену вест">
                                @foreach ($featured as $article)
                                    <button type="button" role="tab" aria-selected="{{ $loop->first ? 'true' : 'false' }}" aria-controls="izdvojeno-{{ $loop->iteration }}" aria-label="Вест {{ $loop->iteration }}"></button>
                                @endforeach
                            </div>
                            <div class="banner-arrows">
                                <button type="button" data-banner-prev aria-label="Претходна вест"><x-site-icon name="arrow-left" /></button>
                                <button type="button" data-banner-next aria-label="Следећа вест"><x-site-icon name="arrow" /></button>
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </section>

    {{-- Брзи линкови (Сајт → Мени → „Брзи линкови на почетној“) --}}
    @if ($quickLinks->isNotEmpty())
        <section class="quick" aria-label="Брзи линкови">
            <div class="wrap">
                <ul class="quick-grid">
                    @foreach ($quickLinks as $item)
                        <li>
                            <a href="{{ $item->href }}" class="quick-link" @if ($item->opensInNewTab()) target="_blank" rel="noopener" @endif>
                                <span class="quick-icon"><x-site-icon :name="$item->icon ?: 'arrow'" /></span>
                                <span>{{ $item->label }}@if ($item->note)<small>{{ $item->note }}</small>@endif @if ($item->opensInNewTab())<span class="sr-only"> (отвара се у новом прозору)</span>@endif</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- Новости --}}
    <section class="section section-white" id="novosti" aria-labelledby="novosti-naslov">
        <div class="wrap">
            <div class="section-head">
                <div>
                    <h2 id="novosti-naslov">Новости</h2>
                    <p>Такмичења, пројекти и свакодневица школе.</p>
                </div>
                <a href="{{ route('vesti.index') }}" class="text-link">Све новости <x-site-icon name="arrow" /></a>
            </div>

            @if ($lead = $news->first())
                <div class="news-grid">
                    <a href="{{ $lead->url }}" class="news-lead">
                        @include('site.partials.article-media', ['article' => $lead])
                        <div class="news-lead-body">
                            <div class="meta">
                                <span class="chip">{{ $lead->category?->name ?? $lead->type->getLabel() }}</span>
                                <time datetime="{{ $lead->published_at?->toDateString() }}">{{ Srpski::date($lead->published_at) }}</time>
                            </div>
                            <h3>{{ $lead->title }}</h3>
                            @if ($lead->excerpt !== '')
                                <p>{{ $lead->excerpt }}</p>
                            @endif
                        </div>
                    </a>

                    @if ($news->count() > 1)
                        <div class="news-list">
                            @foreach ($news->skip(1) as $article)
                                @include('site.partials.news-item', ['article' => $article])
                            @endforeach
                        </div>
                    @endif
                </div>
            @else
                <p class="empty">Још нема објављених вести.</p>
            @endif
        </div>
    </section>

    {{-- Догађаји --}}
    <section class="section" id="dogadjaji" aria-labelledby="dogadjaji-naslov">
        <div class="wrap">
            <div class="section-head">
                <div>
                    <h2 id="dogadjaji-naslov">Догађаји</h2>
                    <p>Шта нас очекује у наредним недељама.</p>
                </div>
                <a href="{{ route('dogadjaji.index') }}" class="text-link">Сви догађаји <x-site-icon name="arrow" /></a>
            </div>

            @if ($events->isNotEmpty())
                <ul class="events-grid">
                    @foreach ($events as $event)
                        <li>@include('site.partials.event', ['event' => $event])</li>
                    @endforeach
                </ul>
            @else
                <p class="empty">Тренутно нема најављених догађаја.</p>
            @endif
        </div>
    </section>

    {{-- Смерови и упис --}}
    <section class="section section-white" id="upis" aria-labelledby="upis-naslov">
        <div class="wrap">
            <div class="section-head">
                <div>
                    <h2 id="upis-naslov">Смерови и упис</h2>
                    <p>{{ $home['tracks']['lead'] }}</p>
                </div>
                @if ($enrolUrl)
                    <a href="{{ $enrolUrl }}" class="text-link">Све о упису <x-site-icon name="arrow" /></a>
                @endif
            </div>

            <div class="tracks">
                @foreach ($home['tracks']['items'] as $track)
                    <a href="{{ $enrolUrl ?: '#upis' }}" class="track">
                        <div class="track-top">
                            <span class="track-icon"><x-site-icon :name="$track['icon']" /></span>
                            @if (filled($track['note'] ?? null))
                                <span class="chip">{{ $track['note'] }}</span>
                            @endif
                        </div>
                        <h3>{{ $track['title'] }}</h3>
                        <p>{{ $track['text'] }}</p>
                        <dl>
                            <div><dt>Места</dt><dd>{{ $track['places'] }}</dd></div>
                            <div><dt>Шифра</dt><dd>{{ $track['code'] }}</dd></div>
                        </dl>
                    </a>
                @endforeach
            </div>

            <div class="enrol">
                <div>
                    <h3>{{ $home['enrol']['title'] }}</h3>
                    <p>{{ $home['enrol']['text'] }}</p>
                    <div class="enrol-actions">
                        <a href="{{ $home['enrol']['portal'] }}" class="btn btn-blue" target="_blank" rel="noopener">Пријави се на порталу<span class="sr-only"> (отвара се у новом прозору)</span></a>
                        @if ($enrolUrl)
                            <a href="{{ $enrolUrl }}" class="btn btn-secondary">Услови и рокови</a>
                        @endif
                    </div>
                </div>
                <div class="score">
                    <h4>{{ $home['enrol']['score_title'] }}</h4>
                    <div class="score-bar" aria-hidden="true"><i></i><i></i></div>
                    <ul class="score-rows">
                        @foreach ($home['enrol']['score'] as [$label, $points])
                            <li>{{ $label }} <b>{{ $points }}</b></li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </section>

    {{-- О школи --}}
    <section class="section section-ink about" id="o-skoli" aria-labelledby="o-skoli-naslov">
        <div class="wrap">
            <div class="about-grid">
                <div class="about-text">
                    <h2 id="o-skoli-naslov">{{ $home['about']['title'] }}</h2>
                    <p>{{ $home['about']['text'] }}</p>
                    @if (filled($home['about']['link'] ?? null))
                        <a href="{{ $home['about']['link'] }}" class="text-link">Прочитај историју Гимназије <x-site-icon name="arrow" /></a>
                    @endif

                    @if (! empty($home['about']['alumni']))
                        <div class="alumni">
                            <h3>Гимназију су похађали</h3>
                            <ul>
                                @foreach ($home['about']['alumni'] as $name)
                                    <li>{{ $name }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>

                <ol class="timeline">
                    @foreach ($home['about']['timeline'] as [$year, $title, $text])
                        <li><b>{{ $year }}</b><div><h3>{{ $title }}</h3><p>{{ $text }}</p></div></li>
                    @endforeach
                </ol>
            </div>
        </div>
    </section>

    {{-- Пројекти и подкаст --}}
    <section class="section" id="projekti" aria-labelledby="projekti-naslov">
        <div class="wrap">
            <div class="section-head">
                <div>
                    <h2 id="projekti-naslov">Пројекти</h2>
                    <p>{{ $home['projects_lead'] }}</p>
                </div>
                @if ($projectsUrl)
                    <a href="{{ $projectsUrl }}" class="text-link">Сви пројекти <x-site-icon name="arrow" /></a>
                @endif
            </div>

            <div class="split">
                @if ($projects->isNotEmpty())
                    <div class="projects">
                        @foreach ($projects as $project)
                            <a href="{{ $project->url }}" class="project">
                                <h3>{{ $project->title }}</h3>
                                @if ($project->excerpt !== '')
                                    <p>{{ \Illuminate\Support\Str::limit($project->excerpt, 120) }}</p>
                                @endif
                            </a>
                        @endforeach
                    </div>
                @else
                    <p class="empty">Пројекти се ускоро додају.</p>
                @endif

                @if (! empty($home['podcast']['episodes']))
                    <aside class="podcast" id="podkast" aria-labelledby="podkast-naslov">
                        <h3 id="podkast-naslov">{{ $home['podcast']['title'] }}</h3>
                        <p>{{ $home['podcast']['text'] }}</p>
                        <div class="episodes">
                            @foreach ($home['podcast']['episodes'] as [$title, $note, $url])
                                @php($external = str_starts_with($url, 'http'))
                                <a href="{{ $url }}" class="episode" @if ($external) target="_blank" rel="noopener" @endif>
                                    <span class="play"><x-site-icon name="play" /></span>
                                    <span>{{ $title }}<small>{{ $note }}</small>@if ($external)<span class="sr-only"> (отвара се у новом прозору)</span>@endif</span>
                                </a>
                            @endforeach
                        </div>
                    </aside>
                @endif
            </div>
        </div>
    </section>

    {{-- Галерија: четири најновије галерије --}}
    @if ($galleries->isNotEmpty())
        <section class="section section-white" id="galerija" aria-labelledby="galerija-naslov">
            <div class="wrap">
                <div class="section-head">
                    <div>
                        <h2 id="galerija-naslov">Из галерије</h2>
                        <p>Екскурзије, прославе и такмичења кроз фотографије.</p>
                    </div>
                    <a href="{{ route('galerija.index') }}" class="text-link">Цела галерија <x-site-icon name="arrow" /></a>
                </div>
                <ul class="albums">
                    @foreach ($galleries as $gallery)
                        <li>@include('site.partials.album', ['gallery' => $gallery])</li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- Признања --}}
    @if (filled($home['labels']['title'] ?? null))
        <section class="labels" aria-label="Признања">
            <div class="wrap">
                <p><strong>{{ $home['labels']['title'] }}</strong>{{ $home['labels']['text'] }}</p>
                @if (! empty($home['labels']['images']))
                    <ul>
                        @foreach ($home['labels']['images'] as [$src, $alt])
                            <li><img src="{{ $src }}" alt="{{ $alt }}" loading="lazy" onerror="this.closest('li').remove()"></li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>
    @endif
@endsection
