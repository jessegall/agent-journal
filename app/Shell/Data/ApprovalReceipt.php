<?php

declare(strict_types=1);

namespace App\Shell\Data;

use App\Shell\Models\RuleRevision;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * What an approval answers: the rule now active, its approved revision and that revision's digest.
 */
final class ApprovalReceipt extends Data
{
    private function __construct(
        #[Ulid]
        public readonly string $ruleId,
        public readonly int $revision,
        public readonly string $digest,
    ) {}

    /**
     * @return array{rule_id: string, revision: int, digest: string}
     */
    public function toArray(): array
    {
        return [
            'rule_id' => $this->ruleId,
            'revision' => $this->revision,
            'digest' => $this->digest,
        ];
    }

    public static function of(RuleRevision $approved): self
    {
        return new self($approved->rule_id, $approved->revision, $approved->digest);
    }
}
