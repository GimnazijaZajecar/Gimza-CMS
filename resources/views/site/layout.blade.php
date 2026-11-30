{{--
    Део 1: Заједнички оквир сајта (заглавље са менијем и подножје).
    Мени и подаци о школи стижу из AppServiceProvider-а (View::composer).
--}}
@php
    // Додаје време измене фајла у адресу, да прегледач увек учита најновији CSS и JS.
    $asset = fn (string $path): string => asset($path).'?v='.(@filemtime(public_path($path)) ?: '1');
@endphp
<!DOCTYPE html>
<html lang="sr-Cyrl" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@hasSection('title')@yield('title') – @endif{{ $school['name'] }}</title>
    <meta name="description" content="@yield('description', $school['name'].', основана '.$school['founded'].'. године, прва средња школа у источној Србији.')">
    <link rel="preload" href="{{ asset('fonts/site/vollkorn-cyrillic-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/site/source-sans-3-cyrillic-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ $asset('css/site.css') }}">
    <script>document.documentElement.classList.replace('no-js', 'js');</script>
    <script src="{{ $asset('js/site.js') }}" defer></script>
</head>
<body>
    <a class="skip-link" href="#sadrzaj">Пређи на садржај</a>

    @auth
        @include('site.partials.admin-bar')
    @endauth

    <header class="masthead">
        <div class="container masthead-top">
            <a class="wordmark" href="{{ route('home') }}">
                <span class="wordmark-name">{{ $school['name'] }}</span>
                <span class="wordmark-note">основана {{ $school['founded'] }}. године</span>
            </a>

            <form class="header-search" action="{{ route('vesti.index') }}" method="get" role="search">
                <label class="visually-hidden" for="pretraga-zaglavlje">Претражи вести</label>
                <input id="pretraga-zaglavlje" type="search" name="pretraga" placeholder="Претражи вести">
                <button type="submit">Тражи</button>
            </form>

            <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="glavni-meni">Мени</button>
        </div>

        <nav class="nav" id="glavni-meni" aria-label="Главни мени">
            <div class="container">
                <ul class="nav-list">
                    @foreach ($mainMenu as $item)
                        <li @class([
                            'nav-item',
                            'has-children' => $item->children->isNotEmpty(),
                            'is-current' => $item->isCurrent() || $item->hasCurrentChild(),
                        ])>
                            @include('site.partials.menu-link', ['item' => $item, 'class' => 'nav-link'])

                            @if ($item->children->isNotEmpty())
                                <ul class="nav-sub">
                                    @foreach ($item->children as $child)
                                        <li>@include('site.partials.menu-link', ['item' => $child, 'class' => 'nav-sub-link'])</li>
                                    @endforeach
                                </ul>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </nav>
    </header>

    <main id="sadrzaj">
        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container footer-grid">
            <section class="footer-school" aria-label="Подаци о школи">
                <p class="footer-name">{{ $school['name'] }}</p>
                <address>
                    {{ $school['address'] }}<br>
                    {{ $school['city'] }}<br>
                    Телефон: <a href="tel:+381{{ ltrim(preg_replace('/\D/', '', $school['phone']), '0') }}">{{ $school['phone'] }}</a><br>
                    Имејл: <a href="mailto:{{ $school['email'] }}">{{ $school['email'] }}</a>
                </address>
            </section>

            @if ($footerMenu->isNotEmpty())
                <nav class="footer-links" aria-labelledby="podnozje-linkovi">
                    <h2 class="footer-heading" id="podnozje-linkovi">Корисни линкови</h2>
                    <ul>
                        @foreach ($footerMenu as $item)
                            <li>@include('site.partials.menu-link', ['item' => $item, 'class' => 'footer-link'])</li>
                        @endforeach
                    </ul>
                </nav>
            @endif

            <section class="footer-about" aria-labelledby="o-sajtu">
                <h2 class="footer-heading" id="o-sajtu">О овом сајту</h2>
                <p>Ово је пробна верзија новог школског сајта. Све што уредници унесу у панел за уређивање овде се појављује чим се сачува.</p>
                <a href="{{ url('/admin') }}">Пријава за уреднике</a>
            </section>
        </div>

        <div class="container footer-bottom">
            © {{ now()->year }} {{ $school['name'] }}
        </div>
    </footer>
</body>
</html>
