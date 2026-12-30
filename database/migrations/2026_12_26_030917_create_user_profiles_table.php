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
        Schema::create('user_profiles', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('gen_random_uuid()'));
            $table->foreignId('user_id')->unique()->nullable()->constrained('users')->nullOnDelete();
            $table->string('display_name')->nullable();
            $table->text('bio')->nullable();

            $table->foreignId('primary_avatar_id')->nullable()->constrained('images')->nullOnDelete();
            $table->timestampTz('avatar_updated_at')->nullable();

            $table->foreignId('primary_banner_id')->nullable()->constrained('images')->nullOnDelete();
            $table->timestampTz('banner_updated_at')->nullable();

            $table->foreignId('editor_id')->unique()->nullable()->constrained('users')->nullOnDelete(); // for admin edits

            $table->timestampstz();
            $table->timestampTz('edited_at')->nullable();
            $table->timestampTz('deleted_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        Schema::dropIfExists('user_profiles');
    }
};
