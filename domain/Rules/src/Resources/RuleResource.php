<?php

declare(strict_types=1);

namespace Domain\Rules\Resources;

use Carbon\CarbonImmutable;
use Domain\Rules\Enums\RuleStatus;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A rule as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class RuleResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $numberGroupId,
        public readonly int $number,
        #[Ulid]
        public readonly string|null $projectId,
        public readonly string $text,
        public readonly RuleStatus $status,
        public readonly string|null $reason,
        public readonly string|null $proposerType,
        #[Ulid]
        public readonly string|null $proposerId,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
