<?php

declare(strict_types=1);

namespace App\Http\Requests\Setup;

use Illuminate\Foundation\Http\FormRequest;
use Override;

/**
 * The six-digit code an authenticator app shows, which turns two-step sign-in on.
 */
final class ConfirmTwoStepRequest extends FormRequest
{
    /**
     * The rules the code follows.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'code' => [
                'required',
                'string',
            ],
        ];
    }

    /**
     * The refusal the user reads for a missing code.
     *
     * @return array<string, string>
     */
    #[Override]
    public function messages(): array
    {
        return [
            'code.required' => "That code didn't work. Try the newest one from the app.",
        ];
    }

    /**
     * The code given.
     */
    public function code(): string
    {
        return $this->string('code')->trim()->toString();
    }
}
