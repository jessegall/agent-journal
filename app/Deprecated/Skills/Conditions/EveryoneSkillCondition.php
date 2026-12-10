<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Conditions;

use App\Deprecated\Skills\Contracts\SkillCondition;
use App\Deprecated\Skills\Data\SkillRecipient;
use App\Deprecated\Skills\Dtos\ConditionResult;

/**
 * Every context within the authorized scope matches.
 *
 * @deprecated
 */
final readonly class EveryoneSkillCondition implements SkillCondition
{
    public const string TYPE = 'everyone';

    public const int VERSION = 1;

    public function evaluate(SkillRecipient $recipient): ConditionResult
    {
        return ConditionResult::match('everyone');
    }

    public function toArray(): array
    {
        return [
            'type' => self::TYPE,
            'version' => self::VERSION,
        ];
    }
}
