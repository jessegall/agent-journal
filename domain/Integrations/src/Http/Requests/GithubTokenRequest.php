<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use App\Engine\Options\Option;
use App\Http\Requests\Concerns\HasNextStep;
use App\Http\Requests\Setup\SetupStepRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The GitHub account to make: with a pasted personal access token, or without one to wait for the command; and where the
 * form goes on to.
 */
#[Scoped]
final class GithubTokenRequest extends SetupStepRequest
{
    use HasNextStep;

    /**
     * The token, when given, is a string.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...self::nextStepRules(),
            'token' => ['nullable', 'string', 'max:255'],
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
