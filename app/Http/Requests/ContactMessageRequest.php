<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ContactMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'    => ['required', 'string', 'max:255'],
            'email'   => ['required', 'string', 'email', 'max:254'],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['nullable', 'string', 'max:5000'],
            'page_id' => ['nullable', 'integer', 'exists:pages,id'],
            // Honeypot: hidden from people, filled in by naive bots. Checked in the controller.
            'website' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'    => 'Please enter your name.',
            'email.required'   => 'Please enter your email address so we can reply.',
            'email.email'      => 'That email address doesn’t look right — please check it.',
            'subject.required' => 'Please add a subject.',
            'message.max'      => 'Your message is too long — please keep it under 5,000 characters.',
            '*.max'            => 'This is too long.',
        ];
    }

    /** Validation errors return the visitor to the form, not the top of the page. */
    protected function getRedirectUrl(): string
    {
        return parent::getRedirectUrl().'#contact-form';
    }

    public function isSpam(): bool
    {
        return filled($this->input('website'));
    }
}
