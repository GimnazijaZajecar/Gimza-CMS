<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Колектив школе за сајт: наставници, администрација, стручни сарадници,
 * помоћно особље и школски одбор. Одвојено од налога за панел, јер већина
 * чланова колектива нема налог (нпр. помоћно особље, школски одбор).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_members', function (Blueprint $table): void {
            $table->id();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('title')->nullable();
            $table->string('group');
            $table->string('department')->nullable();
            $table->string('photo')->nullable();
            $table->unsignedInteger('order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['group', 'order']);
        });

        Schema::create('staff_member_subject', function (Blueprint $table): void {
            $table->foreignId('staff_member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->primary(['staff_member_id', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_member_subject');
        Schema::dropIfExists('staff_members');
    }
};
