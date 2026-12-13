<?php

declare(strict_types=1);

namespace App\Http\Requests\Login;

use Illuminate\Foundation\Http\FormRequest;
use Override;

/**
 * The two-step code of a sign-in: the app's six digits, or one of the saved backup codes.
 */
final class ConfirmSignInCodeRequest extends FormRequest
{
    /**
     * The rules the codes follow: one of the two is given.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'code' => [
                'nullable',
                'string',
                'required_without:recovery_code',
            ],
            'recovery_code' => [
                'nullable',
                'string',
            ],
        ];
    }

    /**
     * The refusal the user reads for no code at all.
     *
     * @return array<string, string>
     */
    #[Override]
    public function messages(): array
    {
        return [
            'code.required_without' => __('core.requests.login.confirm_sign_in_code.messages.code.required_without'),
        ];
    }

    /**
     * The app's code; empty when a backup code was given.
     */
    public function code(): string
    {
        return $this->string('code')->trim()->toString();
    }

    /**
     * The backup code; empty when the app's code was given.
     */
    public function recoveryCode(): string
    {
        return $this->string('recovery_code')->trim()->toString();
    }
}
