<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('parkir_locations')) {
            Schema::create('parkir_locations', function (Blueprint $table) {
                $table->id();
                $table->string('location_name');
                $table->integer('max_motorcycle')->default(0);
                $table->integer('max_car')->default(0);
                $table->integer('max_other')->default(0);
                $table->integer('available_motorcycle')->default(0);
                $table->integer('available_car')->default(0);
                $table->integer('available_other')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('parkir_vehicle_types')) {
            Schema::create('parkir_vehicle_types', function (Blueprint $table) {
                $table->id();
                $table->string('jenis');
                $table->integer('perjam_pertama')->default(0);
                $table->integer('perjam_berikutnya')->default(0);
                $table->integer('max_perhari')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('parkir_transactions')) {
            Schema::create('parkir_transactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('id_lokasi')->constrained('parkir_locations')->onDelete('cascade');
                $table->string('no_tiket')->unique();
                $table->string('no_polisi')->nullable();
                $table->foreignId('id_jenis')->constrained('parkir_vehicle_types')->onDelete('cascade');
                $table->dateTime('masuk');
                $table->dateTime('keluar')->nullable();
                $table->integer('perjam_pertama')->default(0);
                $table->integer('perjam_berikutnya')->default(0);
                $table->integer('max_perhari')->default(0);
                $table->integer('total_jam')->nullable();
                $table->integer('total_bayar')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('locations') && DB::table('parkir_locations')->count() === 0) {
            DB::statement(
                'INSERT INTO parkir_locations (id, location_name, max_motorcycle, max_car, max_other, available_motorcycle, available_car, available_other, created_at, updated_at)
                 SELECT id, name, max_motorcycle, max_car, max_truck_bus_other, max_motorcycle, max_car, max_truck_bus_other, created_at, updated_at
                 FROM locations'
            );
        }

        if (Schema::hasTable('vehicle_types') && DB::table('parkir_vehicle_types')->count() === 0) {
            DB::statement(
                'INSERT INTO parkir_vehicle_types (id, jenis, perjam_pertama, perjam_berikutnya, max_perhari, created_at, updated_at)
                 SELECT id, name, perjam_pertama, next_hourly_charges, max_cost_per_day, created_at, updated_at
                 FROM vehicle_types'
            );
        }

        if (Schema::hasTable('transactions') && DB::table('parkir_transactions')->count() === 0) {
            DB::statement(
                'INSERT INTO parkir_transactions (id, id_lokasi, no_tiket, no_polisi, id_jenis, masuk, keluar, perjam_pertama, perjam_berikutnya, max_perhari, total_jam, total_bayar, created_at, updated_at)
                 SELECT t.id, t.id_lokasi, t.no_tiket, t.no_polisi, t.id_jenis, t.masuk, t.keluar, t.perjam_pertama, t.perjam_berikutnya, t.max_perhari,
                        t.total_jam,
                        t.total_bayar, t.created_at, t.updated_at
                 FROM transactions t'
            );
        }

        if (Schema::hasTable('parkir_locations')) {
            DB::statement(
                'UPDATE parkir_locations pl
                 LEFT JOIN (
                     SELECT t.id_lokasi,
                            SUM(CASE WHEN vt.jenis = "motorcycle" THEN 1 ELSE 0 END) AS used_motorcycle,
                            SUM(CASE WHEN vt.jenis = "car" THEN 1 ELSE 0 END) AS used_car,
                            SUM(CASE WHEN vt.jenis = "other" THEN 1 ELSE 0 END) AS used_other
                     FROM transactions t
                     LEFT JOIN parkir_vehicle_types vt ON t.vehicle_type = vt.jenis
                     WHERE t.exit_time IS NULL
                     GROUP BY t.id_lokasi
                 ) active ON pl.id = active.id_lokasi
                 SET pl.available_motorcycle = GREATEST(0, pl.max_motorcycle - COALESCE(active.used_motorcycle, 0)),
                     pl.available_car = GREATEST(0, pl.max_car - COALESCE(active.used_car, 0)),
                     pl.available_other = GREATEST(0, pl.max_other - COALESCE(active.used_other, 0))'
            );
        }

        if (Schema::hasTable('transactions')) {
            Schema::dropIfExists('transactions');
        }

        if (Schema::hasTable('vehicle_types')) {
            Schema::dropIfExists('vehicle_types');
        }

        if (Schema::hasTable('locations')) {
            Schema::dropIfExists('locations');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('parkir_transactions');
        Schema::dropIfExists('parkir_vehicle_types');
        Schema::dropIfExists('parkir_locations');
    }
};
