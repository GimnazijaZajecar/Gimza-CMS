<?php

namespace App\Http\Controllers\Site;

use App\Models\File;
use App\Support\Srpski;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Део 7: Документа за преузимање.
 */
class DocumentController extends SiteController
{
    public function index(): View
    {
        $files = File::query()->where('is_active', true)->get();

        return view('site.documents.index', [
            'files' => Srpski::sort($files, fn (File $file): string => $file->title),
        ]);
    }

    /**
     * Отвара документ у прегледачу (PDF) или га преузима (Word, Excel...).
     */
    public function show(Request $request, string $slug): StreamedResponse
    {
        $file = File::query()->where('slug', $slug)->firstOrFail();

        abort_unless($file->is_active || $this->canPreview($request), 404);
        abort_unless(filled($file->path) && Storage::disk('public')->exists($file->path), 404);

        return Storage::disk('public')->response($file->path, $file->file_name ?: basename($file->path));
    }
}
