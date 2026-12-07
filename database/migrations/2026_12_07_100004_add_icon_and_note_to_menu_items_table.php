<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Брзи линкови на почетној имају иконицу и кратак опис (нпр. „I-1 до IV-4“).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_items', function (Blueprint $table): void {
            $table->string('icon')->nullable()->after('label');
            $table->string('note')->nullable()->after('icon');
        });
    }

    public function down(): void
    {
        Schema::table('menu_items', function (Blueprint $table): void {
            $table->dropColumn(['icon', 'note']);
        });
    }
};
