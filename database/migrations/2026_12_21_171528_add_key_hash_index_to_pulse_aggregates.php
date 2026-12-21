<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void {
        Schema::table('pulse_aggregates', function (Blueprint $table) {
            $table->index('key_hash');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        Schema::table('pulse_aggregates', function (Blueprint $table) {
            $table->dropIndex('key_hash');
        });
    }
};
