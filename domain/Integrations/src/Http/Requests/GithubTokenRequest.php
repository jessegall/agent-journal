<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use App\Http\Requests\Concerns\ParsesOptionalInput;
use Illuminate\Foundation\Http\FormRequest;
use PhpOption\Option;

/**
 * The setup's GitHub account to make: with a pasted personal access token, or without one to wait for the command.
 */
final class GithubTokenRequest extends FormRequest
{
    use ParsesOptionalInput;

    /**
     * The token, when given, is a string.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'token' => [
                'nullable',
                'string',
                'max:255',
            ],
        ];
    }

    /**
     * The token pasted; none for the command way.
     *
     * @return Option<string>
     */
    public function token(): Option
    {
        return $this->optionalString('token');
    }
}
