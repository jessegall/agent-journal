<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A GitHub token the owner pasted to connect their account; it is read once, checked with GitHub and sealed, and never
 * kept in the session, an old input or a log.
 *
 * @deprecated
 */
#[Scoped]
final class GithubTokenRequest extends FormRequest
{
    private const int TOKEN_CHARACTER_LIMIT = 400;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'token' => [
                'required',
                'string',
                'max:'.self::TOKEN_CHARACTER_LIMIT,
            ],
        ];
    }

    public function token(): string
    {
        return trim($this->string('token')->toString());
    }
}
