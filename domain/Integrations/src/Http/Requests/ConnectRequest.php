<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use App\Engine\Options\Option;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The connect script's post: the one-time code as the bearer value and the token as its key, with whose it is.
 */
#[Scoped]
final class ConnectRequest extends IntegrationRequest
{
    /**
     * The token is the key the script sends; the user name is read from GitHub with it.
     *
     * @return array<string, list<string>>
     */
    #[Override]
    public function rules(): array
    {
        return ['key' => ['required', 'string', 'max:255']];
    }

    /**
     * The one-time code the script sends as its bearer value; refused when it sent none.
     */
    public function code(): string
    {
        return Option::fromValue($this->bearerToken())->getOrThrow(IntegrationAccountRefused::codeRefused());
    }

    /**
     * The token of GitHub the script sends.
     */
    public function key(): string
    {
        return $this->string('key')->toString();
    }
}
