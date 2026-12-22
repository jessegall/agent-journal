<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;
use Override;

/**
 * The password a user chooses: for the first account at the end of its setup, or on joining with the link of an owner.
 */
#[Scoped]
final class ChoosePasswordRequest extends FormRequest
{
    /**
     * The rules the password follows: at least 12 characters, with a capital letter, a number and a symbol.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $strong = Password::min(12)->mixedCase()->numbers()->symbols();

        return ['password' => ['required', 'string', $strong]];
    }

    /**
     * The refusal the user reads for a password that is too weak.
     *
     * @return array<string, string>
     */
    #[Override]
    public function messages(): array
    {
        $tooEasy = __('core.requests.create_first_user.messages.too_easy');

        return [
            'password.required' => $tooEasy,
            'password.min' => $tooEasy,
            'password.mixed' => $tooEasy,
            'password.numbers' => $tooEasy,
            'password.symbols' => $tooEasy,
        ];
    }

    /**
     * The password given.
     */
    public function password(): string
    {
        return $this->string('password')->toString();
    }
}
