<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Conditions;

use App\Deprecated\Skills\Contracts\SkillCondition;
use App\Deprecated\Skills\Data\SkillRecipient;
use App\Deprecated\Skills\Dtos\ConditionResult;
use App\Deprecated\Skills\Enums\ConditionOutcome;

/**
 * Matches when every child matches. Any child that does not match decides first; otherwise an unavailable child makes
 * the whole unavailable.
 *
 * @deprecated
 */
final readonly class AllSkillCondition implements SkillCondition
{
    public const string TYPE = 'all';

    public const int VERSION = 1;

    /**
     * @param  list<SkillCondition>  $children
     */
    public function __construct(
        public array $children,
    ) {}

    public function evaluate(SkillRecipient $recipient): ConditionResult
    {
        $evaluations = array_map(fn (SkillCondition $child) => $child->evaluate($recipient), $this->children);

        return ConditionResult::firstWith(ConditionOutcome::NoMatch, $evaluations)
            ?? ConditionResult::firstWith(ConditionOutcome::Unavailable, $evaluations)
            ?? ConditionResult::match('all-matched');
    }

    public function toArray(): array
    {
        return [
            'type' => self::TYPE,
            'version' => self::VERSION,
            'children' => array_map(fn (SkillCondition $child) => $child->toArray(), $this->children),
        ];
    }
}
