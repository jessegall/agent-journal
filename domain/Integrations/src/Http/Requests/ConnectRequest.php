<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use App\Engine\Options\Option;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The connect script's post: the one-time code as the bearer value and the token as its one field.
 */
final class ConnectRequest extends FormRequest
{
    /**
     * The token is the one field the script sends.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'token' => [
                'required',
                'string',
                'max:255',
            ],
        ];
    }

    /**
     * The one-time code the script sends as its bearer value; refused when it sent none.
     */
    public function code(): string
    {
        return Option::fromValue($this->bearerToken())->getOrThrow(IntegrationAccountRefused::codeRefused());
    }

    /**
     * The token the script sends.
     */
    public function token(): string
    {
        return $this->string('token')->toString();
    }
}
