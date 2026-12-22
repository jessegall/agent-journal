<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Override;

/**
 * A dialog's answer that only counts with the signed-in user's password, for what cannot be undone.
 */
#[Scoped]
class PasswordConfirmationRequest extends FormRequest
{
    /**
     * The password must be the user's own.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['password' => ['required', 'string', 'current_password:web']];
    }

    /**
     * The words a wrong password is refused with.
     *
     * @return array<string, string>
     */
    #[Override]
    public function messages(): array
    {
        $wrongPassword = __('core.requests.password_confirmation.wrong_password');

        return [
            'password.current_password' => $wrongPassword,
            'password.required' => $wrongPassword,
        ];
    }
}
