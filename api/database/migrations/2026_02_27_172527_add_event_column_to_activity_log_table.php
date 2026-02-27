<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddEventColumnToActivityLogTable extends Migration
{
    public function up(): void
    {
        $connection = config('activitylog.database_connection');
        $tableName  = config('activitylog.table_name');

        if (Schema::connection($connection)->hasColumn($tableName, 'event')) {
            return;
        }

        Schema::connection($connection)->table($tableName, function (Blueprint $table) {
            $table->string('event')->nullable()->after('subject_type');
        });
    }

    public function down(): void
    {
        $connection = config('activitylog.database_connection');
        $tableName  = config('activitylog.table_name');

        if (!Schema::connection($connection)->hasColumn($tableName, 'event')) {
            return;
        }

        Schema::connection($connection)->table($tableName, function (Blueprint $table) {
            $table->dropColumn('event');
        });
    }
}
