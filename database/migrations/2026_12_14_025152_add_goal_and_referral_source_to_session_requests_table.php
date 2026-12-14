<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('session_requests', function (Blueprint $table) {
            $table->string('goal', 30)->nullable()->after('service_id');
            $table->string('referral_source', 30)->nullable()->after('goal');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('session_requests', function (Blueprint $table) {
            $table->dropColumn(['goal', 'referral_source']);
        });
    }
};
