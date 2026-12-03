<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\Rule;

class StoreSessionRequestRequest extends FormRequest
{
    /**
     * A person needs at least this long to fill in the form.
     */
    public const int MIN_FILL_SECONDS = 3;

    /**
     * Failed validation returns to the form, not to the top of the page.
     */
    protected function getRedirectUrl(): string
    {
        return route('home').'#book';
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'service_id' => ['nullable', 'integer', Rule::exists('services', 'id')->where('is_published', true)],
            'message' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Bots fill the hidden "website" field or submit faster than a person can type.
     */
    public function looksAutomated(): bool
    {
        if ($this->filled('website')) {
            return true;
        }

        try {
            $renderedAt = Crypt::decryptString($this->string('rendered_at')->toString());
        } catch (DecryptException) {
            return true;
        }

        return ! ctype_digit($renderedAt) || now()->getTimestamp() - (int) $renderedAt < self::MIN_FILL_SECONDS;
    }
}
