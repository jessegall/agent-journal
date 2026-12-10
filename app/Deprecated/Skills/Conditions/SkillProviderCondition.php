<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Conditions;

use App\Deprecated\Skills\Contracts\SkillCondition;
use App\Deprecated\Skills\Data\ProviderKey;
use App\Deprecated\Skills\Data\SkillRecipient;
use App\Deprecated\Skills\Dtos\ConditionResult;

/**
 * Matches a session whose driver runs on one of these providers; a driver with no registered provider is
 * unavailable, never a match on an empty name.
 *
 * @deprecated
 */
final readonly class SkillProviderCondition implements SkillCondition
{
    public const string TYPE = 'providers';

    public const int VERSION = 1;

    /**
     * @param  list<ProviderKey>  $keys
     */
    public function __construct(
        public array $keys,
    ) {}

    public function evaluate(SkillRecipient $recipient): ConditionResult
    {
        if ($recipient->provider === null) {
            return ConditionResult::unavailable('provider-unavailable');
        }

        if ($this->matchesProvider($recipient)) {
            return ConditionResult::match('provider-listed');
        }

        return ConditionResult::noMatch('provider-not-listed');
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
        return array_map(fn (ProviderKey $key) => $key->key, $this->keys);
    }

    private function matchesProvider(SkillRecipient $recipient): bool
    {
        return in_array(
            $recipient->provider->key,
            $this->keyTexts(),
            true,
        );
    }
}
