<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Dto\RepositoryAddress;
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
        $text = $this->string('address')->trim()->toString();
        $host = IntegrationManifestData::GIT_HOST;

        return RepositoryAddress::read($text)
            ->orElse(RepositoryAddress::on($host, $text))
            ->filter(static fn (RepositoryAddress $address): bool => $address->host === $host);
    }
}
