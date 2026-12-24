<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Plugins\Dto\RuleDescription;
use Domain\Plugins\Dto\RuleSkill;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A rule or a folder findings can be narrowed to, with how many there are and the skill that teaches the repair of a
 * rule.
 */
#[TypeScript]
final class FindingChoiceData extends JournalData
{
    /**
     * @param  string  $value
     * @param  string  $label
     * @param  int  $count
     * @param  Option<string>  $skill
     */
    public function __construct(
        public readonly string $value,
        public readonly string $label,
        public readonly int $count,
        public readonly Option $skill,
    ) {}

    /**
     * The rule with how many findings it has.
     */
    public static function ofRule(RuleDescription $rule, int $count): self
    {
        return self::from([
            'value' => $rule->code,
            'label' => $rule->name,
            'count' => $count,
            'skill' => $rule->skill->map(static fn (RuleSkill $skill): string => $skill->title),
        ]);
    }
}
