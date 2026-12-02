<?php

namespace Tests\Feature;

use App\Enums\PageStatus;
use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_shows_the_published_homepage(): void
    {
        Page::create(['title' => 'Welcome', 'status' => PageStatus::Published, 'is_homepage' => true]);

        $this->get('/')->assertOk()->assertSee('Welcome');
    }

    public function test_homepage_is_404_until_a_homepage_is_published(): void
    {
        Page::create(['title' => 'Welcome', 'status' => PageStatus::Draft, 'is_homepage' => true]);

        $this->get('/')->assertNotFound();
    }
}
