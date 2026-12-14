<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role')->default('student');
            });
        }
        if (! Schema::hasColumn('users', 'student_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('student_id', 20)->nullable()->unique();
            });
        }
        if (! Schema::hasColumn('users', 'profile_photo')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('profile_photo')->nullable();
            });
        }

        if (! Schema::hasColumn('schedules', 'school_year')) {
            Schema::table('schedules', function (Blueprint $table) {
                $table->string('school_year', 20)->default('2025-2026');
            });
        }
        if (! Schema::hasColumn('schedules', 'semester')) {
            Schema::table('schedules', function (Blueprint $table) {
                $table->string('semester', 20)->default('1st');
            });
        }
        if (! Schema::hasColumn('schedules', 'instructor')) {
            Schema::table('schedules', function (Blueprint $table) {
                $table->string('instructor')->nullable();
            });
        }
        Schema::table('schedules', function (Blueprint $table) {
            $table->index(['user_id', 'school_year', 'semester'], 'schedules_user_term_idx');
        });

        if (! Schema::hasColumn('notifications', 'type')) {
            Schema::table('notifications', function (Blueprint $table) {
                $table->string('type')->default('general');
            });
        }
        if (! Schema::hasColumn('notifications', 'action_url')) {
            Schema::table('notifications', function (Blueprint $table) {
                $table->string('action_url')->nullable();
            });
        }
        Schema::table('notifications', function (Blueprint $table) {
            $table->index(['user_id', 'read_at'], 'notifications_user_read_idx');
        });

        Schema::table('events', function (Blueprint $table) {
            $table->index(['status', 'date'], 'events_status_date_idx');
        });

    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropIndex('events_status_date_idx');
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex('notifications_user_read_idx');
            if (Schema::hasColumn('notifications', 'action_url')) {
                $table->dropColumn('action_url');
            }
        });

        Schema::table('schedules', function (Blueprint $table) {
            $table->dropIndex('schedules_user_term_idx');
        });
        $scheduleColumns = array_values(array_filter(
            ['school_year', 'semester', 'instructor'],
            fn (string $col) => Schema::hasColumn('schedules', $col)
        ));
        if ($scheduleColumns !== []) {
            Schema::table('schedules', function (Blueprint $table) use ($scheduleColumns) {
                $table->dropColumn($scheduleColumns);
            });
        }

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'profile_photo')) {
                $table->dropColumn('profile_photo');
            }
        });
    }
};
