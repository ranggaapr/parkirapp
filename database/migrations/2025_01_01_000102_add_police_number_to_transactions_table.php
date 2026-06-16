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
        Schema::table('transactions', function (Blueprint $table) {
            if (!Schema::hasColumn('transactions', 'no_polisi')) {
                $table->string('no_polisi')->nullable()->after('no_tiket');
            }
        });

        if (Schema::hasTable('transactions') && Schema::hasColumn('transactions', 'police_number') && !Schema::hasColumn('transactions', 'no_polisi')) {
            DB::statement('UPDATE transactions SET no_polisi = police_number');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            if (Schema::hasColumn('transactions', 'no_polisi')) {
                $table->dropColumn('no_polisi');
            }
        });
    }
};
