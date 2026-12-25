<?php

use App\Http\Controllers\Site\ArticleController;
use App\Http\Controllers\Site\EventController;
use App\Http\Controllers\Site\ExamScheduleController;
use App\Http\Controllers\Site\GalleryController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\NewsController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\SearchEngineController;
use App\Http\Controllers\Site\StaffController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Јавни (пробни) сајт
|--------------------------------------------------------------------------
|
| Сајт приказује садржај из CMS-а (/admin). Подела одговара деловима сајта
| из плана рада: 2 почетна, 3 вести, 4 догађаји, 5 колектив,
| 6 галерија и пројекти, 7 о школи. Део 1 (заглавље и подножје) је
| resources/views/site/layout.blade.php.
|
| Нове адресе додајте и у Page::RESERVED_SLUGS, да их страница из CMS-а не заклони.
|
*/

Route::get('/', HomeController::class)->name('home');

Route::get('/vesti', [NewsController::class, 'index'])->name('vesti.index');
Route::get('/vesti/{slug}', [ArticleController::class, 'show'])->name('vesti.show');

Route::get('/dogadjaji', [EventController::class, 'index'])->name('dogadjaji.index');
Route::get('/dogadjaji/{slug}', [ArticleController::class, 'show'])->name('dogadjaji.show');

Route::get('/kolektiv', StaffController::class)->name('kolektiv');

Route::get('/galerija', [GalleryController::class, 'index'])->name('galerija.index');
Route::get('/galerija/{slug}', [GalleryController::class, 'show'])->name('galerija.show');
Route::get('/projekti/{slug}', [ArticleController::class, 'show'])->name('projekti.show');

Route::get('/raspored-provera', ExamScheduleController::class)->name('raspored-provera');

// За претраживаче: robots.txt и мапа сајта.
Route::get('/robots.txt', [SearchEngineController::class, 'robots'])->name('robots');
Route::get('/sitemap.xml', [SearchEngineController::class, 'sitemap'])->name('sitemap');

// Све остале адресе: странице из CMS-а (/o-skoli, /upis, /kontakt...).
Route::fallback(PageController::class);
