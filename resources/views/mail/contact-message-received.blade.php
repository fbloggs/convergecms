<x-mail::message>
# New message from the website

**From:** {{ $contactMessage->name }} &lt;{{ $contactMessage->email }}&gt;<br>
**Subject:** {{ $contactMessage->subject }}

<x-mail::panel>
{{ $contactMessage->message ?: '(No message — just the subject above.)' }}
</x-mail::panel>

Reply to this email to answer {{ $contactMessage->name }} directly.

<x-mail::button :url="url('/admin/contact-messages')">
Open the inbox
</x-mail::button>
</x-mail::message>
