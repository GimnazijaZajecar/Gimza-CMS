<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Текст за претрагу дугих страница са старог сајта (нпр. финансијски извештаји у табели)
 * не стаје у TEXT колону у MySQL-у (64 KB).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table): void {
            $table->longText('search_text')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table): void {
            $table->text('search_text')->nullable()->change();
        });
    }
};
