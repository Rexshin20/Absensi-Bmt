<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('employees', 'max_check_ins_per_day')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->unsignedTinyInteger('max_check_ins_per_day')
                    ->nullable()
                    ->after('work_start_time_3');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('employees', 'max_check_ins_per_day')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->dropColumn('max_check_ins_per_day');
            });
        }
    }
};
