<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Index employee_id dulu supaya foreign key tetap punya index saat
        // unique (employee_id, date) dilepas.
        if (! Schema::hasIndex('attendances', 'attendances_employee_id_index')) {
            Schema::table('attendances', function (Blueprint $table) {
                $table->index('employee_id');
            });
        }

        if (Schema::hasIndex('attendances', 'attendances_employee_id_date_unique')) {
            Schema::table('attendances', function (Blueprint $table) {
                $table->dropUnique('attendances_employee_id_date_unique');
            });
        }

        if (! Schema::hasIndex('attendances', 'attendances_employee_id_date_index')) {
            Schema::table('attendances', function (Blueprint $table) {
                $table->index(['employee_id', 'date']);
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasIndex('attendances', 'attendances_employee_id_date_unique')) {
            Schema::table('attendances', function (Blueprint $table) {
                $table->unique(['employee_id', 'date']);
            });
        }

        if (Schema::hasIndex('attendances', 'attendances_employee_id_date_index')) {
            Schema::table('attendances', function (Blueprint $table) {
                $table->dropIndex('attendances_employee_id_date_index');
            });
        }

        if (Schema::hasIndex('attendances', 'attendances_employee_id_index')) {
            Schema::table('attendances', function (Blueprint $table) {
                $table->dropIndex('attendances_employee_id_index');
            });
        }
    }
};
