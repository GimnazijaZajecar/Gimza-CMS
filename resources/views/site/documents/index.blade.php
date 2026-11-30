{{-- Део 7: Документа за преузимање (Садржај сајта → Документа у панелу). --}}
@extends('site.layout')

@section('title', 'Документа')

@section('content')
    @admin
        @push('admin-links')
            <a href="{{ \App\Filament\Resources\Files\FileResource::getUrl('create') }}">Додај документ</a>
        @endpush
    @endadmin

    <div class="container page">
        <header class="page-head">
            <h1>Документа</h1>
            <p class="lead">Правилници, планови рада и остала школска документа за преузимање.</p>
        </header>

        @if ($files->isEmpty())
            <p class="empty">Још нема објављених докумената.</p>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Документ</th>
                        <th scope="col">Врста</th>
                        <th scope="col">Величина</th>
                        <th scope="col">Последња измена</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($files as $file)
                        <tr>
                            <td data-label="Документ"><a href="{{ route('dokumenta.show', $file->slug) }}">{{ $file->title }}</a></td>
                            <td data-label="Врста"><span class="file-type">{{ $file->extension }}</span></td>
                            <td data-label="Величина">{{ $file->human_size }}</td>
                            <td data-label="Последња измена">{{ $file->updated_at?->format('d.m.Y.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
