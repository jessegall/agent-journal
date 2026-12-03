<?php

declare(strict_types=1);

namespace App\Agents\Resources;

use App\Agents\Enums\ActivityLevel;
use App\Agents\Enums\ActivityType;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An activity entry as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ActivityEntryResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $actorType,
        #[Ulid]
        public readonly string $actorId,
        #[Ulid]
        public readonly string|null $projectId,
        public readonly ActivityLevel $level,
        public readonly ActivityType $type,
        public readonly string $subject,
        public readonly CarbonImmutable $occurredAt,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
