<?php

use App\Support\Srpski;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Текст чланка за претрагу (латиница, без квачица), да претрага ради
 * и када се укуца ћирилицом и када се укуца латиницом.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table): void {
            $table->text('search_text')->nullable()->after('description');
        });

        DB::table('articles')->orderBy('id')->each(function (object $article): void {
            DB::table('articles')->where('id', $article->id)->update([
                'search_text' => Srpski::searchKey("{$article->title} {$article->description} {$article->event_location}"),
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table): void {
            $table->dropColumn('search_text');
        });
    }
};
