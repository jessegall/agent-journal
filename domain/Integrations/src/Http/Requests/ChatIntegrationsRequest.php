<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Git\RepositoryAddress;
use App\Engine\Options\Option;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Requests\ChatRequest;
use Illuminate\Container\Attributes\Scoped;

#[Scoped]
#[RequiresOptionalDomain(ChatDomain::class)]
final class ChatIntegrationsRequest extends ChatRequest
{
    /**
     * The repository whose address a user pasted; none when the reload asks for no single one.
     *
     * @return Option<RepositoryAddress>
     */
    public function address(): Option
    {
        return RepositoryAddress::typed($this->typedAddress());
    }

    /**
     * What the picker's search asks about, as it was typed; empty for the whole list.
     */
    public function typedAddress(): string
    {
        return $this->string('address')->toString();
    }
}
