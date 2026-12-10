<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Accounts\Setup;

use Closure;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * The password setup's third step sends; one too easy to guess is refused with the rule it must meet.
 *
 * @deprecated
 */
#[Scoped]
final class CreateFirstAccountRequest extends FormRequest
{
    /**
     * What a password needs, shown under the field.
     */
    public const string PASSWORD_HINT = 'At least 12 characters, with a capital letter, a number and a symbol.';

    /**
     * The refusal of a password that is too easy to guess, in place of the hint.
     */
    private const string REFUSED = 'That one is too easy to guess. Use at least 12 characters, with a capital '
        .'letter, a number and a symbol.';

    /**
     * @return array<string, list<string|Password>>
     */
    public function rules(): array
    {
        $strong = Password::min(12)->mixedCase()->numbers()->symbols();

        return ['password' => [
            'required',
            'string',
            $strong,
        ]];
    }

    /**
     * Every refusal of the password, whichever rule it broke, reads as the one refusal the step shows.
     *
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [static function (Validator $validator): void {
            $errors = $validator->errors();

            if (! $errors->has('password')) {
                return;
            }

            $errors->forget('password');
            $errors->add('password', self::REFUSED);
        }];
    }

    public function password(): string
    {
        return $this->string('password')->value();
    }
}
