<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('billings', function (Blueprint $table) {
            $table->timestamp('wa_contacted_at')->nullable()->after('status')->index();
            $table->foreignId('wa_contacted_by')
                ->nullable()
                ->after('wa_contacted_at')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('billings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('wa_contacted_by');
            $table->dropColumn('wa_contacted_at');
        });
    }
};
