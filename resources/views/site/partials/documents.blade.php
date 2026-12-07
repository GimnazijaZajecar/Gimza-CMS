{{-- Документа уз чланак, увек последња ставка чланка. Параметар: $files. --}}
<section class="article-section" aria-label="Документа">
    <h2>Документа</h2>
    <ul class="documents">
        @foreach ($files as $file)
            <li>
                <a class="document" href="{{ $file->url }}" target="_blank" rel="noopener">
                    <span class="document-icon" aria-hidden="true">{{ $file->extension ?: 'ФАЈЛ' }}</span>
                    <span class="document-body">
                        <span class="document-title">{{ $file->title }}</span>
                        <span class="document-meta">{{ collect([$file->extension, $file->human_size])->filter()->join(', ') }}<span class="sr-only"> (отвара се у новом прозору)</span></span>
                    </span>
                    <x-site-icon name="download" />
                </a>
            </li>
        @endforeach
    </ul>
</section>
