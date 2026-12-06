<?php

declare(strict_types=1);

namespace App\Profiles\Resources;

use App\Profiles\Enums\ProfileRunStatus;
use App\Profiles\ProfileKey;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A profile run as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ProfileRunResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $actorType,
        #[Ulid]
        public readonly string $actorId,
        public readonly string $work,
        public readonly ProfileKey $profileKey,
        public readonly int $profileRevision,
        public readonly string $triggerReference,
        public readonly ProfileRunStatus $status,
        public readonly int $cursor,
        public readonly int|null $generation,
        public readonly int $unchangedReturns,
        public readonly string|null $message,
        public readonly int $sequence,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
