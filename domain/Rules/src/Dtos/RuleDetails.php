<?php

declare(strict_types=1);

namespace Domain\Rules\Dtos;

use Domain\Rules\Enums\RuleStatus;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * One rule as its read gives it: its text and state, and for a proposal its reason, its proposer and the number of
 * the rule it would replace; a rule nobody proposed has none of those.
 */
final class RuleDetails extends Dto
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $number,
        public readonly string $text,
        public readonly RuleStatus $status,
        public readonly string|null $reason,
        public readonly string|null $proposerType,
        #[Ulid]
        public readonly string|null $proposerId,
        public readonly int|null $replacesRuleNumber,
    ) {}
}
