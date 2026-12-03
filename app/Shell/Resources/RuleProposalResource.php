<?php

declare(strict_types=1);

namespace App\Shell\Resources;

use App\Shell\Enums\ProposalStatus;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A rule proposal as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class RuleProposalResource extends Resource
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
        public readonly string|null $shellRequestId,
        public readonly string $program,
        public readonly string $operation,
        public readonly ProposalStatus $status,
        public readonly string $authorType,
        #[Ulid]
        public readonly string $authorId,
        public readonly int $currentRevision,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
