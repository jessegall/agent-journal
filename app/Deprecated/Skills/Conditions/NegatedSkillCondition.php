<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Conditions;

use App\Deprecated\Skills\Contracts\SkillCondition;
use App\Deprecated\Skills\Data\SkillRecipient;
use App\Deprecated\Skills\Dtos\ConditionResult;
use App\Deprecated\Skills\Enums\ConditionOutcome;

/**
 * Turns its child's match into no match and the other way round; an unavailable child stays unavailable.
 *
 * @deprecated
 */
final readonly class NegatedSkillCondition implements SkillCondition
{
    public const string TYPE = 'not';

    public const int VERSION = 1;

    public function __construct(
        public SkillCondition $child,
    ) {}

    public function evaluate(SkillRecipient $recipient): ConditionResult
    {
        $evaluation = $this->child->evaluate($recipient);

        return match ($evaluation->outcome) {
            ConditionOutcome::Match => ConditionResult::noMatch('not:'.$evaluation->reason),
            ConditionOutcome::NoMatch => ConditionResult::match('not:'.$evaluation->reason),
            ConditionOutcome::Unavailable => $evaluation,
        };
    }

    public function toArray(): array
    {
        return [
            'type' => self::TYPE,
            'version' => self::VERSION,
            'children' => [$this->child->toArray()],
        ];
    }
}
