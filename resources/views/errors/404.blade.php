{{-- Страница „Није пронађено“ у изгледу сајта. --}}
@extends('site.layout')

@section('title', 'Страница није пронађена')

@section('content')
    <header class="page-hero">
        <div class="wrap">
            <h1>Страница није пронађена</h1>
            <p class="page-lead">На овој адреси нема странице. Проверите да ли је адреса добро укуцана или потражите оно што вам треба међу новостима.</p>
        </div>
    </header>

    <div class="page-body">
        <div class="wrap">
            <form class="filters filters-simple" action="{{ route('vesti.index') }}" method="get" role="search">
                <div class="field field-search">
                    <label for="pretraga-404">Претражи новости</label>
                    <input class="input input-search" id="pretraga-404" type="search" name="pretraga" placeholder="ћирилицом или латиницом">
                </div>
                <div class="filters-actions">
                    <button class="btn btn-primary" type="submit">Тражи</button>
                    <a class="btn btn-secondary" href="{{ route('home') }}">Иди на насловну</a>
                </div>
            </form>
        </div>
    </div>
@endsection
