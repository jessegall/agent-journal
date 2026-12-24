<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use App\Engine\Options\Option;
use App\Http\Requests\Concerns\HasNextStep;
use App\Http\Requests\Setup\SetupStepRequest;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The GitHub account to make: its name, with a pasted personal access token, or without one to wait for the command; and
 * where the form goes on to.
 */
#[Scoped]
final class GithubTokenRequest extends SetupStepRequest
{
    use HasNextStep;

    /**
     * The name and the token, when given, are strings.
     *
     * @return array<string, mixed>
     */
    #[Override]
    public function rules(): array
    {
        return [
            ...self::nextStepRules(),
            'name' => ['nullable', 'string', 'max:60'],
            'token' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * The name given to the account; none when it goes by its login.
     *
     * @return Option<string>
     */
    public function name(): Option
    {
        return $this->optionalString('name');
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
