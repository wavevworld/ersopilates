<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreSessionRequestRequest extends FormRequest
{
    /**
     * A person needs at least this long to fill in the form.
     */
    public const int MIN_FILL_SECONDS = 3;

    /**
     * An older form token is not accepted, so a scraped token cannot be replayed for long.
     * Matches the default session lifetime, after which the CSRF token expires anyway.
     */
    public const int MAX_FORM_AGE_SECONDS = 2 * 60 * 60;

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
     * Names visitors see in error messages, matching the form labels.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'service_id' => 'session',
        ];
    }

    /**
     * A person who was too fast or too slow is asked to send again, never dropped silently.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $age = $this->formAge();

                if ($age === null || $this->filled('website')) {
                    return;
                }

                if ($age < self::MIN_FILL_SECONDS) {
                    $validator->errors()->add('too_fast', 'That was quick. Please check your details and send again.');
                } elseif ($age > self::MAX_FORM_AGE_SECONDS) {
                    $validator->errors()->add('form_expired', 'This page was open for a long time. Please send your request again.');
                }
            },
        ];
    }

    /**
     * Bots fill the hidden "website" field or send a missing or forged form token.
     */
    public function looksAutomated(): bool
    {
        return $this->filled('website') || $this->formAge() === null;
    }

    /**
     * Seconds since the form was rendered, or null when the token is missing or forged.
     */
    private function formAge(): ?int
    {
        $token = $this->input('rendered_at');

        if (! is_string($token)) {
            return null;
        }

        try {
            $renderedAt = Crypt::decryptString($token);
        } catch (DecryptException) {
            return null;
        }

        return ctype_digit($renderedAt) ? now()->getTimestamp() - (int) $renderedAt : null;
    }
}
