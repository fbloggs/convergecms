<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** A ready-made "Profile card": photo beside a name and role, a line, a short bio and a Contact link. */
return new class extends Migration
{
    private const NAME = 'Profile card';

    public function up(): void
    {
        if (DB::table('design_components')->where('name', self::NAME)->exists()) {
            return;
        }

        DB::table('design_components')->insert([
            'name' => self::NAME,
            'description' => 'Photo beside a name and role, then a short bio and a Contact link. For people: leaders, speakers, contacts.',
            'container' => json_encode([
                'background' => 'warm-white', 'border' => 'accent', 'radius' => 'none', 'shadow' => 'none', 'padding' => 'large',
            ]),
            'elements' => json_encode([
                ['type' => 'row', 'data' => ['key' => 'header', 'gap' => 'medium', 'vertical' => 'center', 'stack' => false, 'children' => [
                    ['type' => 'image', 'data' => ['key' => 'photo', 'slot' => true, 'slot_label' => 'Photo', 'shape' => 'square', 'fit' => 'cover', 'width' => 'tiny', 'radius' => 'large']],
                    ['type' => 'heading', 'data' => ['key' => 'name', 'slot' => true, 'slot_label' => 'Name', 'level' => 'h3', 'size' => 'small', 'weight' => 'bold']],
                ]]],
                ['type' => 'heading', 'data' => ['key' => 'role', 'slot' => true, 'slot_label' => 'Role', 'level' => 'p', 'size' => 'xsmall', 'weight' => 'bold', 'color' => 'gold-dark', 'space' => 'xsmall']],
                ['type' => 'divider', 'data' => ['key' => 'line', 'width' => 'full', 'color' => 'stone', 'space' => 'small']],
                ['type' => 'text', 'data' => ['key' => 'bio', 'slot' => true, 'slot_label' => 'Bio', 'size' => 'small', 'italic' => true]],
                ['type' => 'button', 'data' => ['key' => 'contact', 'slot' => true, 'slot_label' => 'Contact link', 'label' => 'Contact', 'url' => '/contact', 'style' => 'link', 'push_bottom' => true, 'space' => 'medium']],
            ]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('design_components')->where('name', self::NAME)->delete();
    }
};
