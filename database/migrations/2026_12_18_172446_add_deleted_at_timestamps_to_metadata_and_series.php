<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void {
        Schema::table('metadata', function (Blueprint $table) {
            $table->timestampTz('deleted_at')->nullable();
        });
        Schema::table('series', function (Blueprint $table) {
            $table->timestampTz('deleted_at')->nullable();
        });

        $tz = config('app.timezone');

        DB::update('UPDATE metadata SET deleted_at = updated_at AT TIME ZONE ? WHERE video_id IS NULL AND deleted_at IS NULL', [$tz]);
        DB::update('UPDATE series SET deleted_at = updated_at AT TIME ZONE ? WHERE folder_id IS NULL AND deleted_at IS NULL', [$tz]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        Schema::table('metadata', function (Blueprint $table) {
            $table->dropColumn('deleted_at');
        });
        Schema::table('series', function (Blueprint $table) {
            $table->dropColumn('deleted_at');
        });
    }
};
