{{--
    Део 1: Заједнички оквир сајта: горња трака, заглавље са менијем, мени на
    телефону и подножје. Менији и подаци о школи стижу из AppServiceProvider-а
    (View::composer), а мени се уређује у панелу (Сајт → Мени).
--}}
@php
    // Додаје време измене фајла у адресу, да прегледач увек учита најновији CSS и JS.
    $asset = fn (string $path): string => asset($path).'?v='.(@filemtime(public_path($path)) ?: '1');
    $phoneHref = 'tel:+381'.ltrim(preg_replace('/\D/', '', $school['phone']), '0');

    // Ставке подножја са подставкама су колоне, остале иду у доњи ред.
    $footerColumns = $footerMenu->filter(fn ($item) => $item->children->isNotEmpty());
    $footerLinks = $footerMenu->filter(fn ($item) => $item->children->isEmpty());
@endphp
<!DOCTYPE html>
<html lang="sr-Cyrl" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        // Наслов и опис из странице (већ су безбедно записани), иначе подаци о школи.
        $pageTitle = trim($__env->yieldContent('title'));
        $description = trim($__env->yieldContent('description'))
            ?: ($pageTitle !== '' ? $pageTitle.' – '.e($school['name']) : e($school['name'].', основана '.$school['founded'].'. године. Новости, упис, распореди и документа школе.'));
        $shareImage = trim($__env->yieldContent('share_image')) ?: e(asset('images/podeli.png'));
    @endphp
    <title>{!! $pageTitle !== '' ? $pageTitle.' – ' : '' !!}{{ $school['name'] }}</title>
    <meta name="description" content="{!! $description !!}">
    <link rel="canonical" href="{{ url()->current() }}">
    @unless (\App\Support\SearchEngines::indexable(request()))
        <meta name="robots" content="noindex, nofollow">
    @endunless
    {{-- Преглед кад се линк подели на Facebook-у, Viber-у или WhatsApp-у. --}}
    <meta property="og:site_name" content="{{ $school['name'] }}">
    <meta property="og:locale" content="sr_RS">
    <meta property="og:type" content="@yield('share_type', 'website')">
    <meta property="og:title" content="{!! $pageTitle !== '' ? $pageTitle : e($school['name']) !!}">
    <meta property="og:description" content="{!! $description !!}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{!! $shareImage !!}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="theme-color" content="#0F172A">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('images/icon-192.png') }}">
    <link rel="preload" href="{{ asset('fonts/site/geologica-cyrillic-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/site/golos-text-cyrillic-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ $asset('css/site.css') }}">
    <script>document.documentElement.classList.replace('no-js', 'js');</script>
    <script src="{{ $asset('js/site.js') }}" defer></script>
</head>
<body>
    @include('site.partials.icons')

    <a href="#sadrzaj" class="skip">Пређи на садржај</a>

    @auth
        @include('site.partials.admin-bar')
    @endauth

    <aside class="utility" aria-label="Контакт школе">
        <div class="wrap">
            <div class="utility-info">
                <span><x-site-icon name="pin" />{{ $school['address'] }}, {{ $school['town'] }}</span>
                <a href="{{ $phoneHref }}"><x-site-icon name="phone" />{{ $school['phone'] }}</a>
            </div>

            @if ($topMenu->isNotEmpty())
                <nav class="utility-links" aria-label="Корисни линкови">
                    @foreach ($topMenu as $item)
                        @include('site.partials.menu-link', ['item' => $item, 'class' => ''])
                    @endforeach
                </nav>
            @endif
        </div>
    </aside>

    <header class="site-header">
        <div class="wrap">
            <a href="{{ route('home') }}" class="brand" @if (request()->routeIs('home')) aria-current="page" @endif>
                <span class="brand-logo" aria-hidden="true">
                    @if ($school['logo'])
                        <img src="{{ asset($school['logo']) }}" alt="">
                    @else
                        ГЗ
                    @endif
                </span>
                <span class="brand-name">{{ $school['name'] }}<small>основана {{ $school['founded'] }}. године</small></span>
            </a>

            <nav class="main-nav" aria-label="Главни мени">
                <ul class="nav-list">
                    @foreach ($mainMenu as $item)
                        <li class="nav-item">
                            @if ($item->children->isNotEmpty())
                                <button type="button" @class(['nav-link', 'is-current' => $item->isCurrent() || $item->hasCurrentChild()]) aria-expanded="false" aria-controls="meni-{{ $item->id }}" data-dropdown>
                                    {{ $item->label }}<x-site-icon name="chevron" />
                                </button>
                                <div class="dropdown" id="meni-{{ $item->id }}">
                                    @unless ($item->isSubmenuOnly())
                                        @include('site.partials.menu-link', ['item' => $item, 'class' => ''])
                                        <hr>
                                    @endunless
                                    @foreach ($item->children as $child)
                                        @include('site.partials.menu-link', ['item' => $child, 'class' => ''])
                                    @endforeach
                                </div>
                            @else
                                @include('site.partials.menu-link', ['item' => $item, 'class' => 'nav-link'])
                            @endif
                        </li>
                    @endforeach
                </ul>
            </nav>

            <div class="header-actions">
                <div class="nav-item header-search">
                    <button type="button" class="icon-btn" aria-expanded="false" aria-controls="pretraga-zaglavlje" aria-label="Претражи новости" data-dropdown>
                        <x-site-icon name="search" />
                    </button>
                    <div class="dropdown search-panel" id="pretraga-zaglavlje">
                        <form action="{{ route('vesti.index') }}" method="get" role="search">
                            <label for="pretraga-polje">Претражи новости</label>
                            <div class="search-row">
                                <input class="input input-search" id="pretraga-polje" type="search" name="pretraga" placeholder="нпр. такмичење или takmicenje">
                                <button class="btn btn-primary" type="submit">Тражи</button>
                            </div>
                        </form>
                    </div>
                </div>

                @if (filled($links['enrol'] ?? null))
                    <a href="{{ $links['enrol'] }}" class="btn btn-blue btn-sm">Упис</a>
                @endif

                <a href="#meni" class="icon-btn menu-btn" id="menuOpen" role="button" aria-label="Отвори мени" aria-expanded="false" aria-controls="meni">
                    <x-site-icon name="menu" />
                </a>
            </div>
        </div>
    </header>

    {{-- Мени на телефону и таблету. Ради и без JavaScript-а (адреса #meni). --}}
    <div class="drawer" id="meni">
        <a href="#" class="drawer-backdrop" data-close tabindex="-1" aria-hidden="true"></a>
        <div class="drawer-panel" role="dialog" aria-modal="true" aria-label="Главни мени">
            <div class="drawer-head">
                <strong>Мени</strong>
                <a href="#" class="icon-btn" role="button" data-close aria-label="Затвори мени"><x-site-icon name="close" /></a>
            </div>
            <nav class="drawer-body" aria-label="Главни мени">
                <form class="drawer-search" action="{{ route('vesti.index') }}" method="get" role="search">
                    <label class="sr-only" for="pretraga-meni">Претражи новости</label>
                    <input class="input input-search" id="pretraga-meni" type="search" name="pretraga" placeholder="Претражи новости">
                </form>

                @foreach ($mainMenu as $item)
                    @if ($item->children->isNotEmpty())
                        <details @if ($item->hasCurrentChild()) open @endif>
                            <summary>{{ $item->label }}<x-site-icon name="chevron" /></summary>
                            <ul>
                                @unless ($item->isSubmenuOnly())
                                    <li>@include('site.partials.menu-link', ['item' => $item, 'class' => ''])</li>
                                @endunless
                                @foreach ($item->children as $child)
                                    <li>@include('site.partials.menu-link', ['item' => $child, 'class' => ''])</li>
                                @endforeach
                            </ul>
                        </details>
                    @else
                        @include('site.partials.menu-link', ['item' => $item, 'class' => ''])
                    @endif
                @endforeach
            </nav>
            <div class="drawer-foot">
                @if (filled($links['enrol'] ?? null))
                    <a href="{{ $links['enrol'] }}" class="btn btn-primary">Упис у први разред</a>
                @endif
                @if (filled($links['esdnevnik'] ?? null))
                    <a href="{{ $links['esdnevnik'] }}" class="btn btn-secondary" target="_blank" rel="noopener">Отвори есДневник<span class="sr-only"> (отвара се у новом прозору)</span></a>
                @endif
            </div>
        </div>
    </div>

    <main id="sadrzaj">
        @yield('content')
    </main>

    <footer class="site-footer" id="podnozje">
        <div class="wrap">
            <div class="footer-grid" style="--footer-cols: {{ max(1, $footerColumns->count()) }}">
                <div class="footer-school">
                    <p class="footer-brand">{{ $school['name'] }}</p>
                    <p class="footer-about">{{ $school['about'] }}</p>
                    <h2 class="footer-contact-title" id="kontakt">Контакт</h2>
                    <ul class="contact-list">
                        <li><x-site-icon name="pin" /><span>{{ $school['address'] }}<span class="sr-only">, </span><br>{{ $school['city'] }}</span></li>
                        <li><x-site-icon name="phone" /><a href="{{ $phoneHref }}">{{ $school['phone'] }}</a></li>
                        <li><x-site-icon name="mail" /><a href="mailto:{{ $school['email'] }}">{{ $school['email'] }}</a></li>
                    </ul>
                </div>

                @foreach ($footerColumns as $column)
                    <nav aria-labelledby="podnozje-{{ $column->id }}">
                        <h2 id="podnozje-{{ $column->id }}">{{ $column->label }}</h2>
                        <ul>
                            @foreach ($column->children as $child)
                                <li>@include('site.partials.menu-link', ['item' => $child, 'class' => ''])</li>
                            @endforeach
                        </ul>
                    </nav>
                @endforeach
            </div>

            <div class="footer-bottom">
                <span>© {{ now()->year }} {{ $school['name'] }}</span>
                <ul>
                    @foreach ($footerLinks as $item)
                        <li>@include('site.partials.menu-link', ['item' => $item, 'class' => ''])</li>
                    @endforeach
                    @guest
                        <li><a href="{{ url('/admin') }}">Пријава за уреднике</a></li>
                    @endguest
                </ul>
            </div>
        </div>
    </footer>
</body>
</html>
