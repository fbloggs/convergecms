<?php

namespace Tests\Feature;

use App\Enums\PageStatus;
use App\Enums\PageTemplate;
use App\Enums\UserRole;
use App\Filament\Resources\ContactMessages\Pages\ManageContactMessages;
use App\Mail\ContactMessageReceived;
use App\Models\ContactMessage;
use App\Models\Page;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Filament\Actions\ViewAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    use RefreshDatabase;

    protected Page $page;

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear('contact');
        $this->page = Page::create([
            'title'    => 'Contact us',
            'slug'     => 'contact',
            'status'   => PageStatus::Published,
            'template' => PageTemplate::Sections,
            'sections' => [['type' => 'contact_form', 'data' => [
                'heading' => 'Contact us', 'body' => '<p>We’d love to hear from you.</p>',
                'button_label' => 'Send message', 'success_message' => 'Thanks — message sent!', 'anchor' => 'contact-form',
            ]]],
        ]);
    }

    protected function valid(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Ruth Example', 'email' => 'ruth@example.com', 'subject' => 'Visiting Sunday',
            'message' => "Hello!\nWhat time should we arrive?", 'page_id' => $this->page->id,
        ], $overrides);
    }

    protected function submit(array $data)
    {
        return $this->from('/contact')->post(route('contact.store'), $data);
    }

    public function test_contact_page_shows_the_form(): void
    {
        $this->get('/contact')
            ->assertOk()
            ->assertSee('id="contact-form"', false)
            ->assertSee('action="'.route('contact.store').'"', false)
            ->assertSee('name="website"', false)
            ->assertSee('Send message');
    }

    public function test_valid_message_is_saved_emailed_and_thanked(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['role' => UserRole::SiteAdmin, 'email' => 'admin@example.com']);
        User::factory()->create(['role' => UserRole::ContentEditor]);

        $this->submit($this->valid())->assertRedirect('/contact#contact-form');

        $message = ContactMessage::sole();
        $this->assertSame('Ruth Example', $message->name);
        $this->assertSame($this->page->id, $message->page_id);
        $this->assertNull($message->read_at);

        Mail::assertSent(ContactMessageReceived::class, fn ($mail) => $mail->hasTo($admin->email)
            && $mail->hasReplyTo('ruth@example.com')
            && $mail->contactMessage->is($message));
        Mail::assertSentCount(1);

        $this->get('/contact')->assertSee('Thanks — message sent!')->assertDontSee('action="'.route('contact.store').'"', false);
    }

    public function test_contact_email_setting_overrides_recipients(): void
    {
        Mail::fake();
        config(['site.contact_email' => 'office@example.org, elder@example.org']);
        User::factory()->create(['role' => UserRole::SiteAdmin]);

        $this->submit($this->valid());

        Mail::assertSent(ContactMessageReceived::class, fn ($mail) => $mail->hasTo('office@example.org') && $mail->hasTo('elder@example.org'));
    }

    public function test_falls_back_to_all_users_when_there_is_no_site_admin(): void
    {
        Mail::fake();
        $editor = User::factory()->create(['role' => UserRole::ContentEditor]);

        $this->submit($this->valid());

        Mail::assertSent(ContactMessageReceived::class, fn ($mail) => $mail->hasTo($editor->email));
    }

    public function test_mail_failure_still_saves_message_and_thanks_visitor(): void
    {
        User::factory()->create(['role' => UserRole::SiteAdmin]);
        Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP down'));

        $this->submit($this->valid())->assertRedirect('/contact#contact-form')->assertSessionHas('contact_sent');

        $this->assertSame(1, ContactMessage::count());
    }

    public function test_validation_errors_return_to_the_form_with_friendly_messages(): void
    {
        $this->submit(['email' => 'nope', 'message' => str_repeat('x', 5001)])
            ->assertRedirect('/contact#contact-form')
            ->assertSessionHasErrors([
                'name'    => 'Please enter your name.',
                'email'   => 'That email address doesn’t look right — please check it.',
                'subject' => 'Please add a subject.',
                'message',
            ]);

        $this->assertSame(0, ContactMessage::count());

        // Following the redirect like a browser: the form shows the errors and keeps the input.
        $this->followingRedirects()
            ->from('/contact')
            ->post(route('contact.store'), ['name' => 'Ruth', 'email' => 'nope'])
            ->assertSee('Please check the highlighted fields')
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('value="Ruth"', false);
    }

    public function test_message_is_optional(): void
    {
        Mail::fake();

        $this->submit($this->valid(['message' => null]))->assertSessionHasNoErrors();

        $this->assertNull(ContactMessage::sole()->message);
    }

    public function test_honeypot_submissions_are_silently_dropped(): void
    {
        Mail::fake();

        $this->submit($this->valid(['website' => 'http://spam.example']))->assertSessionHas('contact_sent');

        $this->assertSame(0, ContactMessage::count());
        Mail::assertNothingSent();
    }

    public function test_rate_limit_returns_a_friendly_error_not_a_429(): void
    {
        Mail::fake();

        foreach (range(1, 5) as $i) {
            $this->submit($this->valid(['subject' => "Try {$i}"]))->assertSessionHasNoErrors();
        }

        $this->submit($this->valid(['subject' => 'Try 6']))
            ->assertRedirect('/contact#contact-form')
            ->assertSessionHasErrors('throttle');

        $this->assertSame(5, ContactMessage::count());
    }

    // ── Admin inbox ──────────────────────────────────────────────────────────

    public function test_inbox_lists_messages_with_unread_badge_and_viewing_marks_read(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::ContentEditor]));
        $message = ContactMessage::create($this->valid());

        $this->get('/admin/contact-messages')->assertOk()->assertSee('Visiting Sunday')->assertSee('Messages');
        $this->assertSame('1', \App\Filament\Resources\ContactMessages\ContactMessageResource::getNavigationBadge());

        Livewire::test(ManageContactMessages::class)
            ->mountAction(TestAction::make(ViewAction::class)->table($message))
            ->assertSee('What time should we arrive?');

        $this->assertNotNull($message->refresh()->read_at);
        $this->assertNull(\App\Filament\Resources\ContactMessages\ContactMessageResource::getNavigationBadge());
    }

    public function test_only_site_admins_can_delete_messages(): void
    {
        $message = ContactMessage::create($this->valid());

        $this->actingAs(User::factory()->create(['role' => UserRole::ContentEditor]));
        Livewire::test(ManageContactMessages::class)->assertActionHidden(TestAction::make(DeleteAction::class)->table($message));

        $this->actingAs(User::factory()->create(['role' => UserRole::SiteAdmin]));
        Livewire::test(ManageContactMessages::class)->callAction(TestAction::make(DeleteAction::class)->table($message));
        $this->assertSame(0, ContactMessage::count());
    }
}
