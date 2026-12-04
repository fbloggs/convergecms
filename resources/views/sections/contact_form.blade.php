<section class="cms-contact" id="contact-form"{!! \App\Support\SectionSpacing::attribute($data) !!}>
    <div class="cms-contact-inner">
        <h2>{{ $data['heading'] ?? 'Get in touch' }}</h2>
        <div class="cms-divider"></div>
        @if (filled($data['body'] ?? null))
            <div class="cms-rich cms-contact-intro">{!! \App\Support\TiptapRenderer::toHtml($data['body']) !!}</div>
        @endif

        @if (session('contact_sent'))
            <div class="cms-contact-success" role="status">
                {{ $data['success_message'] ?? 'Thank you — your message has been sent.' }}
            </div>
        @else
            <form method="POST" action="{{ route('contact.store') }}" class="cms-contact-form" novalidate>
                @csrf
                <input type="hidden" name="page_id" value="{{ $page->id }}">

                {{-- Honeypot: hidden from people; bots that fill it are ignored. --}}
                <div class="cms-contact-hp" aria-hidden="true">
                    <label>Leave this empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                </div>

                @if ($errors->hasAny(['name', 'email', 'subject', 'message']))
                    <div class="cms-contact-errors" role="alert">Please check the highlighted fields.</div>
                @endif
                @error('throttle')<div class="cms-contact-errors" role="alert">{{ $message }}</div>@enderror

                @foreach ([
                    'name'    => ['Your name', 'text', true, 'name'],
                    'email'   => ['Your email', 'email', true, 'email'],
                    'subject' => ['Subject', 'text', true, 'off'],
                ] as $field => [$label, $type, $required, $autocomplete])
                    <div @class(['cms-field', 'has-error' => $errors->has($field)])>
                        <label for="contact-{{ $field }}">{{ $label }}@if ($required) <span aria-hidden="true">*</span>@endif</label>
                        <input id="contact-{{ $field }}" name="{{ $field }}" type="{{ $type }}" value="{{ old($field) }}"
                               autocomplete="{{ $autocomplete }}" maxlength="{{ $field === 'email' ? 254 : 255 }}"
                               @if ($required) required aria-required="true" @endif
                               @error($field) aria-invalid="true" aria-describedby="contact-{{ $field }}-error" @enderror>
                        @error($field)<p class="cms-field-error" id="contact-{{ $field }}-error">{{ $message }}</p>@enderror
                    </div>
                @endforeach

                <div @class(['cms-field', 'has-error' => $errors->has('message')])>
                    <label for="contact-message">Your message <span class="cms-optional">(optional)</span></label>
                    <textarea id="contact-message" name="message" rows="6" maxlength="5000"
                              @error('message') aria-invalid="true" aria-describedby="contact-message-error" @enderror>{{ old('message') }}</textarea>
                    @error('message')<p class="cms-field-error" id="contact-message-error">{{ $message }}</p>@enderror
                </div>

                <p class="cms-button-row"><button type="submit" class="cms-btn cms-btn-dark">{{ $data['button_label'] ?? 'Send message' }}</button></p>
            </form>
        @endif
    </div>
</section>
