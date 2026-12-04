<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('themes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('is_active')->default(false);
            $table->json('colors');             // core colour key => hex
            $table->json('extra_colors')->nullable(); // [{key, name, value}]
            $table->json('fonts');              // role (heading|body) => font key
            $table->timestamps();
        });

        // The current Portland design, as the active theme.
        DB::table('themes')->insert([
            'name' => 'Portland',
            'is_active' => true,
            'colors' => json_encode(array_map(fn (array $c) => $c['default'], config('theme.colors'))),
            'extra_colors' => json_encode([]),
            'fonts' => json_encode(config('theme.default_fonts')),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('themes');
    }
};
