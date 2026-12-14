<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('notifications', 'type')) {
            Schema::table('notifications', function (Blueprint $table) {
                $table->string('type')->default('general');
            });
        }

        if (! Schema::hasColumn('schedules', 'units')) {
            Schema::table('schedules', function (Blueprint $table) {
                $table->unsignedInteger('units')->default(0);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('schedules', 'units')) {
            Schema::table('schedules', function (Blueprint $table) {
                $table->dropColumn('units');
            });
        }

        if (Schema::hasColumn('notifications', 'type')) {
            Schema::table('notifications', function (Blueprint $table) {
                $table->dropColumn('type');
            });
        }
    }
};
