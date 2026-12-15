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
        Schema::create('site_photos', function (Blueprint $table) {
            $table->id();
            $table->string('slot', 30)->unique();
            // A path on the public disk; null shows the photo bundled with the site.
            $table->string('path')->nullable();
            $table->string('alt')->nullable();
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->timestamps();
        });

        Schema::create('gallery_photos', function (Blueprint $table) {
            $table->id();
            $table->string('path');
            $table->string('alt');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Every slot gets its row up front, so the admin only edits and never creates them.
        // Plain strings: a migration must not change when the enum does.
        $now = now();
        DB::table('site_photos')->insert(array_map(
            fn (string $slot): array => ['slot' => $slot, 'created_at' => $now, 'updated_at' => $now],
            ['hero', 'portrait', 'sessions'],
        ));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gallery_photos');
        Schema::dropIfExists('site_photos');
    }
};
