<?php

declare(strict_types=1);

namespace App\Shell\Resources;

use App\Shell\Enums\ClassificationStatus;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A classification rule as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ClassificationRuleResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $projectId,
        public readonly string $scopeType,
        public readonly string $scopeOwner,
        public readonly string $scopeVersion,
        #[Ulid]
        public readonly string $ruleId,
        #[Ulid]
        public readonly string $activeRevisionId,
        public readonly int $activeRevision,
        public readonly ClassificationStatus $status,
        public readonly string $stateReason,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
