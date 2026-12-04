<?php

declare(strict_types=1);

namespace Domain\Integrations\Resources;

use App\Data\Attributes\Rules\ExternalId;
use Carbon\CarbonImmutable;
use Domain\Integrations\Enums\CredentialSource;
use Domain\Integrations\Enums\IntegrationProvider;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A connected account as it leaves its model: whose it is, the service, the remote identity and where its credential
 * came from, never the credential.
 */
#[TypeScript]
final class IntegrationAccountResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $actorType,
        #[Ulid]
        public readonly string $actorId,
        public readonly IntegrationProvider $provider,
        #[ExternalId('GitHub')]
        public readonly string $remoteId,
        public readonly string $login,
        public readonly CredentialSource $source,
        public readonly int $authorizationEpoch,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
