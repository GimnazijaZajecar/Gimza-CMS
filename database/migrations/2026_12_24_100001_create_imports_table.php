<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Шта је пренето са старог сајта (WordPress) и где је сада у CMS-у.
 * Због ове табеле поновни увоз не прави дупликате, а стара адреса
 * (нпр. /информатор-о-раду/) преусмерава на нову.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('imports', function (Blueprint $table): void {
            $table->id();
            // Врста ставке: post, page, page-text, category, tag, file са старог сајта, folder из gimza:dokumenta.
            $table->string('source', 20);
            // ИД са старог сајта, а за фајлове sha1 адресе.
            $table->string('source_key', 64);
            $table->nullableMorphs('importable');
            $table->text('source_url')->nullable();
            // Стара адреса без домена, за преусмеравање (нпр. istorija-gimnazije).
            $table->string('source_path', 500)->nullable()->index();
            // Сачуван фајл на јавном диску (слике и документа).
            $table->string('path')->nullable();
            $table->timestamps();

            $table->unique(['source', 'source_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('imports');
    }
};
