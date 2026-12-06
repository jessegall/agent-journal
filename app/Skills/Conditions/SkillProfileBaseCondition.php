<?php

declare(strict_types=1);

namespace App\Skills\Conditions;

use App\Profiles\Data\ProfileBase;
use App\Skills\Contracts\SkillCondition;
use App\Skills\Data\SkillRecipient;
use App\Skills\Dtos\ConditionResult;

/**
 * Matches a session whose start profile is built on one of these built-in profiles; a profile-free session never
 * matches.
 */
final readonly class SkillProfileBaseCondition implements SkillCondition
{
    public const string TYPE = 'profile-bases';

    public const int VERSION = 1;

    /**
     * @param  list<ProfileBase>  $bases
     */
    public function __construct(
        public array $bases,
    ) {}

    public function evaluate(SkillRecipient $recipient): ConditionResult
    {
        if ($recipient->profile->isProfileFree()) {
            return ConditionResult::noMatch('profile-free');
        }

        if ($recipient->profile->startsFromAnyOf($this->bases)) {
            return ConditionResult::match('profile-base-listed');
        }

        return ConditionResult::noMatch('profile-base-not-listed');
    }

    public function toArray(): array
    {
        return [
            'type' => self::TYPE,
            'version' => self::VERSION,
            'keys' => array_map(fn (ProfileBase $base) => $base->key->key, $this->bases),
        ];
    }
}
