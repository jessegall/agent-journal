<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Conditions;

use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Skills\Contracts\SkillCondition;
use App\Deprecated\Skills\Data\SkillRecipient;
use App\Deprecated\Skills\Dtos\ConditionResult;

/**
 * Matches a session started with one of these drivers; a start with no known driver is unavailable.
 *
 * @deprecated
 */
final readonly class SkillDriverCondition implements SkillCondition
{
    public const string TYPE = 'drivers';

    public const int VERSION = 1;

    /**
     * @param  list<DriverKey>  $keys
     */
    public function __construct(
        public array $keys,
    ) {}

    public function evaluate(SkillRecipient $recipient): ConditionResult
    {
        if ($recipient->driver === null) {
            return ConditionResult::unavailable('driver-unavailable');
        }

        if ($this->matchesDriver($recipient)) {
            return ConditionResult::match('driver-listed');
        }

        return ConditionResult::noMatch('driver-not-listed');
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
        return array_map(fn (DriverKey $key) => $key->key, $this->keys);
    }

    private function matchesDriver(SkillRecipient $recipient): bool
    {
        return in_array(
            $recipient->driver->key,
            $this->keyTexts(),
            true,
        );
    }
}
