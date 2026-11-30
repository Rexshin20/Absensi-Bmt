<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('work_start_time', 5)->nullable()->after('office_location_id');
            $table->string('work_start_time_2', 5)->nullable()->after('work_start_time');
            $table->string('work_start_time_3', 5)->nullable()->after('work_start_time_2');
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn([
                'work_start_time',
                'work_start_time_2',
                'work_start_time_3',
            ]);
        });
    }
};
