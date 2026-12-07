<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Документ припада чланку и приказује се на дну тог чланка.
 * Нема своју страницу на сајту.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('files', function (Blueprint $table): void {
            $table->foreignId('article_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->unsignedInteger('order')->default(0)->after('size');
        });
    }

    public function down(): void
    {
        Schema::table('files', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('article_id');
            $table->dropColumn('order');
        });
    }
};
