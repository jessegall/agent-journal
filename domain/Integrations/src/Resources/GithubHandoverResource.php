<?php

declare(strict_types=1);

namespace Domain\Integrations\Resources;

use Carbon\CarbonImmutable;
use Domain\Integrations\Enums\GithubHandoverStatus;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A GitHub CLI handover as it leaves its model: whose it is, where it stands and until when it waits, never its code.
 */
#[TypeScript]
final class GithubHandoverResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $actorType,
        #[Ulid]
        public readonly string $actorId,
        public readonly GithubHandoverStatus $status,
        public readonly CarbonImmutable $expiresAt,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
