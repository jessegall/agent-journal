<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Data;

use App\Deprecated\Shell\Models\RuleRevision;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * What an approval answers: the rule now active, its approved revision and that revision's digest.
 *
 * @deprecated
 */
#[MapName(SnakeCaseMapper::class)]
final class ApprovalReceipt extends Data
{
    private function __construct(
        #[Ulid]
        public readonly string $ruleId,
        public readonly int $revision,
        public readonly string $digest,
    ) {}

    public static function of(RuleRevision $approved): self
    {
        $approvedResource = $approved->asResource();

        return new self($approvedResource->ruleId, $approvedResource->revision, $approved->digest);
    }
}
