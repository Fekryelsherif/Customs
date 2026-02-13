<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('release_requests', function (Blueprint $table) {
            DB::statement("ALTER TABLE release_requests MODIFY status ENUM('pending', 'review', 'accepted', 'refused') DEFAULT 'pending'");

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('release_requests', function (Blueprint $table) {
            DB::statement("ALTER TABLE release_requests MODIFY status ENUM('pending', 'review', 'accepted', 'refused') DEFAULT 'pending'");

        });
    }
};
