<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * What a GitHub handover's script sends: its one-time code as a bearer and the GitHub CLI's token; it asks for JSON, so
 * a refusal is a 422, never a redirect.
 *
 * @deprecated
 */
#[Scoped]
final class HandOverGithubLoginRequest extends FormRequest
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

    public function code(): string
    {
        return (string) $this->bearerToken();
    }

    public function token(): string
    {
        return trim($this->string('token')->toString());
    }
}
