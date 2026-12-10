<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Conditions;

use App\Deprecated\Skills\Contracts\SkillCondition;
use App\Deprecated\Skills\Data\SkillRecipient;
use App\Deprecated\Skills\Dtos\ConditionResult;

/**
 * A condition type a domain or module registers under an owner-prefixed key, such as plans.active-plan, with the
 * schema version of its parameters. While no installed owner registers the key it is unavailable, and its key,
 * version and parameters are kept as written.
 *
 * @deprecated
 */
final readonly class NamedSkillCondition implements SkillCondition
{
    public const string TYPE = 'named';

    /**
     * @param  array<string, mixed>  $parameters
     */
    public function __construct(
        public string $key,
        public int $version,
        public array $parameters,
    ) {}

    public function evaluate(SkillRecipient $recipient): ConditionResult
    {
        return ConditionResult::unavailable('condition-missing');
    }

    public function toArray(): array
    {
        return [
            'type' => self::TYPE,
            'version' => $this->version,
            'key' => $this->key,
            'parameters' => $this->parameters,
        ];
    }
}
