<?php

declare(strict_types=1);

namespace Domain\Rules\Dtos;

use Domain\Rules\Enums\RuleStatus;
use Domain\Rules\Resources\RuleResource;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * One rule as its read gives it: its text and state, and for a proposal its reason, its proposer and the number of
 * the rule it would replace; a rule nobody proposed has none of those.
 *
 * @deprecated
 */
final class RuleDetail extends Dto
{
    #[Computed, Ulid]
    public string $id {
        get => $this->rule->id;
    }

    #[Computed]
    public int $number {
        get => $this->rule->number;
    }

    #[Computed]
    public string $text {
        get => $this->rule->text;
    }

    #[Computed]
    public RuleStatus $status {
        get => $this->rule->status;
    }

    #[Computed]
    public string|null $reason {
        get => $this->rule->reason;
    }

    #[Computed]
    public string|null $proposerType {
        get => $this->rule->proposerType;
    }

    #[Computed, Ulid]
    public string|null $proposerId {
        get => $this->rule->proposerId;
    }

    public function __construct(
        #[Hidden]
        public readonly RuleResource $rule,
        public readonly int|null $replacesRuleNumber = null,
    ) {}
}
