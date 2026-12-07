<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('design_components', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('description')->nullable();
            $table->json('container')->nullable(); // card style choices
            $table->json('elements')->nullable();  // Filament Builder state: [{type, data}]
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // A ready-made "Image card": image on top, title, text and a Read more button.
        DB::table('design_components')->insert([
            'name' => 'Image card',
            'description' => 'Image at the top, then a title, text and a Read more button.',
            'container' => json_encode([
                'background' => 'white', 'border' => 'none', 'radius' => 'small', 'shadow' => 'small', 'padding' => 'medium',
            ]),
            'elements' => json_encode([
                ['type' => 'image', 'data' => ['key' => 'image', 'slot' => true, 'slot_label' => 'Image', 'shape' => '3:2', 'fit' => 'cover', 'bleed' => true]],
                ['type' => 'heading', 'data' => ['key' => 'title', 'slot' => true, 'slot_label' => 'Title', 'level' => 'h3', 'size' => 'medium']],
                ['type' => 'text', 'data' => ['key' => 'text', 'slot' => true, 'slot_label' => 'Text', 'size' => 'normal']],
                ['type' => 'button', 'data' => ['key' => 'button', 'slot' => true, 'slot_label' => 'Button', 'label' => 'Read more', 'style' => 'outline', 'push_bottom' => true, 'space' => 'medium']],
            ]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('design_components');
    }
};
