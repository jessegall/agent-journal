<?php

declare(strict_types=1);

namespace App\Sessions\Resources;

use App\Sessions\Enums\SessionTurnStatus;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A session turn as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class SessionTurnResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $runtimeGeneration,
        public readonly int|null $folderGeneration,
        public readonly string $containerName,
        public readonly string|null $liveSessionClaim,
        public readonly SessionTurnStatus $status,
        public readonly string $prompt,
        public readonly CarbonImmutable|null $promptAcceptedAt = null,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
    ) {}
}
