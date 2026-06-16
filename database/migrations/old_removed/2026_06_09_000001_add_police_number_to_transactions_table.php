<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('transactions')) {
            Schema::table('transactions', function (Blueprint $table) {
                if (!Schema::hasColumn('transactions', 'police_number')) {
                    $table->string('police_number')->nullable()->after('vehicle_type');
                }
            });

            if (Schema::hasColumn('transactions', 'no_polisi')) {
                DB::statement('UPDATE transactions SET police_number = no_polisi');

                Schema::table('transactions', function (Blueprint $table) {
                    $table->dropColumn('no_polisi');
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('transactions')) {
            Schema::table('transactions', function (Blueprint $table) {
                if (!Schema::hasColumn('transactions', 'no_polisi')) {
                    $table->string('no_polisi')->nullable()->after('ticket_number');
                }
            });

            if (Schema::hasColumn('transactions', 'police_number')) {
                DB::statement('UPDATE transactions SET no_polisi = police_number');

                Schema::table('transactions', function (Blueprint $table) {
                    $table->dropColumn('police_number');
                });
            }
        }
    }
};
