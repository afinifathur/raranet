<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('regions', function (Blueprint $table) {
            $table->unsignedInteger('sort_order')->default(0)->after('name')->index();
        });

        $canonicalOrder = [
            'BANGSALSARI',
            'CURAH CABE',
            'CURAH KALONG',
            'CURAH SAWAH',
            'CURAH WARU',
            'GANG MADURA',
            'GUDANG SENG',
            'KLATAKAN',
            'KRAJAN',
            'LANGKAP',
            'LAPANGAN',
            'PALERAN',
            'PASAR',
            'PERKEBUNAN',
            'SELATAN REL',
            'SUMBER KETANGI',
            'TANGGUL',
            'TANGGUL WETAN',
            'TEMPORAN',
            'TIMUR SUNGAI',
            'TUGUREJO',
            'TUGUSARI',
            'UTARA REL',
        ];

        $regions = DB::table('regions')->orderBy('name')->orderBy('id')->get();
        $canonicalRank = array_flip($canonicalOrder);

        $ordered = $regions->sort(function (object $a, object $b) use ($canonicalRank): int {
            $nameA = strtoupper(trim((string) $a->name));
            $nameB = strtoupper(trim((string) $b->name));

            $rankA = $canonicalRank[$nameA] ?? PHP_INT_MAX;
            $rankB = $canonicalRank[$nameB] ?? PHP_INT_MAX;

            if ($rankA !== $rankB) {
                return $rankA <=> $rankB;
            }

            return [$nameA, $a->id] <=> [$nameB, $b->id];
        })->values();

        foreach ($ordered as $index => $region) {
            DB::table('regions')
                ->where('id', $region->id)
                ->update(['sort_order' => $index + 1]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('regions', function (Blueprint $table) {
            $table->dropIndex(['sort_order']);
            $table->dropColumn('sort_order');
        });
    }
};
