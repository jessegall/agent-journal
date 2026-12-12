<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;
use Override;

/**
 * The password of the first account, the last value its setup is given.
 */
final class CreateFirstUserRequest extends FormRequest
{
    /**
     * The rules the password follows: at least 12 characters, with a capital letter, a number and a symbol.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $strong = Password::min(12)->mixedCase()->numbers()->symbols();

        return [
            'password' => [
                'required',
                'string',
                $strong,
            ],
        ];
    }

    /**
     * The refusal the user reads for a password that is too weak.
     *
     * @return array<string, string>
     */
    #[Override]
    public function messages(): array
    {
        $tooEasy = 'That one is too easy to guess. Use at least 12 characters, with a capital letter, a number and a symbol.';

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
