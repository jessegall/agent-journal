<?php

declare(strict_types=1);

namespace App\Processes\Resources;

use App\Shell\Models\ClassificationRule;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One classification rule of the project in the review list, active or retired, at its active revision.
 */
#[TypeScript]
final class ClassificationRuleRowData extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $ruleId,
        public readonly string $owner,
        public readonly int $revision,
        public readonly string $state,
        public readonly string $reason,
    ) {}

    public static function fromRule(ClassificationRule $rule): self
    {
        return new self(
            $rule->id,
            $rule->rule_id,
            $rule->scope->name(),
            $rule->active_revision,
            $rule->status->value,
            $rule->state_reason,
        );
    }
}
