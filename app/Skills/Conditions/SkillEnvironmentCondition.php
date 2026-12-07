<?php

declare(strict_types=1);

namespace App\Skills\Conditions;

use App\Skills\Contracts\SkillCondition;
use App\Skills\Data\SkillRecipient;
use App\Skills\Dtos\ConditionResult;

/**
 * Matches a session in one of these environments.
 */
final readonly class SkillEnvironmentCondition implements SkillCondition
{
    public const string TYPE = 'environments';

    public const int VERSION = 1;

    /**
     * @param  list<string>  $keys
     */
    public function __construct(
        public array $keys,
    ) {}

    public function evaluate(SkillRecipient $recipient): ConditionResult
    {
        if ($this->matchesEnvironment($recipient)) {
            return ConditionResult::match('environment-listed');
        }

        return ConditionResult::noMatch('environment-not-listed');
    }

    public function toArray(): array
    {
        return [
            'type' => self::TYPE,
            'version' => self::VERSION,
            'keys' => $this->keys,
        ];
    }

    private function matchesEnvironment(\App\Skills\Data\SkillRecipient $recipient): bool
    {
        return in_array(
                $recipient->environment,
                $this->keys,
                true,
            );
    }
}
