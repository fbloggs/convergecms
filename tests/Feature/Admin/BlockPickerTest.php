<?php

namespace Tests\Feature\Admin;

use App\Enums\PageStatus;
use App\Enums\PageTemplate;
use App\Enums\UserRole;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Pages\Schemas\PageSections;
use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlockPickerTest extends TestCase
{
    use RefreshDatabase;

    public function test_add_section_picker_shows_a_card_per_block_and_sections_keep_plain_labels(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::SiteAdmin]));

        $page = Page::create([
            'title' => 'Home', 'status' => PageStatus::Draft, 'template' => PageTemplate::Sections,
            'sections' => [
                ['type' => 'text', 'data' => ['heading' => 'Welcome <b>in</b>']],
                ['type' => 'features', 'data' => []],
            ],
        ]);

        $html = $this->get(PageResource::getUrl('edit', ['record' => $page]))->assertOk()->getContent();

        // Picker: every block type has a card with its thumbnail and description.
        foreach (array_keys(PageSections::DESCRIPTIONS) as $type) {
            $this->assertStringContainsString(e(PageSections::DESCRIPTIONS[$type]), $html, $type);
        }
        $this->assertStringContainsString('class="cms-block-card"', $html);
        $this->assertStringContainsString('.cms-block-thumb', $html); // styles in <head>

        // Sections on the page: plain, escaped labels, never a card.
        preg_match_all('#<(h[2-6]|span)[^>]*fi-fo-builder-item-header-label[^>]*>(.*?)</\1>#s', $html, $labels);
        $labels = array_map(fn ($l) => trim(preg_replace('/\s+/', ' ', $l)), $labels[2]);
        $this->assertSame(['Heading + text: Welcome &lt;b&gt;in&lt;/b&gt;', 'Feature boxes'], $labels);
    }
}
