<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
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

    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};
