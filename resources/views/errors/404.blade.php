{{-- Страница „Није пронађено“ у изгледу сајта. --}}
@extends('site.layout')

@section('title', 'Страница није пронађена')

@section('content')
    <div class="container page">
        <header class="page-head">
            <h1>Страница није пронађена</h1>
            <p class="lead">На овој адреси нема странице. Проверите да ли је адреса добро укуцана или наставите са насловне стране.</p>
        </header>

        <p class="button-row">
            <a class="button" href="{{ route('home') }}">Иди на насловну</a>
            <a class="button button-quiet" href="{{ route('vesti.index') }}">Погледај новости</a>
        </p>
    </div>
@endsection
