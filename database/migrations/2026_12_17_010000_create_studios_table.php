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
        Schema::create('studios', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('note')->nullable();
            $table->string('street');
            $table->string('city');
            $table->string('region');
            $table->string('postal_code', 20);
            $table->string('country', 2);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // The studios that were listed in config/studio.php until now.
        $now = now();
        $address = ['city' => 'Hermosa Beach', 'region' => 'CA', 'postal_code' => '90254', 'country' => 'US', 'created_at' => $now, 'updated_at' => $now];

        DB::table('studios')->insert([
            ['name' => 'FORM Classical Pilates LA', 'note' => 'Fully equipped Gratz Pilates studio', 'street' => '555 Pier Ave #10', 'sort_order' => 1, ...$address],
            ['name' => 'The Pilates Room', 'note' => null, 'street' => '3205 Manhattan Ave', 'sort_order' => 2, ...$address],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('studios');
    }
};
