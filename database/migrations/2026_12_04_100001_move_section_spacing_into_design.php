<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Section "Space above / below" (data.space_above / data.space_below) become
 * padding settings in the Design panel (data.design.padding_top / padding_bottom).
 */
return new class extends Migration
{
    private const MAP = ['space_above' => 'padding_top', 'space_below' => 'padding_bottom'];

    public function up(): void
    {
        $this->convert(function (array $data): array {
            foreach (self::MAP as $old => $new) {
                if (array_key_exists($old, $data)) {
                    if (filled($data[$old])) {
                        $data['design'][$new] ??= $data[$old];
                    }
                    unset($data[$old]);
                }
            }

            return $data;
        });
    }

    public function down(): void
    {
        $this->convert(function (array $data): array {
            foreach (self::MAP as $old => $new) {
                if (filled($data['design'][$new] ?? null)) {
                    $data[$old] = $data['design'][$new];
                }
            }

            return $data;
        });
    }

    private function convert(callable $fn): void
    {
        DB::table('pages')->whereNotNull('sections')->orderBy('id')->each(function ($page) use ($fn) {
            $sections = json_decode($page->sections, true);

            if (! is_array($sections)) {
                return;
            }

            $changed = false;

            foreach ($sections as $i => $section) {
                if (is_array($section['data'] ?? null)) {
                    $new = $fn($section['data']);

                    if ($new !== $section['data']) {
                        $sections[$i]['data'] = $new;
                        $changed = true;
                    }
                }
            }

            if ($changed) {
                DB::table('pages')->where('id', $page->id)->update(['sections' => json_encode($sections)]);
            }
        });
    }
};
