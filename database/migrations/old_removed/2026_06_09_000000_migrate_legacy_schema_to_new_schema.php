<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('locations')) {
            Schema::table('locations', function (Blueprint $table) {
                if (!Schema::hasColumn('locations', 'name')) {
                    $table->string('name')->nullable();
                }
                if (!Schema::hasColumn('locations', 'max_motorcycle')) {
                    $table->integer('max_motorcycle')->default(0);
                }
                if (!Schema::hasColumn('locations', 'max_car')) {
                    $table->integer('max_car')->default(0);
                }
                if (!Schema::hasColumn('locations', 'max_truck_bus_other')) {
                    $table->integer('max_truck_bus_other')->default(0);
                }
            });

            if (Schema::hasColumn('locations', 'location_name') || Schema::hasColumn('locations', 'max_other')) {
                DB::table('locations')->update([
                    'name' => DB::raw('COALESCE(location_name, name)'),
                    'max_truck_bus_other' => DB::raw('COALESCE(max_other, max_truck_bus_other)'),
                ]);
            }

            Schema::table('locations', function (Blueprint $table) {
                if (Schema::hasColumn('locations', 'location_name')) {
                    $table->dropColumn('location_name');
                }
                if (Schema::hasColumn('locations', 'max_other')) {
                    $table->dropColumn('max_other');
                }
            });
        }

        if (Schema::hasTable('vehicle_types')) {
            Schema::table('vehicle_types', function (Blueprint $table) {
                if (!Schema::hasColumn('vehicle_types', 'name')) {
                    $table->string('name')->nullable()->unique();
                }
                if (!Schema::hasColumn('vehicle_types', 'first_hour_charges')) {
                    $table->integer('first_hour_charges')->default(0);
                }
                if (!Schema::hasColumn('vehicle_types', 'next_hourly_charges')) {
                    $table->integer('next_hourly_charges')->default(0);
                }
                if (!Schema::hasColumn('vehicle_types', 'max_cost_per_day')) {
                    $table->integer('max_cost_per_day')->default(0);
                }
            });

            if (Schema::hasColumn('vehicle_types', 'jenis') || Schema::hasColumn('vehicle_types', 'perjam_pertama') || Schema::hasColumn('vehicle_types', 'perjam_berikutnya') || Schema::hasColumn('vehicle_types', 'max_perhari')) {
                DB::statement(
                    'UPDATE vehicle_types SET name = CASE jenis WHEN "motor" THEN "motorcycle" WHEN "car" THEN "car" WHEN "other" THEN "other" ELSE jenis END, first_hour_charges = perjam_pertama, next_hourly_charges = perjam_berikutnya, max_cost_per_day = max_perhari'
                );
            }

            Schema::table('vehicle_types', function (Blueprint $table) {
                if (Schema::hasColumn('vehicle_types', 'jenis')) {
                    $table->dropColumn('jenis');
                }
                if (Schema::hasColumn('vehicle_types', 'perjam_pertama')) {
                    $table->dropColumn('perjam_pertama');
                }
                if (Schema::hasColumn('vehicle_types', 'perjam_berikutnya')) {
                    $table->dropColumn('perjam_berikutnya');
                }
                if (Schema::hasColumn('vehicle_types', 'max_perhari')) {
                    $table->dropColumn('max_perhari');
                }
            });
        }

        if (Schema::hasTable('transactions')) {
            Schema::table('transactions', function (Blueprint $table) {
                if (!Schema::hasColumn('transactions', 'ticket_number')) {
                    $table->string('ticket_number')->nullable()->unique();
                }
                if (!Schema::hasColumn('transactions', 'location_id')) {
                    $table->unsignedBigInteger('location_id')->nullable();
                }
                if (!Schema::hasColumn('transactions', 'vehicle_type')) {
                    $table->string('vehicle_type')->nullable();
                }
                if (!Schema::hasColumn('transactions', 'entry_time')) {
                    $table->dateTime('entry_time')->nullable();
                }
                if (!Schema::hasColumn('transactions', 'exit_time')) {
                    $table->dateTime('exit_time')->nullable();
                }
                if (!Schema::hasColumn('transactions', 'duration')) {
                    $table->string('duration')->nullable();
                }
                if (!Schema::hasColumn('transactions', 'amount')) {
                    $table->integer('amount')->nullable();
                }
                if (!Schema::hasColumn('transactions', 'status')) {
                    $table->enum('status', ['unpaid', 'paid'])->default('unpaid');
                }
            });

            if (Schema::hasColumn('transactions', 'no_tiket') || Schema::hasColumn('transactions', 'id_lokasi') || Schema::hasColumn('transactions', 'id_jenis') || Schema::hasColumn('transactions', 'masuk') || Schema::hasColumn('transactions', 'keluar') || Schema::hasColumn('transactions', 'total_bayar') || Schema::hasColumn('transactions', 'total_jam')) {
                DB::statement(
                    'UPDATE transactions SET ticket_number = no_tiket, location_id = id_lokasi, entry_time = masuk, exit_time = keluar, amount = total_bayar, duration = CASE WHEN total_jam IS NOT NULL THEN CONCAT(total_jam, " jam") ELSE NULL END, status = CASE WHEN total_bayar IS NOT NULL THEN "paid" ELSE "unpaid" END'
                );
            }

            if (Schema::hasColumn('transactions', 'id_jenis') && Schema::hasTable('vehicle_types')) {
                DB::statement(
                    'UPDATE transactions t JOIN vehicle_types vt ON t.id_jenis = vt.id SET t.vehicle_type = vt.name'
                );
            }

            if (Schema::hasColumn('transactions', 'id_jenis')) {
                DB::statement('ALTER TABLE transactions DROP FOREIGN KEY parkir_transactions_id_jenis_foreign');
            }
            if (Schema::hasColumn('transactions', 'id_lokasi')) {
                DB::statement('ALTER TABLE transactions DROP FOREIGN KEY parkir_transactions_id_lokasi_foreign');
            }

            Schema::table('transactions', function (Blueprint $table) {
                if (Schema::hasColumn('transactions', 'no_tiket')) {
                    $table->dropColumn('no_tiket');
                }
                if (Schema::hasColumn('transactions', 'id_lokasi')) {
                    $table->dropColumn('id_lokasi');
                }
                if (Schema::hasColumn('transactions', 'id_jenis')) {
                    $table->dropColumn('id_jenis');
                }
                if (Schema::hasColumn('transactions', 'masuk')) {
                    $table->dropColumn('masuk');
                }
                if (Schema::hasColumn('transactions', 'keluar')) {
                    $table->dropColumn('keluar');
                }
                if (Schema::hasColumn('transactions', 'perjam_pertama')) {
                    $table->dropColumn('perjam_pertama');
                }
                if (Schema::hasColumn('transactions', 'perjam_berikutnya')) {
                    $table->dropColumn('perjam_berikutnya');
                }
                if (Schema::hasColumn('transactions', 'max_perhari')) {
                    $table->dropColumn('max_perhari');
                }
                if (Schema::hasColumn('transactions', 'total_jam')) {
                    $table->dropColumn('total_jam');
                }
                if (Schema::hasColumn('transactions', 'total_bayar')) {
                    $table->dropColumn('total_bayar');
                }
            });

            Schema::table('transactions', function (Blueprint $table) {
                if (!Schema::hasColumn('transactions', 'location_id')) {
                    return;
                }
                $table->foreign('location_id')->references('id')->on('locations')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('transactions')) {
            Schema::table('transactions', function (Blueprint $table) {
                if (Schema::hasColumn('transactions', 'location_id')) {
                    $table->dropForeign(['location_id']);
                }
            });

            Schema::table('transactions', function (Blueprint $table) {
                if (Schema::hasColumn('transactions', 'ticket_number')) {
                    $table->dropColumn('ticket_number');
                }
                if (Schema::hasColumn('transactions', 'location_id')) {
                    $table->dropColumn('location_id');
                }
                if (Schema::hasColumn('transactions', 'vehicle_type')) {
                    $table->dropColumn('vehicle_type');
                }
                if (Schema::hasColumn('transactions', 'entry_time')) {
                    $table->dropColumn('entry_time');
                }
                if (Schema::hasColumn('transactions', 'exit_time')) {
                    $table->dropColumn('exit_time');
                }
                if (Schema::hasColumn('transactions', 'duration')) {
                    $table->dropColumn('duration');
                }
                if (Schema::hasColumn('transactions', 'amount')) {
                    $table->dropColumn('amount');
                }
                if (Schema::hasColumn('transactions', 'status')) {
                    $table->dropColumn('status');
                }
            });
        }

        if (Schema::hasTable('vehicle_types')) {
            Schema::table('vehicle_types', function (Blueprint $table) {
                if (Schema::hasColumn('vehicle_types', 'name')) {
                    $table->dropColumn('name');
                }
                if (Schema::hasColumn('vehicle_types', 'first_hour_charges')) {
                    $table->dropColumn('first_hour_charges');
                }
                if (Schema::hasColumn('vehicle_types', 'next_hourly_charges')) {
                    $table->dropColumn('next_hourly_charges');
                }
                if (Schema::hasColumn('vehicle_types', 'max_cost_per_day')) {
                    $table->dropColumn('max_cost_per_day');
                }
            });
        }

        if (Schema::hasTable('locations')) {
            Schema::table('locations', function (Blueprint $table) {
                if (Schema::hasColumn('locations', 'name')) {
                    $table->dropColumn('name');
                }
                if (Schema::hasColumn('locations', 'max_motorcycle')) {
                    $table->dropColumn('max_motorcycle');
                }
                if (Schema::hasColumn('locations', 'max_car')) {
                    $table->dropColumn('max_car');
                }
                if (Schema::hasColumn('locations', 'max_truck_bus_other')) {
                    $table->dropColumn('max_truck_bus_other');
                }
            });
        }
    }
};
