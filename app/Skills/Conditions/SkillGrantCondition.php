<?php

declare(strict_types=1);

namespace App\Skills\Conditions;

use App\Skills\Contracts\SkillCondition;
use App\Skills\Data\SkillRecipient;
use App\Skills\Dtos\AccessRequirement;
use App\Skills\Dtos\ConditionResult;

/**
 * Matches an actor whose own profile grants every listed grant, asked for that actor, never for the caller.
 */
final readonly class SkillGrantCondition implements SkillCondition
{
    public const string TYPE = 'abilities';

    public const int VERSION = 1;

    /**
     * @param  list<AccessRequirement>  $requirements
     */
    public function __construct(
        public array $requirements,
    ) {}

    public function evaluate(SkillRecipient $recipient): ConditionResult
    {
        foreach ($this->requirements as $requirement) {
            if (! $recipient->profile->grants($requirement)) {
                return ConditionResult::noMatch('grant-not-held');
            }
        }

        return ConditionResult::match('grants-held');
    }

    public function toArray(): array
    {
        return [
            'type' => self::TYPE,
            'version' => self::VERSION,
            'keys' => array_map(fn (AccessRequirement $requirement) => $requirement->key(), $this->requirements),
        ];
    }
}
