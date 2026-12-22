<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use App\Engine\Options\Option;
use App\Http\Requests\Concerns\ParsesOptionalInput;
use Domain\Integrations\Data\GivenClientData;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The start of a sign-in on a service's own page, with the client the user made there when it needs one.
 */
#[Scoped]
final class StartRemoteSignInRequest extends FormRequest
{
    use ParsesOptionalInput;

    /**
     * Every field is left out for a service where the journal makes its own client.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'client' => ['nullable', 'string', 'max:500'],
            'secret' => ['nullable', 'string', 'max:500'],
            'scopes' => ['nullable', 'string', 'max:4000'],
        ];
    }

    /**
     * The client the user made; none when the journal makes its own.
     *
     * @return Option<GivenClientData>
     */
    public function givenClient(): Option
    {
        return $this->optionalString('client')->map(fn (string $name): GivenClientData => GivenClientData::from([
            'name' => trim($name),
            'secret' => $this->optionalString('secret')->map(trim(...)),
            'scopes' => $this->optionalString('scopes')->map(trim(...)),
        ]));
    }
}
