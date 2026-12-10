<?php

declare(strict_types=1);

namespace Domain\Integrations\Resources;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Concerns\IncludesActorFields;
use App\Deprecated\Data\Attributes\Rules\ExternalId;
use Carbon\CarbonImmutable;
use Domain\Integrations\Enums\CredentialSource;
use Domain\Integrations\Enums\IntegrationProvider;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A connected account as it leaves its model: whose it is, the service, the remote identity and where its credential
 * came from, never the credential.
 *
 * @deprecated
 */
#[TypeScript]
final class IntegrationAccountResource extends Resource
{
    use IncludesActorFields;

    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Hidden]
        public readonly ActorReference $actor,
        public readonly IntegrationProvider $provider,
        #[ExternalId('GitHub')]
        public readonly string $remoteId,
        public readonly string $login,
        public readonly CredentialSource $source,
        public readonly int $authorizationEpoch,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
    ) {}
}
