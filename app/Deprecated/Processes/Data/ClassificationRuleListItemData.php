<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Data;

use App\Deprecated\Shell\Models\ClassificationRule;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One classification rule of the project in the review list, active or retired, at its active revision.
 *
 * @deprecated
 */
#[TypeScript]
final class ClassificationRuleListItemData extends Data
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
        $ruleResource = $rule->asResource();

        return self::from([
            'id' => $ruleResource->id,
            'ruleId' => $ruleResource->ruleId,
            'owner' => $ruleResource->scope->name(),
            'revision' => $ruleResource->activeRevision,
            'state' => $ruleResource->status->value,
            'reason' => $ruleResource->stateReason,
        ]);
    }
}
