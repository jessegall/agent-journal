<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Conditions;

use App\Deprecated\Sessions\Support\StartProfileKey;
use App\Deprecated\Skills\Contracts\SkillCondition;
use App\Deprecated\Skills\Data\SkillRecipient;
use App\Deprecated\Skills\Dtos\ConditionResult;

/**
 * Matches a session started with one of these profiles, by stable key; a profile-free session never matches.
 *
 * @deprecated
 */
final readonly class SkillProfileCondition implements SkillCondition
{
    public const string TYPE = 'profiles';

    public const int VERSION = 1;

    /**
     * @param  list<StartProfileKey>  $keys
     */
    public function __construct(
        public array $keys,
    ) {}

    public function evaluate(SkillRecipient $recipient): ConditionResult
    {
        if ($recipient->profile->isProfileFree()) {
            return ConditionResult::noMatch('profile-free');
        }

        if ($recipient->profile->hasKeyIn($this->keyTexts())) {
            return ConditionResult::match('profile-listed');
        }

        return ConditionResult::noMatch('profile-not-listed');
    }

    public function toArray(): array
    {
        return [
            'type' => self::TYPE,
            'version' => self::VERSION,
            'keys' => $this->keyTexts(),
        ];
    }

    /**
     * @return list<string>
     */
    private function keyTexts(): array
    {
        return array_map(fn (StartProfileKey $key) => $key->key, $this->keys);
    }
}
