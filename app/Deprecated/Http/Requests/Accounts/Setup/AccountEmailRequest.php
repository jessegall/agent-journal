<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Accounts\Setup;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The email setup's second step sends, which the account signs in with.
 *
 * @deprecated
 */
#[Scoped]
final class AccountEmailRequest extends FormRequest
{
    /**
     * The refusal of an email the journal cannot sign in with.
     */
    private const string REFUSED = "That doesn't look like an email address.";

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['email' => [
            'required',
            'string',
            'email:filter',
            'max:255',
        ]];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => self::REFUSED,
            'email.email' => self::REFUSED,
        ];
    }

    public function email(): string
    {
        return $this->string('email')->trim()->lower()->value();
    }
}
