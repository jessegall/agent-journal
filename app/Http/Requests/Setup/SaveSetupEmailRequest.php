<?php

declare(strict_types=1);

namespace App\Http\Requests\Setup;

use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The email the first account's setup is given, which the user signs in with.
 */
#[Scoped]
final class SaveSetupEmailRequest extends SetupStepRequest
{
    /**
     * The rules the email follows.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['email' => ['required', 'email', 'max:255']];
    }

    /**
     * The refusals the user reads.
     *
     * @return array<string, string>
     */
    #[Override]
    public function messages(): array
    {
        return [
            'email.required' => __('core.requests.setup.save_email.messages.email.required'),
            'email.email' => __('core.requests.setup.save_email.messages.email.email'),
        ];
    }

    /**
     * The email given.
     */
    public function email(): string
    {
        return $this->string('email')->trim()->toString();
    }
}
