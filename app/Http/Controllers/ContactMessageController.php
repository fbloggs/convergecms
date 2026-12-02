<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\ContactMessageRequest;
use App\Mail\ContactMessageReceived;
use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class ContactMessageController extends Controller
{
    public function store(ContactMessageRequest $request): RedirectResponse
    {
        $back = redirect()->to(url()->previous().'#contact-form');

        // Bots get the same success response, but nothing is stored or sent.
        if ($request->isSpam()) {
            return $back->with('contact_sent', true);
        }

        $message = ContactMessage::create([
            ...$request->safe()->only(['name', 'email', 'subject', 'message', 'page_id']),
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 500, ''),
        ]);

        // The message is already saved (and visible in the admin inbox), so a mail
        // failure must not lose it or show the visitor an error.
        try {
            if ($recipients = $this->recipients()) {
                Mail::to($recipients)->send(new ContactMessageReceived($message));
            }
        } catch (Throwable $e) {
            report($e);
        }

        return $back->with('contact_sent', true);
    }

    /**
     * CONTACT_EMAIL (comma-separated) if set, otherwise Site Admins, otherwise every CMS user.
     *
     * @return array<int, string>
     */
    protected function recipients(): array
    {
        $configured = array_filter(array_map('trim', explode(',', (string) config('site.contact_email'))));

        if ($configured) {
            return array_values($configured);
        }

        $admins = User::where('role', UserRole::SiteAdmin)->pluck('email')->all();

        return $admins ?: User::pluck('email')->all();
    }
}
