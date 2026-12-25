<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Ставка „Распоред наставе“ у горњој траци водила је на портал Министарства за наставу на
 * даљину из 2020/21. године (rasporednastave.gov.rs). Сада води на распоред часова школе.
 */
return new class extends Migration
{
    public function up(): void
    {
        $page = DB::table('pages')->where('slug', 'raspored-casova')->value('id');

        DB::table('menu_items')->where('url', 'like', '%rasporednastave.gov.rs%')->update([
            'label' => 'Распоред часова',
            'page_id' => $page,
            'url' => $page ? null : '/raspored-casova',
            'is_external' => false,
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Стари линк се не враћа.
    }
};
